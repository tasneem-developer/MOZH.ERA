<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Product;
class HomeController extends Controller
{
  public function index()
    {
        // جلب التصنيفات النشطة
        $categories = Category::where('is_active', true)
            ->get();

        // جلب أحدث المنتجات النشطة
        $products = Product::where('is_active', true)
->with(['images', 'category'])
            ->latest()
            ->take(8)
            ->get();

        // عرض الصفحة الرئيسية مع البيانات
        return view('home', compact('categories', 'products'));
    }}
