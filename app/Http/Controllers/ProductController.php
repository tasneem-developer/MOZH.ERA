<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Product;
use App\Models\Category;

class ProductController extends Controller
{
    // عرض جميع المنتجات مع إمكانية التصفية حسب التصنيف
    public function index(Request $request)
    {
        $query = Product::where('is_active', true)
            ->with(['images', 'variants.color', 'variants.size', 'category']);

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        $products = $query->latest()->paginate(12);

        $categories = Category::where('is_active', true)->get();

        return view('products.index', compact('products', 'categories'));
    }

    // عرض تفاصيل منتج محدد
    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'variants.color', 'variants.size', 'category']);

        return view('products.show', compact('product'));
    }
}
