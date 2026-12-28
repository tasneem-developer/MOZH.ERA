<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ColorController extends Controller
{
    public function index()
    {
        $colors = Color::query()
            ->orderBy('name')
            ->get();

        return view('admin.colors.index', compact('colors'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'hex_code' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
                Rule::unique('colors', 'hex_code'),
            ],
        ], [
            'name.required' => 'اسم اللون مطلوب.',
            'hex_code.required' => 'اختاري درجة اللون.',
            'hex_code.regex' => 'كود اللون يجب أن يكون بصيغة HEX صحيحة مثل #5F1B27.',
            'hex_code.unique' => 'درجة اللون هذه مضافة مسبقًا.',
        ]);

        Color::query()->forceCreate([
            'name' => trim($validated['name']),
            'hex_code' => strtoupper($validated['hex_code']),
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة اللون بنجاح.');
    }

    public function update(Request $request, Color $color)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'hex_code' => [
                'required',
                'regex:/^#[0-9A-Fa-f]{6}$/',
                Rule::unique('colors', 'hex_code')->ignore($color->id),
            ],
        ], [
            'name.required' => 'اسم اللون مطلوب.',
            'hex_code.required' => 'اختاري درجة اللون.',
            'hex_code.regex' => 'كود اللون غير صحيح.',
            'hex_code.unique' => 'درجة اللون هذه مضافة مسبقًا.',
        ]);

        $color->update([
            'name' => trim($validated['name']),
            'hex_code' => strtoupper($validated['hex_code']),
        ]);

        return back()->with('success', 'تم تحديث اللون بنجاح.');
    }

public function toggleStatus(Color $color)
{
    $color->forceFill([
        'is_active' => !$color->is_active,
    ])->save();

    $message = $color->is_active
        ? 'تم تفعيل اللون بنجاح.'
        : 'تم تعطيل اللون بنجاح.';

    return back()->with('success', $message);
}
}
