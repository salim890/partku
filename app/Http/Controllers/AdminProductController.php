<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    public static function buildInventoryAnalytics(): array
    {
        $products = Product::orderBy('id', 'desc')->get();

        // Hitung jumlah barang terjual dari pesanan valid (paid, packed, shipped, completed)
        $soldMap = OrderItem::whereHas('order', function ($q) {
                $q->whereIn('status', OrderStatus::soldValues());
            })
            ->selectRaw('product_id, SUM(qty) as total_sold')
            ->groupBy('product_id')
            ->pluck('total_sold', 'product_id');

        $enriched = $products->map(function ($p) use ($soldMap) {
            $sold = (int) ($soldMap[$p->id] ?? 0);
            $stock = (int) $p->stock;
            $stockIn = max((int) ($p->stock_in ?? 0), $stock + $sold);

            if ($sold >= 5) {
                $movement = 'fast';
                $movementLabel = 'Fast Moving';
                $movementBadge = 'bg-success';
            } elseif ($sold >= 1) {
                $movement = 'medium';
                $movementLabel = 'Medium Moving';
                $movementBadge = 'bg-warning text-dark';
            } else {
                $movement = 'slow';
                $movementLabel = 'Slow Moving';
                $movementBadge = 'bg-secondary';
            }

            if ($stock <= 0) {
                $stockState = 'empty';
                $stockLabel = 'Habis';
                $stockBadge = 'bg-dark';
            } elseif ($stock < 5) {
                $stockState = 'low';
                $stockLabel = 'Stok Menipis';
                $stockBadge = 'bg-danger';
            } else {
                $stockState = 'safe';
                $stockLabel = 'Stok Aman';
                $stockBadge = 'bg-success bg-opacity-10 text-success border border-success-subtle';
            }

            $p->sold_count = $sold;
            $p->stock_in_total = $stockIn;
            $p->movement_key = $movement;
            $p->movement_label = $movementLabel;
            $p->movement_badge = $movementBadge;
            $p->stock_state = $stockState;
            $p->stock_label = $stockLabel;
            $p->stock_badge = $stockBadge;

            return $p;
        });

        return [
            'products'        => $enriched,
            'total_products'  => $enriched->count(),
            'total_stock'     => $enriched->sum('stock'),
            'total_stock_in'  => $enriched->sum('stock_in_total'),
            'total_sold'      => $enriched->sum('sold_count'),
            'low_stock_count' => $enriched->where('stock_state', 'low')->count(),
            'empty_count'     => $enriched->where('stock_state', 'empty')->count(),
            'fast_count'      => $enriched->where('movement_key', 'fast')->count(),
            'medium_count'    => $enriched->where('movement_key', 'medium')->count(),
            'slow_count'      => $enriched->where('movement_key', 'slow')->count(),
        ];
    }

    public function index(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $inventory = self::buildInventoryAnalytics();
        $products = $inventory['products'];

        // Server-side filter jika ada query params (search, category, stock_status, movement)
        if ($request->filled('search')) {
            $needle = Str::lower(trim($request->search));
            $products = $products->filter(function ($p) use ($needle) {
                return str_contains(Str::lower($p->name ?? ''), $needle)
                    || str_contains(Str::lower($p->part_number ?? ''), $needle)
                    || str_contains(Str::lower($p->category ?? ''), $needle)
                    || str_contains(Str::lower($p->motor_models ?? ''), $needle)
                    || str_contains(Str::lower($p->stock_label ?? ''), $needle);
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $products = $products->where('category', $request->category);
        }

        if ($request->filled('stock_status') && $request->stock_status !== 'all') {
            $products = $products->where('stock_state', $request->stock_status);
        }

        if ($request->filled('movement') && $request->movement !== 'all') {
            $products = $products->where('movement_key', $request->movement);
        }

        $paginatedProducts = $this->paginateCollection($products->values(), 15, $request);
        $allCategories = $inventory['products']->pluck('category')->filter()->unique()->values();
        $showAnalytics = $request->boolean('analytics');

        return view('admin.products.index', [
            'products'      => $paginatedProducts,
            'allProducts'   => $inventory['products'],
            'inventory'     => $inventory,
            'allCategories' => $allCategories,
            'showAnalytics' => $showAnalytics,
        ]);
    }

    private function paginateCollection($items, int $perPage, Request $request): \Illuminate\Pagination\LengthAwarePaginator
    {
        $page = max(1, (int) $request->query('page', 1));
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new \Illuminate\Pagination\LengthAwarePaginator(
            $slice,
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );
    }

    public function create()
    {
        if (auth()->user()->role !== 'admin') abort(403);
        return view('admin.products.form', ['product' => null]);
    }

    public function store(Request $request)
    {
        if (auth()->user()->role !== 'admin') abort(403);

        $validated = $request->validate([
            'name'         => 'required|string|max:200',
            'part_number'  => 'required|string|max:80|unique:products,part_number',
            'category'     => 'required|string|max:80',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'motor_models' => 'nullable|string|max:255',
            'description'  => 'nullable|string|max:2000',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'part_number.unique' => 'Kode Part / SKU tersebut sudah digunakan oleh produk lain. Gunakan kode part unik.',
            'image.max'          => 'Ukuran gambar produk maksimal 2MB.',
        ]);

        // Generate guaranteed unique slug
        $baseSlug = Str::slug($validated['name']) ?: 'produk';
        do {
            $slug = $baseSlug . '-' . Str::lower(Str::random(5));
        } while (Product::where('slug', $slug)->exists());

        $product = Product::create([
            'name'         => trim($validated['name']),
            'slug'         => $slug,
            'part_number'  => trim($validated['part_number']),
            'category'     => trim($validated['category']),
            'motor_models' => isset($validated['motor_models']) ? trim($validated['motor_models']) : null,
            'price'        => (int) $validated['price'],
            'stock'        => (int) $validated['stock'],
            'stock_in'     => (int) $validated['stock'],
            'description'  => $validated['description'] ?? null,
            'is_popular'   => $request->boolean('is_popular'),
        ]);

        if ($request->hasFile('image')) {
            $upload = $this->storeProductImage($request->file('image'), $product->id, $product->part_number);
            $product->update([
                'image'      => $upload['path'],
                'image_data' => $upload['data_uri'],
            ]);
        }

        $this->clearProductCaches();

        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'PRODUCT_CREATE',
                'description' => 'Menambahkan produk baru: ' . $product->name . ' (SKU: ' . $product->part_number . ', Stok Awal: ' . $product->stock . ')',
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk baru "' . $product->name . '" berhasil ditambahkan!');
    }

    public function edit($id)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        $product = Product::findOrFail($id);
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name'         => 'required|string|max:200',
            'part_number'  => 'required|string|max:80|unique:products,part_number,' . $product->id,
            'category'     => 'required|string|max:80',
            'price'        => 'required|numeric|min:0',
            'stock'        => 'required|integer|min:0',
            'add_stock'    => 'nullable|integer|min:0',
            'motor_models' => 'nullable|string|max:255',
            'description'  => 'nullable|string|max:2000',
            'image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'part_number.unique' => 'Kode Part / SKU tersebut sudah digunakan oleh produk lain.',
            'image.max'          => 'Ukuran gambar produk maksimal 2MB.',
        ]);

        $oldStock = (int) $product->stock;
        $addStock = (int) ($validated['add_stock'] ?? 0);
        $newStock = (int) $validated['stock'] + $addStock;

        // Track incoming stock whenever stock increases
        $stockAdded = max(0, $newStock - $oldStock);
        $newStockIn = max((int) ($product->stock_in ?? $oldStock), $oldStock) + $stockAdded;

        $updatePayload = [
            'name'         => trim($validated['name']),
            'part_number'  => trim($validated['part_number']),
            'category'     => trim($validated['category']),
            'motor_models' => isset($validated['motor_models']) ? trim($validated['motor_models']) : null,
            'price'        => (int) $validated['price'],
            'stock'        => $newStock,
            'stock_in'     => $newStockIn,
            'description'  => $validated['description'] ?? null,
            'is_popular'   => $request->boolean('is_popular'),
        ];

        if ($request->hasFile('image')) {
            $upload = $this->storeProductImage($request->file('image'), $product->id, $updatePayload['part_number']);
            $updatePayload['image'] = $upload['path'];
            $updatePayload['image_data'] = $upload['data_uri'];
        }

        $product->update($updatePayload);

        $this->clearProductCaches();

        try {
            $stockNote = $stockAdded > 0 ? " (+{$stockAdded} barang masuk)" : '';
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'PRODUCT_UPDATE',
                'description' => 'Memperbarui produk #' . $product->id . ' ' . $product->name . ' (Stok: ' . $oldStock . ' → ' . $newStock . $stockNote . ')',
                'ip_address'  => $request->ip(),
            ]);
        } catch (\Throwable $e) {}

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk "' . $product->name . '" berhasil diperbarui!');
    }

    public function destroy($id)
    {
        if (auth()->user()->role !== 'admin') abort(403);
        $product = Product::findOrFail($id);
        $name = $product->name;
        $product->delete();

        $this->clearProductCaches();

        try {
            ActivityLog::create([
                'user_id'     => auth()->id(),
                'action'      => 'PRODUCT_DELETE',
                'description' => 'Menghapus produk #' . $id . ' ' . $name,
                'ip_address'  => request()->ip(),
            ]);
        } catch (\Throwable $e) {}

        return back()->with('success', 'Produk "' . $name . '" berhasil dihapus!');
    }

    private function storeProductImage($file, int $productId, string $partNumber): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $mime = $file->getMimeType() ?: 'image/jpeg';
        $rawBytes = file_get_contents($file->getRealPath());
        $dataUri = 'data:' . $mime . ';base64,' . base64_encode($rawBytes);

        $targetDir = public_path('uploads/products');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $safePart = preg_replace('/[^A-Za-z0-9_\-]/', '', $partNumber) ?: 'part';
        $filename = 'prod_' . $productId . '_' . $safePart . '_' . time() . '_' . Str::lower(Str::random(4)) . '.' . $ext;
        $file->move($targetDir, $filename);

        return [
            'path'     => 'uploads/products/' . $filename,
            'data_uri' => $dataUri,
        ];
    }

    private function clearProductCaches(): void
    {
        Cache::forget('popular_products');
        Cache::forget('cheapest_products');
    }
}
