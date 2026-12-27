<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountStatusHistory;
use App\Models\User;
use App\Services\StudentAccountLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountManagementController extends Controller
{
    public function storeStaffAccount(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        $staff = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::password(48)),
            'role' => 'staff',
            'account_status' => 'active',
        ]);
        $status = Password::sendResetLink(['email' => $staff->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => 'The staff account was created, but the password setup email could not be sent: ' . __($status),
            ]);
        }

        return redirect()->route('admin.accounts.index')
            ->with('authStatus', 'Staff account created and password setup email sent.');
    }

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'max:32'],
        ]);
        $search = Str::upper(trim($filters['search'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $students = User::query()->where('role', 'student');

        $accountQuery = (clone $students);

        if ($search === '') {
            $accountQuery->whereRaw('1 = 0');
        } else {
            $accountQuery->where('student_id', $search);
        }

        $accounts = $accountQuery
            ->with([
                'student',
                'latestAccountStatusChange.changedBy',
                'latestAccountStatusChange.residentialRecord',
            ])
            ->when($status !== 'all', fn ($query) => $query->where('account_status', $status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $account) => [
                'id' => $account->id,
                'student_id' => $account->student_id,
                'name' => $account->name,
                'email' => $account->email,
                'programme' => $account->student?->programme,
                'account_status' => $account->account_status,
                'created_at' => $account->created_at?->toIso8601String(),
                'last_change' => $account->latestAccountStatusChange ? [
                    'previous_status' => $account->latestAccountStatusChange->previous_status,
                    'new_status' => $account->latestAccountStatusChange->new_status,
                    'reason' => $account->latestAccountStatusChange->reason,
                    'effective_at' => $account->latestAccountStatusChange->effective_at?->toIso8601String(),
                    'changed_by' => $account->latestAccountStatusChange->changedBy?->name,
                    'residential_record' => $account->latestAccountStatusChange->residentialRecord
                        ? "{$account->latestAccountStatusChange->residentialRecord->academic_session} semester {$account->latestAccountStatusChange->residentialRecord->semester}"
                        : null,
                ] : null,
            ]);

        $allStudents = clone $students;
        $statuses = (clone $allStudents)
            ->distinct()
            ->orderBy('account_status')
            ->pluck('account_status')
            ->merge(User::ACCOUNT_STATUSES)
            ->unique()
            ->values();

        return Inertia::render('Admin/AccountManagement', [
            'accounts' => $accounts,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => $statuses,
            'summary' => [
                'total' => (clone $allStudents)->count(),
                'active' => (clone $allStudents)->where('account_status', 'active')->count(),
                'restricted' => (clone $allStudents)->where('account_status', '!=', 'active')->count(),
            ],
            'recentChanges' => AccountStatusHistory::query()
                ->with(['user:id,name,student_id', 'changedBy:id,name', 'residentialRecord:id,academic_session,semester'])
                ->latest('effective_at')
                ->limit(3)
                ->get()
                ->map(fn (AccountStatusHistory $change) => [
                    'student_name' => $change->user?->name ?? 'Account no longer available',
                    'student_id' => $change->user?->student_id,
                    'previous_status' => $change->previous_status,
                    'new_status' => $change->new_status,
                    'reason' => $change->reason,
                    'changed_by' => $change->changedBy?->name ?? 'System',
                    'effective_at' => $change->effective_at?->toIso8601String(),
                    'residential_record' => $change->residentialRecord
                        ? "{$change->residentialRecord->academic_session} semester {$change->residentialRecord->semester}"
                        : null,
                ]),
        ]);
    }

    public function storeResidentialRecord(
        Request $request,
        StudentAccountLifecycleService $lifecycle,
    ): RedirectResponse {
        $studentId = Str::upper(trim((string) $request->input('student_id')));
        $account = User::query()->where('student_id', $studentId)->first();
        $rules = [
            'student_id' => ['required', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'ic_number' => ['nullable', 'string', 'max:32'],
            'programme' => ['nullable', 'string', 'max:255'],
            'academic_session' => ['required', 'regex:/^\\d{4}\\/\\d{4}$/'],
            'semester' => ['required', 'integer', 'between:1,2'],
            'residential_status' => ['required', Rule::in(['resident', 'non_resident'])],
            'placement_start_date' => ['nullable', 'date'],
            'placement_end_date' => ['nullable', 'date', 'after_or_equal:placement_start_date'],
            'semester_completed_at' => ['nullable', 'date', 'before_or_equal:today'],
            'source_reference' => ['nullable', 'string', 'max:255'],
        ];

        if ($request->input('residential_status') === 'resident') {
            $rules['email'][] = Rule::unique('users', 'email')->ignore($account?->id);
        }

        $data = $request->validate($rules);
        $data['student_id'] = Str::upper(trim($data['student_id']));
        $data['email'] = isset($data['email']) ? Str::lower($data['email']) : null;
        $data['ic_number'] = isset($data['ic_number']) ? trim($data['ic_number']) : null;
        [$sessionStart, $sessionEnd] = array_map('intval', explode('/', $data['academic_session']));

        if ($sessionEnd !== $sessionStart + 1) {
            throw ValidationException::withMessages([
                'academic_session' => 'Enter an academic session with consecutive years, such as 2026/2027.',
            ]);
        }

        if ($data['residential_status'] === 'resident' && ! $account && ! $data['email']) {
            throw ValidationException::withMessages([
                'email' => 'An email address is required to create the student account.',
            ]);
        }

        if ($data['residential_status'] === 'resident' && ! $account && User::query()->where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This email is already linked to another account.',
            ]);
        }

        $result = $lifecycle->receiveConfirmedRecord($data, $request->user());

        if ($result['created'] && $result['setupEmailStatus'] !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => 'The student account was created, but the password setup email could not be sent: ' . __($result['setupEmailStatus']),
            ]);
        }

        $message = match (true) {
            $result['created'] => 'Student account created and password setup email sent.',
            $result['statusChanged'] => 'Residential record saved and account status updated.',
            default => 'Residential record received and saved. No account status change was needed.',
        };

        return redirect()->route('admin.accounts.index')->with('authStatus', $message);
    }

    public function updateStatus(Request $request, User $user, StudentAccountLifecycleService $lifecycle): RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(User::ACCOUNT_STATUSES)],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $lifecycle->correctStatus($user, $data['status'], trim($data['reason']), $request->user());

        return redirect()->route('admin.accounts.index')
            ->with('authStatus', 'Account status corrected and audit history recorded.');
    }

    public function sendPasswordSetupLink(User $user): RedirectResponse
    {
        abort_unless($user->role === 'student', 404);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => 'The password setup email could not be sent: ' . __($status),
            ]);
        }

        return redirect()->route('admin.accounts.index')
            ->with('authStatus', 'Password setup email sent.');
    }
}
