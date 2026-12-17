<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('products.index', ['products' => Product::active()->orderBy('price')->get()]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->active, 404);

        return view('products.show', compact('product'));
    }
}
