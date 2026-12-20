<?php

namespace Modules\Members\Http\Controllers;

use Modules\Finance\Services\MemberStatement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MemberPortalController
{
    public function dashboard(Request $request, MemberStatement $statement)
    {
        if (app(\Modules\AccessControl\Services\AdminAccess::class)->hasGlobal($request->user(), 'access.manage')) return redirect()->route('platform.projects.index');
        if (Gate::allows('access-admin')) return redirect()->route('admin.dashboard');
        $member = DB::table('member_profiles')->where('user_id', $request->user()->id)->first();
        if (!$member) return view('members::portal.unlinked');
        abort_unless($request->user()->member_portal_status === 'active' && $request->user()->email_verified_at, 403,
            'Contact the office to set your password or restore portal access.');
        return view('members::portal.dashboard', ['member' => $member, 'statement' => $statement->forMember($member->id)]);
    }

    public function receipt(int $receipt, Request $request)
    {
        $member = DB::table('member_profiles')->where('user_id', $request->user()->id)->first();
        abort_unless($member && $request->user()->member_portal_status === 'active' && $request->user()->email_verified_at, 403);
        $record = DB::table('money_receipts as receipt')
            ->join('sale_payments as payment', 'payment.id', '=', 'receipt.payment_id')
            ->join('property_sales as sale', 'sale.id', '=', 'payment.sale_id')
            ->join('properties as property', 'property.id', '=', 'sale.property_id')
            ->join('projects as project', 'project.id', '=', 'sale.project_id')
            ->leftJoin('sale_payment_reversals as reversal', 'reversal.payment_id', '=', 'payment.id')
            ->where('sale.customer_profile_id', $member->id)->where('receipt.id', $receipt)
            ->first(['receipt.*', 'payment.amount', 'payment.received_on', 'payment.method', 'payment.payment_number',
                'property.code as property_code', 'project.name as project_name', 'reversal.id as reversal_id']);
        abort_if(!$record, 404);
        $record->member_name = $member->full_name;
        $record->member_code = $member->member_code;
        return view('finance::receipts.show', ['receipt' => $record, 'backUrl' => route('dashboard')]);
    }
}
