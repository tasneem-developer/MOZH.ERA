<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    // عرض صفحة التواصل
    public function create()
    {
        return view('contact');
    }

    // حفظ رسالة العميل
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'subject' => 'required|string|max:200',
            'message' => 'required|string',
        ]);

        ContactMessage::create($data);

        return redirect()->route('contact.create')
            ->with('success', 'تم إرسال رسالتك بنجاح، شكرًا لتواصلك معنا.');
    }
}
