<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
   public function index(Request $request)
{
    $search = $request->query('search');
    $status = $request->query('status');
    $sort = $request->query('sort', 'newest');

    $query = Category::withCount('products');

    // البحث بالاسم أو الوصف
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    // فلترة حالة التصنيف
    if ($status === 'active') {
        $query->where('is_active', true);
    } elseif ($status === 'inactive') {
        $query->where('is_active', false);
    }

    // خيارات الترتيب المسموح بها
    $sortOptions = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'name_asc' => ['name', 'asc'],
        'name_desc' => ['name', 'desc'],
        'products_desc' => ['products_count', 'desc'],
        'products_asc' => ['products_count', 'asc'],
    ];

    // منع تمرير أسماء أعمدة غير معتمدة
    if (!array_key_exists($sort, $sortOptions)) {
        $sort = 'newest';
    }

    [$column, $direction] = $sortOptions[$sort];

    $categories = $query
        ->orderBy($column, $direction)
        ->paginate(12)
        ->withQueryString();
$hasAnyCategories = Category::exists();
   return view('admin.categories.index', compact(
    'categories',
    'search',
    'status',
    'sort',
    'hasAnyCategories'
));
}
    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')
                ->store('categories', 'public');
        }

        Category::create($data);

        return redirect()->route('admin.categories.index')
            ->with('success', 'تمت إضافة التصنيف بنجاح.');
    }

    public function show(Category $category)
    {
        return redirect()->route('admin.categories.edit', $category);
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('image')) {
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }

            $data['image'] = $request->file('image')
                ->store('categories', 'public');
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')

        ->with('success', 'تم تحديث التصنيف بنجاح.');
    }

    public function toggleStatus(Category $category)
{
    $category->update([
        'is_active' => !$category->is_active,
    ]);

    $message = $category->is_active
        ? 'تم تفعيل التصنيف بنجاح.'
        : 'تم تعطيل التصنيف بنجاح.';

    return redirect()
        ->route('admin.categories.index')
        ->with('success', $message);
}

    public function destroy(Category $category)
    {
        $category->update(['is_active' => false]);

        return redirect()->route('admin.categories.index')
            ->with('success', 'تم تعطيل التصنيف بنجاح.');
    }


}
