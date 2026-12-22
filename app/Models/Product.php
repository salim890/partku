<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'part_number', 'category', 'motor_models',
        'price', 'stock', 'stock_in', 'description', 'image', 'image_data', 'is_popular',
    ];

    protected $casts = [
        'is_popular' => 'boolean',
        'price'      => 'integer',
        'stock'      => 'integer',
        'stock_in'   => 'integer',
    ];

    public function getFormattedPriceAttribute()
    {
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    public function getMotorModelsArrayAttribute()
    {
        if (empty($this->motor_models)) {
            return [];
        }
        return array_map('trim', explode(',', $this->motor_models));
    }

    public function getImageUrlAttribute()
    {
        // 1. Jika image langsung berupa Data URI atau URL absolut
        if (!empty($this->image)) {
            if (str_starts_with($this->image, 'data:image/') || str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
                return $this->image;
            }
            // 2. Cek path tersimpan (misal: uploads/products/xxx.jpg)
            $cleanRel = ltrim($this->image, '/');
            if (file_exists(public_path($cleanRel))) {
                return asset($cleanRel);
            }
            $base = basename($cleanRel);
            if (file_exists(public_path('uploads/products/' . $base))) {
                return asset('uploads/products/' . $base);
            }
            if (file_exists(public_path('images/products/' . $base))) {
                return asset('images/products/' . $base);
            }
        }

        // 3. Fallback Anti-Hilang Wasmer: Base64 Data URI dari database Supabase
        if (!empty($this->image_data) && str_starts_with($this->image_data, 'data:image/')) {
            return $this->image_data;
        }

        // 4. Cek foto asli di folder public/uploads/products & public/images/products berdasarkan ID atau Part Number
        $extensions = ['jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG', 'WEBP'];
        $cleanPartNumber = str_replace(['-', ' ', '/'], '', $this->part_number ?? '');

        foreach (['uploads/products/', 'images/products/'] as $folder) {
            foreach ($extensions as $ext) {
                if (file_exists(public_path($folder . $this->id . '.' . $ext))) {
                    return asset($folder . $this->id . '.' . $ext);
                }
                if (!empty($this->part_number) && file_exists(public_path($folder . $this->part_number . '.' . $ext))) {
                    return asset($folder . $this->part_number . '.' . $ext);
                }
                if (!empty($cleanPartNumber) && file_exists(public_path($folder . $cleanPartNumber . '.' . $ext))) {
                    return asset($folder . $cleanPartNumber . '.' . $ext);
                }
            }
        }

        // Fallback ke Iconify jika foto tidak ada
        $name = strtolower($this->name);
        $mapping = [
            ['keywords' => ['oli', 'oil', 'gardan'],           'icon' => 'mdi:oil',              'color' => '8b4513'],
            ['keywords' => ['busi', 'spark plug'],             'icon' => 'mdi:flash',            'color' => 'ffc107'],
            ['keywords' => ['filter', 'air/c', 'screen'],      'icon' => 'mdi:air-filter',       'color' => '0d6efd'],
            ['keywords' => ['v-belt', 'belt'],                 'icon' => 'mdi:alpha-v-circle',   'color' => '198754'],
            ['keywords' => ['roller', 'weight'],               'icon' => 'mdi:circle-multiple',  'color' => '198754'],
            ['keywords' => ['kampas ganda', 'clutch shoe'],    'icon' => 'mdi:cog',              'color' => '20c997'],
            ['keywords' => ['kampas rem', 'brake pad', 'brake shoe'], 'icon' => 'mdi:car-brake-alert', 'color' => 'dc3545'],
            ['keywords' => ['aki', 'battery'],                 'icon' => 'mdi:car-battery',      'color' => '0066cc'],
            ['keywords' => ['lampu', 'headlight', 'winker', 'taillight'], 'icon' => 'mdi:lightbulb-on', 'color' => 'ffc107'],
        ];

        foreach ($mapping as $item) {
            foreach ($item['keywords'] as $keyword) {
                if (str_contains($name, $keyword)) {
                    return "https://api.iconify.design/{$item['icon']}.svg?color=%23{$item['color']}&width=200&height=200";
                }
            }
        }

        return "https://api.iconify.design/mdi:cog.svg?color=%23666666&width=200&height=200";
    }

    // Relasi ke tabel Review
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
    // Fungsi otomatis untuk menghitung total stok dari semua varian
    public function getTotalStockAttribute()
    {
        // Jika produk punya varian, jumlahkan semua stok varian
        if ($this->variants()->exists()) {
            return $this->variants()->sum('stock');
        }
        // Jika tidak punya varian, pakai stok biasa
        return $this->stock;
    }
    // Relasi ke tabel Varian
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    // Hitung rata-rata rating (misal: 4.5)
    public function getAverageRatingAttribute()
    {
        $avg = $this->reviews()->avg('rating');
        return $avg ? round($avg, 1) : 0;
    }

    // Hitung total ulasan
    public function getReviewCountAttribute()
    {
        return $this->reviews()->count();
    }
}