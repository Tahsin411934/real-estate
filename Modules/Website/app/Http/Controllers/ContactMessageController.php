<?php

namespace Modules\Website\Http\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Sales\Models\PropertyInquiry;



class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validateWithBag('contact', [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s().-]{6,28}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:5000'],
            'project_id'=>['nullable','integer',\Illuminate\Validation\Rule::exists('projects','id')->where(fn ($q)=>$q->whereNotNull('published_at')->whereIn('status',['active','upcoming','completed']))],
        ]);

        PropertyInquiry::create($data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Thank you! Your message has been received. Our team will contact you during office hours.'], 201);
        }

        return redirect(route('website.home').'#contact')
            ->with('contact_success', 'Thank you! Your message has been received. Our team will contact you during office hours.');
    }

}
