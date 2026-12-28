<?php

namespace App\Services\Hostel;

use App\Models\HostelAcademicSession;
use App\Models\HostelBed;
use App\Models\HostelReservation;
use App\Models\HostelStudentProfile;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class MockStudentImportService
{
    public function __construct(
        private MockStudentAllocationService $allocator
    ) {
    }

    public function preview(): array
    {
        $source = $this->readSource();

        return [
            'source' => 'mock_utmdigital',
            'hash' => $source['hash'],
            'total' => count($source['students']),
            'students' => $source['students'],
        ];
    }

    public function previewWorkbook(array $rows): array
    {
        $students = $this->validateSource([
            'source' => 'mock_utmdigital',
            'students' => $rows,
        ]);

        $this->assertUniqueAssignedBeds($students);

        $academicSession = $this->latestAcademicSession();

        $this->assertAssignedBedsAvailable(
            $students,
            (int) $academicSession->id
        );

        return [
            'source' => 'workbook',
            'hash' => bin2hex(random_bytes(32)),
            'total' => count($students),
            'students' => $students,
            'academic_session_id' => $academicSession->id,
            'academic_session_name' => $academicSession->name,
        ];
    }

    public function import(
        string $expectedHash,
        ?array $workbookPreview = null
    ): array {
        $source = $workbookPreview ?? $this->readSource();

        if (!hash_equals($source['hash'], $expectedHash)) {
            throw ValidationException::withMessages([
                'simulation' =>
                    'The source preview changed. Preview the student data again before importing.',
            ]);
        }

        $fromWorkbook = $workbookPreview !== null;

        $academicSession = $fromWorkbook
            ? HostelAcademicSession::query()->find(
                $source['academic_session_id'] ?? null
            )
            : null;

        if ($fromWorkbook && $academicSession === null) {
            throw ValidationException::withMessages([
                'simulation' =>
                    'The academic session for this preview no longer exists. Preview the workbook again.',
            ]);
        }

        $result = DB::transaction(function () use (
            $source,
            $fromWorkbook,
            $academicSession
        ) {
            $counts = [
                'created' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'allocations_created' => 0,
                'allocations_unchanged' => 0,
            ];
            $accountsToSetUp = [];

            foreach ($source['students'] as $student) {
                $matricNumber = $student['matric_number'];
                $studentRecord = Student::query()
                    ->where('student_id', $matricNumber)
                    ->lockForUpdate()
                    ->first();

                if (! $studentRecord) {
                    throw ValidationException::withMessages([
                        'simulation' =>
                            "No student record exists for matric number {$matricNumber}. "
                            . 'Sync the student record before importing this roster.',
                    ]);
                }

                $profile = HostelStudentProfile::query()
                    ->where('matric_number', $matricNumber)
                    ->lockForUpdate()
                    ->first();

                $isNew = $profile === null;
                $account = User::query()
                    ->where('student_id', $matricNumber)
                    ->lockForUpdate()
                    ->first();

                if ($profile !== null) {
                    if ($profile->source !== 'mock_utmdigital') {
                        throw ValidationException::withMessages([
                            'simulation' =>
                                'This import cannot overwrite a student from another source: '
                                . $matricNumber,
                        ]);
                    }

                    $profileUser = User::query()
                        ->whereKey($profile->user_id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $this->checkGenderChange($profile, $student);

                    if ($account && ! $profileUser->is($account)) {
                        throw ValidationException::withMessages([
                            'simulation' =>
                                "The simulation profile for {$matricNumber} is linked to a different account. "
                                . 'Reconcile the existing profile before importing again.',
                        ]);
                    }

                    $user = $account ?? $profileUser;
                } else {
                    $user = $account;
                    $profile = new HostelStudentProfile;
                }

                $isLegacyMockAccount = $profile !== null
                    && $user !== null
                    && $user->student_id === null
                    && str_ends_with($user->email, '@mock-utmdigital.example.invalid');

                if ($user && $user->role !== 'student' && ! $isLegacyMockAccount) {
                    throw ValidationException::withMessages([
                        'simulation' =>
                            "The account for {$matricNumber} is not a student account. "
                            . 'No student data was imported.',
                    ]);
                }

                if (! $user) {
                    $email = $this->registeredEmailForAccount($studentRecord, $matricNumber);

                    $user = new User([
                        'name' => $student['full_name'],
                        'email' => $email,
                        'password' => Str::password(48),
                        'role' => 'student',
                        'student_id' => $matricNumber,
                        'account_status' => 'active',
                    ]);
                    $user->save();
                    $accountsToSetUp[] = [
                        'email' => $email,
                        'matric_number' => $matricNumber,
                    ];
                } elseif (
                    $user->student_id === null
                    && str_ends_with($user->email, '@mock-utmdigital.example.invalid')
                    && $profile !== null
                ) {
                    $email = $this->registeredEmailForAccount($studentRecord, $matricNumber);

                    $user->forceFill([
                        'name' => $student['full_name'],
                        'email' => $email,
                        'password' => Str::password(48),
                        'role' => 'student',
                        'student_id' => $matricNumber,
                        'account_status' => 'active',
                    ])->save();
                    $accountsToSetUp[] = [
                        'email' => $email,
                        'matric_number' => $matricNumber,
                    ];
                } elseif ($user->student_id !== $matricNumber) {
                    throw ValidationException::withMessages([
                        'simulation' =>
                            "The simulation profile for {$matricNumber} is not linked to its student account. "
                            . 'Reconcile the existing profile before importing again.',
                    ]);
                }

                $user->name = $student['full_name'];
                if ($profile->exists === false) {
                    $profile->user_id = $user->id;
                }

                $profile->fill([
                    'matric_number' => $matricNumber,
                    'faculty' => $student['faculty'],
                    'gender' => $student['gender'],
                    'source' => 'mock_utmdigital',
                ]);

                $hasChanges = $user->isDirty('name')
                    || $profile->isDirty();

                $user->save();

                $profile->synced_at = now()->utc();
                $profile->save();

                if ($isNew) {
                    $counts['created']++;
                } elseif ($hasChanges) {
                    $counts['updated']++;
                } else {
                    $counts['unchanged']++;
                }

                if ($fromWorkbook && $this->hasAssignedAllocation($student)) {
                    $this->importAssignedAllocation(
                        $profile,
                        $student,
                        (int) $academicSession->id,
                        $counts
                    );
                }
            }

            return [
                ...$counts,
                'total' => count($source['students']),
                'academic_session' => $academicSession?->name,
                'accounts_to_set_up' => $accountsToSetUp,
            ];
        }, 3);

        foreach ($result['accounts_to_set_up'] as $account) {
            $status = Password::sendResetLink(['email' => $account['email']]);

            if ($status !== Password::RESET_LINK_SENT) {
                throw ValidationException::withMessages([
                    'simulation' =>
                        "The student account for {$account['matric_number']} was created, "
                        . 'but its password setup email could not be sent: ' . __($status),
                ]);
            }
        }

        unset($result['accounts_to_set_up']);

        return $result;
    }

    private function registeredEmailForAccount(Student $student, string $matricNumber): string
    {
        $email = strtolower(trim((string) $student->email));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages([
                'simulation' =>
                    "No valid email address is recorded for {$matricNumber}. "
                    . 'Update the student record before importing this roster.',
            ]);
        }

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages([
                'simulation' =>
                    "The email recorded for {$matricNumber} belongs to another account. "
                    . 'Reconcile the account details before importing.',
            ]);
        }

        return $email;
    }

    private function importAssignedAllocation(
        HostelStudentProfile $profile,
        array $student,
        int $academicSessionId,
        array &$counts
    ): void {
        $bed = HostelBed::query()
            ->where('label', $student['bed_label'])
            ->whereHas('room', function ($roomQuery) use ($student) {
                $roomQuery
                    ->where('room_number', $student['room_number'])
                    ->whereHas('block', fn ($blockQuery) =>
                        $blockQuery->where('code', $student['block_code'])
                    );
            })
            ->lockForUpdate()
            ->first();

        if ($bed === null) {
            throw ValidationException::withMessages([
                'simulation' => sprintf(
                    'Assigned bed not found for %s: block %s, room %s, bed %s.',
                    $student['matric_number'],
                    $student['block_code'],
                    $student['room_number'],
                    $student['bed_label']
                ),
            ]);
        }

        $existingReservation = HostelReservation::query()
            ->where('user_id', $profile->user_id)
            ->where('hostel_academic_session_id', $academicSessionId)
            ->whereIn('status', ['held', 'confirmed'])
            ->lockForUpdate()
            ->first();

        if ($existingReservation !== null) {
            if (
                (int) $existingReservation->hostel_bed_id === (int) $bed->id
                && $existingReservation->status === 'confirmed'
            ) {
                $counts['allocations_unchanged']++;
                return;
            }

            throw ValidationException::withMessages([
                'simulation' =>
                    'Student ' . $student['matric_number']
                    . ' already has a booking or hold in this academic session. '
                    . 'Resolve the existing allocation before importing.',
            ]);
        }

        try {
            $this->allocator->allocate(
                (int) $profile->id,
                $academicSessionId,
                (int) $bed->id
            );
        } catch (ValidationException $exception) {
            $reason = collect($exception->errors())
                ->flatten()
                ->implode(' ');

            throw ValidationException::withMessages([
                'simulation' =>
                    'Allocation failed for ' . $student['matric_number']
                    . ' (' . $student['block_code'] . ' / '
                    . $student['room_number'] . ' / '
                    . $student['bed_label'] . '): ' . $reason,
            ]);
        }

        $counts['allocations_created']++;
    }

    private function latestAcademicSession(): HostelAcademicSession
    {
        $session = HostelAcademicSession::query()
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->first();

        if ($session === null) {
            throw ValidationException::withMessages([
                'student_file' =>
                    'Create an academic session before importing preassigned bed allocations.',
            ]);
        }

        return $session;
    }

    private function hasAssignedAllocation(array $student): bool
    {
        foreach (['block_code', 'room_number', 'bed_label'] as $field) {
            if (
                !isset($student[$field])
                || trim((string) $student[$field]) === ''
            ) {
                return false;
            }
        }

        return true;
    }

    private function assertAssignedBedsAvailable(
        array $students,
        int $academicSessionId
    ): void {
        foreach ($students as $student) {
            if (!$this->hasAssignedAllocation($student)) {
                continue;
            }

            $bed = HostelBed::query()
                ->where('label', $student['bed_label'])
                ->whereHas('room', function ($query) use ($student) {
                    $query
                        ->where('room_number', $student['room_number'])
                        ->whereHas('block', fn ($blockQuery) =>
                            $blockQuery->where(
                                'code',
                                $student['block_code']
                            )
                        );
                })
                ->first();

            if ($bed === null) {
                throw ValidationException::withMessages([
                    'student_file' =>
                        'Assigned bed not found for '
                        . $student['matric_number'] . ': '
                        . $student['block_code'] . ' / '
                        . $student['room_number'] . ' / '
                        . $student['bed_label'] . '.',
                ]);
            }

            $profile = HostelStudentProfile::query()
                ->where('matric_number', $student['matric_number'])
                ->first(['user_id']);

            $studentReservation = $profile
                ? HostelReservation::query()
                    ->where('user_id', $profile->user_id)
                    ->where(
                        'hostel_academic_session_id',
                        $academicSessionId
                    )
                    ->whereIn('status', ['held', 'confirmed'])
                    ->first(['id', 'hostel_bed_id', 'status'])
                : null;

            if (
                $studentReservation !== null
                && !(
                    (int) $studentReservation->hostel_bed_id === (int) $bed->id
                    && $studentReservation->status === 'confirmed'
                )
            ) {
                throw ValidationException::withMessages([
                    'student_file' =>
                        'Student ' . $student['matric_number']
                        . ' already has a booking or hold in this session.',
                ]);
            }

            $bedReservation = HostelReservation::query()
                ->where('hostel_bed_id', $bed->id)
                ->where(
                    'hostel_academic_session_id',
                    $academicSessionId
                )
                ->whereIn('status', ['held', 'confirmed'])
                ->first(['id']);

            if (
                $bedReservation !== null
                && (int) $bedReservation->id
                    !== (int) ($studentReservation?->id ?? 0)
            ) {
                throw ValidationException::withMessages([
                    'student_file' =>
                        'Assigned bed is already occupied: '
                        . $student['block_code'] . ' / '
                        . $student['room_number'] . ' / '
                        . $student['bed_label'] . '.',
                ]);
            }
        }
    }

    private function assertUniqueAssignedBeds(array $students): void
    {
        $assignedBeds = [];

        foreach ($students as $student) {
           
            if (!$this->hasAssignedAllocation($student)) {
                continue;
            }
            $key = implode('|', [
                $student['block_code'],
                $student['room_number'],
                $student['bed_label'],
            ]);   

            if (isset($assignedBeds[$key])) {
                throw ValidationException::withMessages([
                    'student_file' =>
                        'The same bed is assigned more than once: '
                        . $student['block_code'] . ' / '
                        . $student['room_number'] . ' / '
                        . $student['bed_label'] . '.',
                ]);
            }

            $assignedBeds[$key] = true;
        }
    }

    private function readSource(): array
    {
        $path = resource_path(
            'data/hostel/mock_utmdigital_students.json'
        );

        if (!File::exists($path)) {
            throw ValidationException::withMessages([
                'simulation' => 'The mock student source file was not found.',
            ]);
        }

        $contents = File::get($path);

        try {
            $payload = json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'simulation' =>
                    'The mock student file contains invalid JSON.',
            ]);
        }

        if (!is_array($payload)) {
            throw ValidationException::withMessages([
                'simulation' =>
                    'The mock student file must contain a JSON object.',
            ]);
        }

        return [
            'hash' => hash('sha256', $contents),
            'students' => $this->validateSource($payload),
        ];
    }

    private function validateSource(array $payload): array
    {
        if (
            isset($payload['students'])
            && is_array($payload['students'])
        ) {
            foreach ($payload['students'] as &$student) {
                if (!is_array($student)) {
                    continue;
                }

                foreach ([
                    'matric_number',
                    'full_name',
                    'faculty',
                    'gender',
                    'block_code',
                    'room_number',
                    'bed_label',
                ] as $field) {
                    if (
                        isset($student[$field])
                        && is_string($student[$field])
                    ) {
                        $student[$field] = trim($student[$field]);
                    }
                }

                if (is_string($student['matric_number'] ?? null)) {
                    $student['matric_number'] = strtoupper(
                        $student['matric_number']
                    );
                }

                if (is_string($student['gender'] ?? null)) {
                    $student['gender'] = strtolower($student['gender']);
                }

                foreach (['block_code', 'room_number', 'bed_label'] as $field) {
                    $value = $student[$field] ?? null;

                    if (is_string($value)) {
                        $value = strtoupper(trim($value));
                    }

                    $student[$field] = $value === '' ? null : $value;
                }
            }

            unset($student);
        }

        $validated = Validator::make($payload, [
            'source' => ['required', 'in:mock_utmdigital'],
            'students' => ['required', 'array', 'list', 'min:1', 'max:100'],

            'students.*' => [
                'required',
                'array:matric_number,full_name,faculty,gender,block_code,room_number,bed_label',
            ],

            'students.*.matric_number' => [
                'required',
                'string',
                'max:20',
                'regex:/^[A-Z0-9]{4,20}$/',
                'distinct',
            ],

            'students.*.full_name' => ['required', 'string', 'max:255'],
            'students.*.faculty' => ['required', 'string', 'max:120'],
            'students.*.gender' => ['required', 'in:male,female'],

            'students.*.block_code' => [
                'nullable',
                'string',
                'max:20',
            ],

            'students.*.room_number' => [
                'nullable',
                'string',
                'max:30',
            ],

            'students.*.bed_label' => [
                'nullable',
                'string',
                'max:10',
            ],
        ])->validate();

        foreach ($validated['students'] as $index => $student) {
            $fields = ['block_code', 'room_number', 'bed_label'];

            $hasAny = collect($fields)->contains(
                fn ($field) => ($student[$field] ?? null) !== null
                    && ($student[$field] ?? '') !== ''
            );

            if ($hasAny && !$this->hasAssignedAllocation($student)) {
                throw ValidationException::withMessages([
                    "students.{$index}.block_code" =>
                        'Complete all three allocation fields, or leave all three blank.',
                ]);
            }
        }
        return $validated['students'];
    }

    private function checkGenderChange(
        HostelStudentProfile $profile,
        array $student
    ): void {
        if ($profile->gender === $student['gender']) {
            return;
        }

        $now = now()->utc();

        $hasConflictingBooking = HostelReservation::query()
            ->where('user_id', $profile->user_id)
            ->where(function ($query) use ($now) {
                $query
                    ->where('status', 'confirmed')
                    ->orWhere(function ($query) use ($now) {
                        $query
                            ->where('status', 'held')
                            ->where('hold_expires_at', '>', $now);
                    });
            })
            ->with('bed.room.block.sessionEligibilities')
            ->get()
            ->contains(fn (HostelReservation $reservation) =>
                $reservation->bed->room->block->designatedGenderForSession(
                    $reservation->hostel_academic_session_id
                ) !== $student['gender']
            );

        if ($hasConflictingBooking) {
            throw ValidationException::withMessages([
                'simulation' =>
                    'The gender change conflicts with an active booking for '
                    . $student['matric_number']
                    . '. Resolve the allocation before importing this change.',
            ]);
        }
    }
}
