<?php

namespace Modules\Sales\Http\Controllers\Admin;

use Illuminate\View\View;
use Modules\Sales\Services\InquiryVisibility;
use Yajra\DataTables\Facades\DataTables;

class PropertyInquiryController
{
    public function index(): View
    {
        return view('sales::admin.property-inquiries.index');
    }

    public function data(InquiryVisibility $visibility)
    {
        return DataTables::of($visibility->query()->leftJoin('projects as p','p.id','=','contact_messages.project_id')->select('contact_messages.id','contact_messages.name','contact_messages.phone','contact_messages.email','contact_messages.message','contact_messages.created_at','p.name as project_name'))->toJson();
    }
}
