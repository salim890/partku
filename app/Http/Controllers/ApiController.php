<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    /**
     * Endpoint untuk mendapatkan produk (JSON) serta mendukung pencarian cepat Command Palette (?q=).
     */
    public function products(Request $request)
    {
        $query = Product::query();

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('part_number', 'like', "%{$term}%")
                  ->orWhere('category', 'like', "%{$term}%")
                  ->orWhere('motor_models', 'like', "%{$term}%");
            });
        }

        if ($request->filled('limit')) {
            $limit = min(50, max(1, (int) $request->query('limit', 20)));
            $query->take($limit);
        }

        $products = $query->orderByDesc('is_popular')->orderBy('id', 'desc')->get()->map(function ($p) {
            return [
                'id'              => $p->id,
                'name'            => $p->name,
                'slug'            => $p->slug,
                'part_number'     => $p->part_number,
                'price'           => $p->price,
                'formatted_price' => $p->formatted_price,
                'stock'           => $p->stock,
                'total_stock'     => $p->total_stock,
                'category'        => $p->category,
                'motor_models'    => $p->motor_models,
                'image_url'       => $p->image_url,
                'url'             => route('produk.detail', $p->slug),
                'add_cart_url'    => route('cart.add', $p->id),
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Data produk berhasil diambil',
            'data'    => $products,
        ], 200);
    }
}
