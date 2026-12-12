<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    public function index()
    {
        $popularProducts = Cache::remember('popular_products', 3600, function () {
            return Product::where('is_popular', true)->take(8)->get();
        });

        $cheapestProducts = Cache::remember('cheapest_products', 3600, function () {
            return Product::orderBy('price', 'asc')->take(4)->get();
        });

        $showcaseProducts = Cache::remember('showcase_products', 3600, function () {
            return Product::orderByDesc('is_popular')->orderBy('id', 'desc')->take(10)->get();
        });

        $totalProductsCount = Cache::remember('total_products_count', 3600, function () {
            return Product::count();
        });

        $categories = [
            ['name' => 'Mesin',       'icon' => 'bi-gear-fill',             'color' => '#e11d48', 'desc' => 'Oli, Busi, Filter'],
            ['name' => 'CVT',         'icon' => 'bi-arrow-repeat',          'color' => '#10b981', 'desc' => 'V-Belt, Roller, Kampas Ganda'],
            ['name' => 'Pengereman',  'icon' => 'bi-disc-fill',             'color' => '#f59e0b', 'desc' => 'Kampas Rem Depan & Belakang'],
            ['name' => 'Kelistrikan', 'icon' => 'bi-lightning-charge-fill', 'color' => '#3b82f6', 'desc' => 'Aki, Lampu, Sein'],
        ];

        return view('home', compact(
            'popularProducts',
            'cheapestProducts',
            'showcaseProducts',
            'totalProductsCount',
            'categories'
        ));
    }
}
