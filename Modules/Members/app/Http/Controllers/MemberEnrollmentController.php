<?php

namespace Modules\Members\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Members\Http\Requests\EnrollMemberRequest;
use Modules\Members\Services\MemberEnrollment;

class MemberEnrollmentController
{
    public function create(Request $request)
    {
        $projects = DB::table('projects')->where('published_at', '<=', now()->utc())
            ->whereIn('status', ['active', 'upcoming', 'completed'])->orderBy('name')->get(['id', 'name']);
        return response()->view('members::enrollment.create', compact('projects'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(EnrollMemberRequest $request, MemberEnrollment $enrollment)
    {
        $enrollment->submit($request->validated());
        if ($request->expectsJson()) return response()->json(['message' => MemberEnrollment::SUCCESS], 201)->header('Cache-Control', 'no-store');
        return redirect()->route('members.join')->with('enrollment_success', MemberEnrollment::SUCCESS);
    }
}
