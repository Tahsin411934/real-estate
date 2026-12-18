<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\View\View;
use Modules\Sales\Models\PropertyInquiry;
use Yajra\DataTables\Facades\DataTables;

class PropertyInquiryController
{
    public function index(): View
    {
        return view('sales::admin.property-inquiries.index');
    }

    public function data()
    {
        return DataTables::of(PropertyInquiry::query()->select('id', 'name', 'phone', 'email', 'message', 'created_at'))->toJson();
    }
}
