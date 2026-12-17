<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validateWithBag('contact', [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,28}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::table('contact_messages')->insert($data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Thank you! Your message has been received. Our team will contact you during office hours.'], 201);
        }

        return redirect(route('website.home').'#contact')
            ->with('contact_success', 'Thank you! Your message has been received. Our team will contact you during office hours.');
    }

    public function index(): View
    {
        return view('admin.property-inquiries.index');
    }

    public function data()
    {
        return DataTables::of(DB::table('contact_messages')->select('id', 'name', 'phone', 'email', 'message', 'created_at'))
            ->toJson();
    }
}
