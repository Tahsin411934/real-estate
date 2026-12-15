<?php

namespace App\Http\Controllers\Admin;

use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController
{
    public function __invoke(Request $request, AdminAccess $access): View
    {
        return view('admin.dashboard', [
            'projectCount' => $access->visibleProjects($request->user())->count(),
        ]);
    }
}
