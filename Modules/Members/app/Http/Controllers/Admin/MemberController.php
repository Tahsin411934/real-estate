<?php

namespace Modules\Members\Http\Controllers\Admin;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Modules\Finance\Services\MemberStatement;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

class MemberController
{
    public function index(Request $request): View
    {
        $request->validate(['applications' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])]]);
        return view('members::admin.members.index', ['pendingApplications' => DB::table('member_applications')->whereIn('member_profile_id',app(\Modules\Members\Services\MemberVisibility::class)->query()->select('member_profiles.id'))->where('status', 'pending')->count(), 'memberProjects'=>app(AdminAccess::class)->visibleProjects($request->user())->get(['id','name'])]);
    }

    public function data(Request $request)
    {
        $request->validate(['applications' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])]]);
        $query = app(\Modules\Members\Services\MemberVisibility::class)->query()->leftJoin('member_applications as application', 'application.member_profile_id', '=', 'member_profiles.id')
            ->select('member_profiles.*', 'application.status as application_status');
        if ($request->filled('applications')) {
            $query->whereNotNull('application.id');
            if ($request->applications !== 'all') $query->where('application.status', $request->applications);
        }
        return DataTables::of($query)
            ->editColumn('status', fn ($member) => view('components.admin.status-badge', ['active' => $member->status === 'active'])->render())
            ->addColumn('actions', fn ($member) =>
            '<a class="row-action-btn" href="'.e(route('admin.members.show', $member->id)).'" aria-label="View member" title="View member"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>'.
            (Gate::allows('manage-members') ? view('components.action-btn', [
                'editUrl' => route('admin.members.edit', $member->id), 'editLabel' => 'Edit member '.$member->member_code,
                'editDialog' => 'member-drawer',
            ])->render() : '')
        )->rawColumns(['actions', 'status'])->toJson();
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.members.index', ['create' => 1]);
    }

    public function edit(int $member, Request $request): JsonResponse|RedirectResponse
    {
        $record = $this->member($member);
        if (!$request->expectsJson()) return redirect()->route('admin.members.index', ['edit' => $member]);
        return response()->json([
            'data' => $record, 'version' => $this->version($record),
            'update_url' => route('admin.members.update', $member), 'email_locked' => $record->user_id !== null,
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        return $this->save($request);
    }

    public function update(int $member, Request $request): JsonResponse|RedirectResponse
    {
        return $this->save($request, $member);
    }

    private function save(Request $request, ?int $id = null): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:32'],
            'contact_email' => ['required_with:password', 'nullable', 'email', 'max:254'],
            'password' => ['nullable', 'confirmed', PasswordRule::defaults()],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'version' => [$id ? 'required' : 'prohibited', 'string', 'size:64'],
            'project_id' => ['nullable','integer','exists:projects,id'],
        ]);
        $version = $data['version'] ?? null;
        unset($data['version'], $data['password']);
        $projectIds=app(AdminAccess::class)->projectIds($request->user(),'members.manage');
        if ($id) {
            $existing=$this->member($id);
            if ($projectIds!==null) abort_unless(in_array((int)$existing->project_id,$projectIds,true),403);
            unset($data['project_id']);
        } elseif ($projectIds!==null) {
            $selected=(int)($data['project_id'] ?? (count($projectIds)===1 ? $projectIds[0] : 0));
            abort_unless(in_array($selected,$projectIds,true),403);
            $data['project_id']=$selected;
        }
        try {
            $id = DB::transaction(function () use ($data, $id, $version, $request) {
                if ($id) {
                    $member = app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $id)->lockForUpdate()->first();
                    abort_if(!$member, 404);
                    abort_unless(hash_equals($this->version($member), $version), 409, 'Member information changed. Reload before saving.');
                    $application = DB::table('member_applications')->where('member_profile_id', $id)->first();
                    if ($application && $application->status !== 'approved' && $data['status'] === 'active') {
                        throw ValidationException::withMessages(['status' => 'Review and approve the membership application in Member details before activating this member.']);
                    }
                    if ($member->user_id && $data['contact_email'] !== $member->contact_email) {
                        throw ValidationException::withMessages(['contact_email' => 'This member has a linked login. Keep the verified login email or contact an administrator to review the account link.']);
                    }
                    app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $id)->update($data + ['updated_at' => now()]);
                } else {
                    $id = app(\Modules\Members\Services\MemberVisibility::class)->query()->insertGetId($data + [
                        'member_code' => 'MB-'.Str::upper((string) Str::ulid()), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                if ($request->filled('password')) {
                    $this->setPortalPassword($this->member($id), $request);
                }
                $this->audit($request, $id, 'member.saved');
                return $id;
                }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['contact_email' => 'This email was assigned by another request. Reload and review the portal account.']);
        }
        return $request->expectsJson()
            ? response()->json(['id' => $id, 'message' => 'Member saved.'])
            : redirect()->route('admin.members.show', $id)->with('status', 'Member saved.');
    }

    public function show(int $member, MemberStatement $statement): View
    {
        $member = $this->member($member);
        $user = $member->user_id ? User::find($member->user_id) : null;
        return view('members::admin.members.show', [
            'member' => $member, 'portalUser' => $user, 'statement' => $statement->forMember($member->id),
            'application' => DB::table('member_applications as a')->leftJoin('projects as p', 'p.id', '=', 'a.preferred_project_id')
                ->leftJoin('users as reviewer', 'reviewer.id', '=', 'a.reviewed_by_user_id')->where('a.member_profile_id', $member->id)
                ->first(['a.*', 'p.name as project_name', 'reviewer.name as reviewer_name']),
        ]);
    }

    public function review(int $member, Request $request): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])],
            'review_note' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($member, $request, $data) {
            $profile = app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $member)->lockForUpdate()->first();
            abort_unless($profile, 404);
            $application = DB::table('member_applications')->where('member_profile_id', $member)->lockForUpdate()->first();
            abort_unless($application, 404);
            abort_unless($application->status === 'pending', 409, 'This application has already been reviewed. Reload to see the decision.');
            abort_if($profile->user_id !== null, 409, 'Review the existing portal account before processing this application.');
            DB::table('member_applications')->where('id', $application->id)->update([
                'status' => $data['decision'], 'reviewed_by_user_id' => $request->user()->id,
                'reviewed_at' => now(), 'review_note' => $data['review_note'] ?? null,
            ]);
            app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $member)->update(['status' => $data['decision'] === 'approved' ? 'active' : 'inactive', 'updated_at' => now()]);
            $this->audit($request, $member, 'member.application.'.$data['decision']);
        }, 3);
        return back()->with('status', $data['decision'] === 'approved'
            ? 'Membership approved. You can now create the member’s portal login below.' : 'Membership application rejected. Portal access remains disabled.');
    }

    public function credentials(int $member, Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'existing_user_email' => ['nullable', 'email'],
            'confirm_link' => ['sometimes', 'accepted'],
        ]);
        try {
            DB::transaction(function () use ($member, $request) {
                $profile = app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $member)->lockForUpdate()->first();
                abort_if(!$profile, 404);
                $this->setPortalPassword($profile, $request);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['portal' => 'The account was updated by another request. Reload and retry.']);
        }
        return back()->with('status', 'Portal password saved. The member can sign in using their email and password.');
    }

    private function setPortalPassword(object $profile, Request $request): void
    {
        $application = DB::table('member_applications')->where('member_profile_id', $profile->id)->first();
        if ($application && $application->status !== 'approved') {
            throw ValidationException::withMessages(['portal' => 'Approve the membership application before assigning portal access.']);
        }
        if ($profile->status !== 'active' || !$profile->contact_email) {
            throw ValidationException::withMessages(['contact_email' => 'An active member and email are required to set a portal password.']);
        }
        $user = $profile->user_id
            ? User::whereKey($profile->user_id)->lockForUpdate()->firstOrFail()
            : User::where('email', $profile->contact_email)->lockForUpdate()->first();
        if ($user && app(AdminAccess::class)->canEnter($user)) {
            throw ValidationException::withMessages(['contact_email' => 'Use a dedicated member account for portal access.']);
        }
        if (!$profile->user_id && $user) {
            if ($request->input('existing_user_email') !== $user->email || !$request->boolean('confirm_link')) {
                throw ValidationException::withMessages(['contact_email' => 'This email already has an account. Save the member without a password, then review the account link in Member details.']);
            }
            if (DB::table('member_profiles')->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['contact_email' => 'This account is assigned or has admin access. Use a dedicated member account.']);
            }
        }
        $user ??= new User(['name' => $profile->full_name, 'email' => $profile->contact_email]);
        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'member_portal_status' => $user->member_portal_status === 'suspended' ? 'suspended' : 'active',
            'remember_token' => Str::random(60),
        ])->save();
        app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $profile->id)->update(['user_id' => $user->id, 'updated_at' => now()]);
        Password::broker()->deleteToken($user);
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
        $this->audit($request, $profile->id, 'member.portal.password-set');
    }

    public function access(int $member, Request $request): RedirectResponse
    {
        $data = $request->validate(['portal_status' => ['required', Rule::in(['active', 'suspended'])]]);
        DB::transaction(function () use ($member, $request, $data) {
            $profile = app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $member)->lockForUpdate()->first();
            abort_if(!$profile || !$profile->user_id, 404);
            $user = User::whereKey($profile->user_id)->lockForUpdate()->firstOrFail();
            $status = $data['portal_status'] === 'active' && !$user->email_verified_at ? 'invited' : $data['portal_status'];
            $user->forceFill(['member_portal_status' => $status, 'remember_token' => Str::random(60)])->save();
            $this->audit($request, $member, 'member.portal.'.$data['portal_status']);
        }, 3);
        return back()->with('status', 'Portal access updated.');
    }

    public function member(int $id): object
    {
        $member = app(\Modules\Members\Services\MemberVisibility::class)->query()->where('id', $id)->first();
        abort_if(!$member, 404);
        return $member;
    }

    public function version(object $member): string
    {
        return hash('sha256', json_encode($member, JSON_THROW_ON_ERROR));
    }

    private function audit(Request $request, int $member, string $action): void
    {
        DB::table('activity_logs')->insert([
            'actor_user_id' => $request->user()->id, 'action' => $action, 'subject_type' => 'member', 'subject_id' => $member,
        ]);
    }
}
