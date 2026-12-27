<?php

namespace App\Services;

use App\Models\AccountStatusHistory;
use App\Models\ResidentialRecord;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentAccountLifecycleService
{
    /**
     * @return array{account: ?User, created: bool, statusChanged: bool, setupEmailStatus: ?string}
     */
    public function receiveConfirmedRecord(array $data, ?User $actor = null): array
    {
        $result = DB::transaction(function () use ($data, $actor): array {
            $studentId = Str::upper(trim($data['student_id']));
            $account = User::query()
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();
            $student = Student::query()
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->first();

            if (! $student) {
                $student = Student::query()->create([
                    'student_id' => $studentId,
                    'name' => $data['name'],
                    'email' => $data['email'] ?? null,
                    'gender' => $data['gender'],
                    'ic_number' => $data['ic_number'] ?? null,
                    'programme' => $data['programme'] ?? null,
                ]);
            }

            $recordData = [
                'residential_status' => $data['residential_status'],
                'placement_start_date' => $data['placement_start_date'] ?? null,
                'placement_end_date' => $data['placement_end_date'] ?? null,
                'source_reference' => $data['source_reference'] ?? null,
                'confirmed_at' => now(),
            ];

            if (array_key_exists('semester_completed_at', $data)) {
                $recordData['semester_completed_at'] = $data['semester_completed_at'];
            }

            $syncStartedAt = now();
            $record = ResidentialRecord::query()->updateOrCreate(
                [
                    'student_id' => $studentId,
                    'academic_session' => $data['academic_session'],
                    'semester' => $data['semester'],
                ],
                $recordData,
            );
            $syncCompletedAt = now();

            DB::table('sync_logs')->insert([
                'source' => 'admin_residential_record_entry',
                'started_at' => $syncStartedAt,
                'completed_at' => $syncCompletedAt,
                'result_counts' => json_encode([
                    'received' => 1,
                    'created' => $record->wasRecentlyCreated ? 1 : 0,
                    'updated' => $record->wasRecentlyCreated ? 0 : 1,
                ], JSON_THROW_ON_ERROR),
                'status' => 'completed',
                'error_details' => null,
                'created_at' => $syncCompletedAt,
                'updated_at' => $syncCompletedAt,
            ]);

            DB::table('activity_logs')->insert([
                'user_id' => $actor?->id,
                'action_type' => 'residential_record_received',
                'description' => "Received {$record->residential_status} residential record for {$studentId}.",
                'logged_at' => $syncCompletedAt,
                'metadata' => json_encode([
                    'student_id' => $studentId,
                    'academic_session' => $record->academic_session,
                    'semester' => $record->semester,
                    'source_reference' => $record->source_reference,
                ], JSON_THROW_ON_ERROR),
                'created_at' => $syncCompletedAt,
                'updated_at' => $syncCompletedAt,
            ]);

            $records = ResidentialRecord::query()
                ->where('student_id', $studentId)
                ->whereNotNull('confirmed_at')
                ->get()
                ->sortByDesc(fn (ResidentialRecord $item) => $this->semesterSequence($item))
                ->values();
            $isLatestRecord = $records->first()?->is($record) ?? false;
            $created = false;
            $statusChanged = false;

            if ($isLatestRecord) {
                $student->name = $data['name'];
                $student->email = $data['email'] ?? $student->email ?? $account?->email;
                $student->gender = $data['gender'];
                if ($data['ic_number']) {
                    $student->ic_number = $data['ic_number'];
                }
                $student->programme = $data['programme'] ?? $student->programme;
                $student->save();

                if ($account) {
                    $account->name = $data['name'];
                    if (! empty($data['email'])) {
                        $account->email = Str::lower($data['email']);
                    }
                    $account->save();
                }
            }

            if ($isLatestRecord && $record->residential_status === 'resident') {
                if (! $account) {
                    $email = $data['email'] ?? null;

                    if (! $email) {
                        throw ValidationException::withMessages([
                            'email' => 'An email address is required to create the student account.',
                        ]);
                    }

                    $account = User::query()->create([
                        'student_id' => $studentId,
                        'name' => $data['name'],
                        'email' => Str::lower($email),
                        'password' => Hash::make(Str::password(48)),
                        'role' => 'student',
                        'account_status' => 'active',
                    ]);
                    $created = true;
                    $this->recordStatusChange(
                        $account,
                        null,
                        'active',
                        'Student account created after confirmed residential placement.',
                        $actor,
                        $record,
                    );
                    $statusChanged = true;
                } elseif ($account->account_status !== 'active') {
                    $previousStatus = $account->account_status;
                    $account->forceFill([
                        'account_status' => 'active',
                        'name' => $data['name'],
                    ])->save();
                    $this->recordStatusChange(
                        $account,
                        $previousStatus,
                        'active',
                        'Automatically reactivated after a new confirmed residential placement.',
                        $actor,
                        $record,
                    );
                    $statusChanged = true;
                }
            } elseif (
                $isLatestRecord
                && $account
                && $record->residential_status === 'non_resident'
                && $record->semester_completed_at
            ) {
                $consecutiveRecords = $this->consecutiveCompletedNonResidentRecords($records);

                if (count($consecutiveRecords) >= 2 && $account->account_status !== 'deactivated') {
                    $previousStatus = $account->account_status;
                    $account->forceFill(['account_status' => 'deactivated'])->save();
                    $semesters = collect(array_slice($consecutiveRecords, 0, 2))
                        ->map(fn (ResidentialRecord $item) => "{$item->academic_session} semester {$item->semester}")
                        ->implode(' and ');

                    $this->recordStatusChange(
                        $account,
                        $previousStatus,
                        'deactivated',
                        "Automatically deactivated after two consecutive completed non-residential semesters: {$semesters}.",
                        $actor,
                        $record,
                    );
                    $statusChanged = true;
                }
            }

            return [
                'account' => $account,
                'created' => $created,
                'statusChanged' => $statusChanged,
                'setupEmailStatus' => null,
            ];
        });

        if ($result['created'] && $result['account']) {
            $result['setupEmailStatus'] = Password::sendResetLink([
                'email' => $result['account']->email,
            ]);
        }

        return $result;
    }

    public function correctStatus(User $account, string $newStatus, string $reason, User $actor): void
    {
        DB::transaction(function () use ($account, $newStatus, $reason, $actor): void {
            $lockedAccount = User::query()->lockForUpdate()->findOrFail($account->id);

            abort_unless($lockedAccount->role === 'student', 404);

            if ($lockedAccount->account_status === $newStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Choose a different account status to record a correction.',
                ]);
            }

            $previousStatus = $lockedAccount->account_status;
            $lockedAccount->forceFill(['account_status' => $newStatus])->save();

            $this->recordStatusChange($lockedAccount, $previousStatus, $newStatus, $reason, $actor);
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ResidentialRecord>  $records
     * @return list<ResidentialRecord>
     */
    private function consecutiveCompletedNonResidentRecords($records): array
    {
        $latest = $records->first();

        if (
            ! $latest
            || $latest->residential_status !== 'non_resident'
            || ! $latest->semester_completed_at
        ) {
            return [];
        }

        $consecutive = [$latest];
        $expectedSequence = $this->semesterSequence($latest) - 1;

        foreach ($records->skip(1) as $record) {
            if (
                $this->semesterSequence($record) !== $expectedSequence
                || $record->residential_status !== 'non_resident'
                || ! $record->semester_completed_at
            ) {
                break;
            }

            $consecutive[] = $record;
            $expectedSequence--;
        }

        return $consecutive;
    }

    private function semesterSequence(ResidentialRecord $record): int
    {
        preg_match('/^(\d{4})\/\d{4}$/', $record->academic_session, $matches);

        return ((int) ($matches[1] ?? 0) * 2) + $record->semester;
    }

    private function recordStatusChange(
        User $account,
        ?string $previousStatus,
        string $newStatus,
        string $reason,
        ?User $actor,
        ?ResidentialRecord $record = null,
    ): void {
        AccountStatusHistory::query()->create([
            'user_id' => $account->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'reason' => $reason,
            'effective_at' => now(),
            'changed_by' => $actor?->id,
            'residential_record_id' => $record?->id,
        ]);

    }
}
