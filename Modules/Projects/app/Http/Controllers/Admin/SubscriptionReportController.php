<?php

namespace Modules\Projects\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Projects\Services\ProjectSubscription;
use Modules\Projects\Services\SubscriptionReport;
use Yajra\DataTables\Facades\DataTables;

class SubscriptionReportController
{
    public function __construct(private SubscriptionReport $report) {}

    public function index(Request $request, ProjectSubscription $billing)
    {
        $filters = $this->filters($request);
        $this->report->refresh($billing);
        return view('projects::platform.subscription-report', [
            'filters' => $filters, 'totals' => $this->report->totals($filters), 'report' => $this->report,
            'projects' => DB::table('projects')->orderBy('name')->get(['id', 'name']),
            'plans' => DB::table('subscription_plans')->orderBy('name')->get(['id', 'name', 'is_active']),
        ]);
    }

    public function data(string $kind, Request $request, ProjectSubscription $billing)
    {
        $filters = $this->filters($request);
        $this->report->refresh($billing);
        $query = $this->report->{$kind}($filters);
        $table = DataTables::of($query);
        foreach ($kind === 'projects' ? ['charged_minor', 'collected_minor', 'outstanding_minor', 'overdue_minor'] : ['amount_minor'] as $column) {
            $table->editColumn($column, fn ($row) => $this->report->money($row->{$column}));
        }
        if ($kind === 'projects') {
            $table->editColumn('subscription_status', fn ($row) => view('components.admin.status-badge', ['active' => $row->subscription_status === 'Active', 'activeLabel' => 'Active', 'inactiveLabel' => $row->subscription_status])->render());
        } else {
            $table->editColumn('paid_at', fn ($row) => $this->localPaidAt($row->paid_at));
        }
        if ($kind === 'invoices') {
            $table->addColumn('invoice_status', fn ($row) => view('components.admin.status-badge', ['active' => $row->paid_at !== null, 'activeLabel' => 'Paid', 'inactiveLabel' => $row->due_on <= today('Asia/Dhaka')->toDateString() ? 'Due' : 'Upcoming'])->render());
        }
        return $table->addColumn('actions', fn ($row) => view('components.action-btn', ['viewUrl' => route('platform.projects.show', $row->project_id), 'viewLabel' => 'View project subscription'])->render())
            ->rawColumns(['actions', 'subscription_status', 'invoice_status'])->toJson();
    }

    public function export(string $kind, Request $request, ProjectSubscription $billing)
    {
        $filters = $this->filters($request);
        $this->report->refresh($billing);
        $query = $this->report->{$kind}($filters);
        $query->orderBy($kind === 'projects' ? 'p.name' : ($kind === 'payments' ? 'i.paid_at' : 'i.period_on'));
        return response()->streamDownload(function () use ($kind, $query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            $headers = match ($kind) {
                'projects' => ['Project code', 'Project', 'Project Admin', 'Agreed plan', 'Current status', 'Charges (BDT)', 'Collected against charges (BDT)', 'Outstanding incl. upcoming (BDT)', 'Overdue (BDT)'],
                'invoices' => ['Project', 'Agreed plan', 'Billing period', 'Due date', 'Amount (BDT)', 'Status', 'Paid at (Asia/Dhaka)', 'Payment reference'],
                'payments' => ['Project', 'Project Admin', 'Agreed plan', 'Billing period', 'Received at (Asia/Dhaka)', 'Amount (BDT)', 'Payment reference'],
            };
            fputcsv($output, $headers, ',', '"', '');
            foreach ($query->cursor() as $row) {
                $values = match ($kind) {
                    'projects' => [$row->code, $row->project_name, $row->email, $row->plan_name, $row->subscription_status, $this->report->decimal($row->charged_minor), $this->report->decimal($row->collected_minor), $this->report->decimal($row->outstanding_minor), $this->report->decimal($row->overdue_minor)],
                    'invoices' => [$row->project_name, $row->plan_name, $row->period_on, $row->due_on, $this->report->decimal($row->amount_minor), $row->paid_at ? 'Paid' : ($row->due_on <= today('Asia/Dhaka')->toDateString() ? 'Due' : 'Upcoming'), $this->localPaidAt($row->paid_at), $row->payment_reference],
                    'payments' => [$row->project_name, $row->email, $row->plan_name, $row->period_on, $this->localPaidAt($row->paid_at), $this->report->decimal($row->amount_minor), $row->payment_reference],
                };
                fputcsv($output, array_map($this->csvCell(...), $values), ',', '"', '');
            }
            fclose($output);
        }, 'buildself-subscription-'.$kind.'-'.$filters['from'].'-'.$filters['to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function filters(Request $request): array
    {
        $today = today('Asia/Dhaka');
        $request->merge([
            'from' => $request->input('from', $today->copy()->startOfMonth()->toDateString()),
            'to' => $request->input('to', $today->toDateString()),
            'status' => $request->input('status', 'all'),
            'view'=>$request->input('view','projects'),
        ]);
        return $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'plan_id' => ['nullable', 'integer', 'exists:subscription_plans,id'],
            'status' => ['required', Rule::in(['all', 'active', 'expired', 'scheduled','suspended'])],
            'view'=>['required',Rule::in(['projects','invoices','payments'])],
        ]);
    }

    private function localPaidAt(?string $value): ?string
    {
        return $value ? CarbonImmutable::parse($value, 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d H:i:s') : null;
    }

    private function csvCell(mixed $value): string
    {
        $value = (string) ($value ?? '');
        return preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
