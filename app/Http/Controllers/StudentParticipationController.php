<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Services\AttendanceRegistrationService;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use App\Models\ActivityApplication;
use App\Models\ParticipationImportBatch;
use App\Models\StudentCommitteePosition;
use App\Models\StudentParticipation;
use App\Models\ProgrammeAttendance;
use App\Support\ParticipationText;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class StudentParticipationController extends Controller
{
    private const COLUMNS = [
        'participation' => ['matric_number', 'student_name', 'activity_name', 'activity_date'],
        'committee' => ['matric_number', 'student_name', 'activity_name', 'position', 'activity_date'],
    ];

    private function modelFor(string $type): string
    {
        abort_unless(isset(self::COLUMNS[$type]), 404);
        return $type === 'participation' ? StudentParticipation::class : StudentCommitteePosition::class;
    }

    public function index(Request $request): Response
    {
        $sessions = AcademicSession::orderByDesc('name')->get();
        $default = $sessions->firstWhere('is_current', true)?->id ?? $sessions->first()?->id;
        $sessionId = (int) $request->query('session', $default);
        if (!$sessions->contains('id', $sessionId)) $sessionId = (int) $default;

        // Summarize registration readiness for the staff-verified attendance page.
        $attendanceCounts = ProgrammeAttendance::query()
            ->select('activity_application_id')
            ->selectRaw('COUNT(*) AS registered_count')
            ->selectRaw("SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) AS confirmed_count")
            ->groupBy('activity_application_id')
            ->get()
            ->keyBy('activity_application_id');

        $batches = ParticipationImportBatch::query()
            ->where('academic_session_id', $sessionId)
            ->withCount(['participations', 'committees'])
            ->orderByDesc('id')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'type' => $b->type,
                'original_filename' => $b->original_filename,
                'activity_name' => $b->activity_name,
                'activity_date' => $b->activity_date?->format('Y-m-d'),
                'imported_count' => $b->imported_count,
                'remaining_count' => $b->type === 'committee' ? $b->committees_count : $b->participations_count,
                'activity_application_id' => $b->activity_application_id,
                'attendance_registered' => $b->activity_application_id ? (int) ($attendanceCounts->get($b->activity_application_id)?->registered_count ?? 0) : 0,
                'attendance_confirmed' => $b->activity_application_id ? (int) ($attendanceCounts->get($b->activity_application_id)?->confirmed_count ?? 0) : 0,
                'created_at' => $b->created_at?->format('d M Y, h:i A'),
            ]);

        $results = [];
        $filters = [];
        foreach (self::COLUMNS as $type => $_) {
            $search = trim((string) $request->query("{$type}_search", ''));
            $sort = (string) $request->query("{$type}_sort", 'activity_date');
            $direction = (string) $request->query("{$type}_direction", 'desc');
            $batch = (string) $request->query("{$type}_batch", 'all');
            if (!in_array($sort, ['activity_name', 'activity_date'], true)) $sort = 'activity_date';
            if (!in_array($direction, ['asc', 'desc'], true)) $direction = 'desc';
            if ($batch !== 'all' && $batch !== 'legacy' && !ctype_digit($batch)) $batch = 'all';

            $filters[$type] = compact('search', 'sort', 'direction', 'batch');
            $query = $this->modelFor($type)::query()
                ->with('importBatch:id,original_filename')
                ->where('academic_session_id', $sessionId);

            if ($batch === 'legacy') {
                $query->whereNull('import_batch_id');
            } elseif ($batch !== 'all') {
                $query->whereHas('importBatch', fn ($q) => $q->where('id', (int) $batch)
                    ->where('type', $type)->where('academic_session_id', $sessionId));
            }
            if ($search !== '') {
                $pattern = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($pattern, $type) {
                    $q->where('matric_number', 'like', $pattern)
                        ->orWhere('student_name', 'like', $pattern)
                        ->orWhere('activity_name', 'like', $pattern)
                        ->orWhere('activity_date', 'like', $pattern);
                    if ($type === 'committee') $q->orWhere('position', 'like', $pattern);
                });
            }
            $page = $type === 'participation' ? 'participation_page' : 'committee_page';
            $results[$type] = $query->orderBy($sort, $direction)->orderBy('id', $direction)
                ->paginate(30, ['*'], $page)->withQueryString();
        }


        $programmes = ActivityApplication::query()
            ->where('status', 'approved')
            ->orderBy('start_at', 'desc')
            ->get()
            ->map(fn ($programme) => [
                'id' => $programme->id,
                'activity_name' => $programme->activity_name,
                'activity_date' => $programme->start_at?->format('Y-m-d'),
                'academic_year' => $programme->academic_year,
                'semester' => $programme->semester,
                'status' => $programme->status,
            ])
            ->values()
            ->all();

        return Inertia::render('StudentParticipation', [
            'sessions' => $sessions->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'is_current' => $s->is_current])->all(),
            'selectedSession' => $sessionId,
            'participations' => $results['participation'],
            'committees' => $results['committee'],
            'batches' => $batches->values()->all(),
            'filters' => $filters,
            'importReport' => session('importReport'),
            'notice' => session('notice'),
            'programmes' => $programmes,
        ]);
    }

    public function import(Request $request, string $type): RedirectResponse
    {
        $model = $this->modelFor($type);
        
        $validated = $request->validate([
            'academic_session_id' => [
                'required',
                'integer',
                Rule::exists('academic_sessions', 'id'),
            ],
            'activity_name' => [
                'required',
                'string',
                'max:255',
            ],
            'activity_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'attendance_starts_at' => ['required', 'date'],
            'attendance_ends_at' => ['required', 'date', 'after:attendance_starts_at'],
            'matric_column' => ['nullable', 'string', 'max:255'],
            'name_column' => ['nullable', 'string', 'max:255'],
            'position_column' => ['nullable', 'string', 'max:255'],
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:csv,txt,xls,xlsx,ods',
            ],
        ]);

        $validated['activity_name'] = ParticipationText::normalize(
            $validated['activity_name'],
            true
        );


        // The typed name/date identifies one real programme. Reuse an existing
        // matching programme; never silently choose between ambiguous matches.
        // A new registration-only programme is created as DRAFT, preserving the
        // Activity Management approval workflow.
        $session = AcademicSession::findOrFail($validated['academic_session_id']);
        $matches = ActivityApplication::query()
            ->whereDate('start_at', $validated['activity_date'])
            ->get()
            ->filter(fn ($activity) =>
                ParticipationText::normalize($activity->activity_name ?? '', true) === $validated['activity_name']
                && (!$activity->academic_year || $activity->academic_year === $session->name)
            );
        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                'activity_name' => 'Multiple programmes match the name/date. Resolve the duplicates in Activity Management first.',
            ]);
        }
        $existingProgramme = $matches->first();

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xls', 'xlsx', 'ods'], true)) {
            return back()->withErrors(['file' => 'Upload a CSV, XLS, XLSX or ODS file.']);
        }
        $spreadsheet = null;
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(true); // Programme date is supplied by the staff form
            $spreadsheet = $reader->load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            // Google Forms exports use question titles as headings, may have
            // timestamp/email columns, and can be in any column order.
            $columns = self::COLUMNS[$type];
            $headers = [];
            $lastCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn(1));
            for ($col = 1; $col <= $lastCol; $col++) {
                $headers[$col] = trim(ltrim((string) $sheet->getCell([$col, 1])->getValue(), "\xEF\xBB\xBF"));
            }
            $canon = fn ($name) => preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $name)));
            $aliases = [
                'matric_number' => ['matricnumber', 'matricno', 'matriculationnumber', 'studentid', 'studentnumber', 'nomatrik', 'nombormatrik', 'nomatric', 'nomatriks'],
                'student_name' => ['studentname', 'fullname', 'name', 'namapenuh', 'namapelajar', 'namasiswa', 'nameasperic', 'fullnameasperic'],
                'position' => ['position', 'role', 'committeeposition', 'jawatan', 'jawatanajk'],
            ];
            $selected = [
                'matric_number' => $validated['matric_column'] ?? null,
                'student_name' => $validated['name_column'] ?? null,
                'position' => $validated['position_column'] ?? null,
            ];
            $mapping = [];
            foreach ($type === 'committee' ? ['matric_number','student_name','position'] : ['matric_number','student_name'] as $field) {
                $matches = [];
                foreach ($headers as $index => $heading) {
                    if (($selected[$field] && $canon($heading) === $canon($selected[$field])) ||
                        (!$selected[$field] && in_array($canon($heading), $aliases[$field], true))) {
                        $matches[] = $index;
                    }
                }
                if (count($matches) !== 1) {
                    return back()->withErrors([
                        'file' => 'Cannot unambiguously identify '. $field .'. Found columns: '.implode(', ', $headers).
                            '. Use the optional column mapping fields to enter exact headings.',
                    ]);
                }
                $mapping[$field] = $matches[0];
            }
            if (count(array_unique($mapping)) !== count($mapping)) {
                return back()->withErrors(['file' => 'Each mapped field must use a different spreadsheet column.']);
            }

            $report = ['type' => $type, 'filename' => $file->getClientOriginalName(), 'imported' => 0,
                'duplicates' => 0, 'invalid' => 0, 'errors' => [], 'processed' => 0];
            $rows = [];
            $highest = $sheet->getHighestDataRow();

            // Validate first; no database changes if file mixes different activities.
            for ($r = 2; $r <= $highest; $r++) {
                $values = [];
                foreach ($mapping as $field => $columnIndex) {
                    $values[$field] = trim((string) ($sheet->getCell([$columnIndex, $r])->getValue() ?? ''));
                }
                if (!array_filter($values, fn ($value) => $value !== '')) continue;
                $report['processed']++;
                if ($report['processed'] > 5000) return back()->withErrors(['file' => 'Maximum 5,000 nonempty rows per file.']);

                $values['matric_number'] = strtoupper(trim($values['matric_number']));
                $values['student_name'] = ParticipationText::normalize($values['student_name']);

                $values['activity_name'] = $validated['activity_name'];

                if ($type === 'committee') {
                    $values['position'] = strtoupper($values['position']);
                }

                $values['activity_date'] = $validated['activity_date'];

                $rules = [
                    'matric_number' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9\/-]+$/'],
                    'student_name' => ['required', 'string', 'max:255'],
                    'activity_name' => ['required', 'string', 'max:255'],
                    'activity_date' => ['required', 'date_format:Y-m-d'],
                ];
                if ($type === 'committee') $rules['position'] = ['required', Rule::in(['AJK', 'HOD', 'MT'])];
                $validator = Validator::make($values, $rules);
                if ($validator->fails()) {
                    $report['invalid']++;
                    if (count($report['errors']) < 100) {
                        $msgs = $validator->errors()->all();
                        $report['errors'][] = ['row' => $r, 'message' => implode(' ', $msgs)];
                    }
                    continue;
                }
                $rows[] = ['row' => $r, 'values' => $values];
            }
            if (!$rows) {
                return back()->withErrors(['file' => 'No valid rows found. Check the template or correct the invalid values.']);
            }

            // A file is a batch. Each successfully inserted row is associated with that batch.
            // Duplicate rows already present in another batch are skipped and remain owned by their original batch.
            DB::transaction(function () use ($validated, $file, $model, $type, $rows, $existingProgramme, $session, $request, &$report) {
                $programme = $existingProgramme ?: ActivityApplication::create([
                    'activity_name' => $validated['activity_name'],
                    'academic_year' => $session->name,
                    'felo_id' => $request->user()->id,
                    'start_at' => Carbon::parse($validated['activity_date'])->setTime(9, 0),
                    'end_at' => Carbon::parse($validated['activity_date'])->endOfDay(),
                    'organization' => 'Registration-only (KTR-Connect)',
                    'status' => 'draft',
                ]);
                // Only fill an unset window. A staff member can configure
                // the window using the dedicated attendance page later.
                if (!$programme->attendance_starts_at || !$programme->attendance_ends_at) {
                    $programme->forceFill([
                        'attendance_starts_at' => Carbon::parse($validated['attendance_starts_at']),
                        'attendance_ends_at' => Carbon::parse($validated['attendance_ends_at']),
                    ])->save();
                }
                $report['programme_id'] = $programme->id;
                $first = $rows[0]['values'];
                $batch = ParticipationImportBatch::create([
                    'academic_session_id' => (int) $validated['academic_session_id'],
                    'activity_application_id' => $programme->id,
                    'type' => $type,
                    'original_filename' => $file->getClientOriginalName(),
                    'activity_name' => $first['activity_name'],
                    'activity_date' => $first['activity_date'],
                ]);
                foreach ($rows as $row) {
                    $v = $row['values'];
                    $unique = [
                        'academic_session_id' => (int) $validated['academic_session_id'],
                        'matric_number' => $v['matric_number'],
                        'activity_name' => $v['activity_name'],
                        'activity_date' => $v['activity_date'],
                    ];
                    $details = [
                        'student_name' => $v['student_name'],
                        'import_batch_id' => $batch->id,
                        'activity_application_id' => $programme->id,
                    ];
                    if ($type === 'committee') $details['position'] = $v['position'];
                    try {
                        $record = $model::query()->createOrFirst($unique, $details);
                        $report[$record->wasRecentlyCreated ? 'imported' : 'duplicates']++;
                    } catch (Throwable $e) {
                        $report['invalid']++;
                        if (count($report['errors']) < 100) {
                            $report['errors'][] = ['row' => $row['row'], 'message' => 'Could not save this row. Review its values.'];
                        }
                        report($e);
                    }
                }
                if ($report['imported'] > 0) {
                    $report['attendance_created'] = app(AttendanceRegistrationService::class)->syncProgramme($programme->id);
                }
                if ($report['imported'] === 0) {
                    // Don't display an empty file entry if every row was a duplicate.
                    $batch->delete();
                } else {
                    $batch->update([
                        'imported_count' => $report['imported'],
                        'duplicate_count' => $report['duplicates'],
                        'invalid_count' => $report['invalid'],
                    ]);
                    $report['batch_id'] = $batch->id;
                }
            });
            return redirect()->route('staff.participation.index', ['session' => $validated['academic_session_id']])
                ->with('importReport', $report);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['file' => 'Could not read or import this file. Check the format and values.']);
        } finally {
            if ($spreadsheet) $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Prepare an older tracked upload for staff-verified attendance.
     * Only registrations from this source batch are linked. No merit is awarded.
     */
    public function prepareBatchAttendance(Request $request, int $batch): RedirectResponse
    {
        $file = ParticipationImportBatch::findOrFail($batch);
        if ($file->activity_application_id) {
            app(AttendanceRegistrationService::class)->syncProgramme((int) $file->activity_application_id);
            return back()->with('notice', 'Attendance registrations refreshed. Open Live Attendance to check students in.');
        }

        $model = $this->modelFor($file->type);
        $records = $model::query()->where('import_batch_id', $file->id)->get();
        if ($records->isEmpty()) {
            throw ValidationException::withMessages(['file' => 'This upload contains no remaining student records.']);
        }
        if ($records->contains(fn ($r) => $r->activity_application_id !== null)) {
            throw ValidationException::withMessages(['file' => 'Some records are already linked to another programme. Review them before preparing attendance.']);
        }
        if ($records->contains(fn ($r) =>
            (int) $r->academic_session_id !== (int) $file->academic_session_id
            || ParticipationText::normalize($r->activity_name, true) !== $normalizedName
            || $r->activity_date?->format('Y-m-d') !== $file->activity_date?->format('Y-m-d')
        )) {
            throw ValidationException::withMessages(['file' => 'This upload contains inconsistent programme details. Correct the records first.']);
        }

        $session = AcademicSession::findOrFail($file->academic_session_id);
        $normalizedName = ParticipationText::normalize($file->activity_name, true);
        $programmeMatches = ActivityApplication::query()
            ->whereDate('start_at', $file->activity_date?->format('Y-m-d'))
            ->get()
            ->filter(fn ($p) =>
                ParticipationText::normalize($p->activity_name ?? '', true) === $normalizedName
                && (!$p->academic_year || $p->academic_year === $session->name)
            );
        if ($programmeMatches->count() > 1) {
            throw ValidationException::withMessages(['file' => 'Multiple programmes match this upload. Resolve them in Activity Management before linking.']);
        }

        $created = DB::transaction(function () use ($file, $model, $normalizedName, $session, $programmeMatches, $request) {
            $programme = $programmeMatches->first() ?: ActivityApplication::create([
                'activity_name' => $normalizedName,
                'academic_year' => $session->name,
                'felo_id' => $request->user()->id,
                'start_at' => Carbon::parse($file->activity_date)->setTime(9, 0),
                'end_at' => Carbon::parse($file->activity_date)->endOfDay(),
                'organization' => 'Registration-only (KTR-Connect)',
                'status' => 'draft',
            ]);
            $model::query()->where('import_batch_id', $file->id)
                ->whereNull('activity_application_id')
                ->update(['activity_application_id' => $programme->id]);
            $file->update(['activity_application_id' => $programme->id]);
            return app(AttendanceRegistrationService::class)->syncProgramme($programme->id);
        });

        return back()->with('notice', "Upload linked to a programme; {$created} new pending attendance registration(s) prepared. Set the check-in window on Live Attendance.");
    }

    public function update(Request $request, string $type, int $record): RedirectResponse
    {
        $model = $this->modelFor($type);
        $item = $model::findOrFail($record);
        $data = $request->validate([
            'matric_number' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\/-]+$/'],
            'student_name' => ['required', 'string', 'max:255'],
            'activity_name' => ['required', 'string', 'max:255'],
            'activity_date' => ['required', 'date_format:Y-m-d'],
            ...($type === 'committee' ? ['position' => ['required', Rule::in(['AJK', 'HOD', 'MT'])]] : []),
        ]);
        $data['matric_number'] = strtoupper(trim($data['matric_number']));
        $data['student_name'] = ParticipationText::normalize($data['student_name']);
        $data['activity_name'] = ParticipationText::normalize($data['activity_name'], true);
        $existing = $model::query()->where('academic_session_id', $item->academic_session_id)
            ->where('matric_number', $data['matric_number'])
            ->where('activity_name', $data['activity_name'])
            ->whereDate('activity_date', $data['activity_date'])
            ->whereKeyNot($item->id)->exists();
        if ($existing) return back()->withErrors(['matric_number' => 'This participation record already exists.']);
        $this->guardAttendanceDeletion(collect([$item]));
        try {
            DB::transaction(function () use ($item, $data) {
                $item->update($data);
                // Keep the pending attendance list consistent after staff edit a registration.
                // Confirmed attendance/merit edits are blocked above.
                if ($item->activity_application_id) {
                    app(AttendanceRegistrationService::class)->syncProgramme((int) $item->activity_application_id);
                }
            });
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['matric_number' => 'This would duplicate an existing record.']);
        }
        return back()->with('notice', 'Record updated successfully.');
    }

    public function destroy(string $type, int $record): RedirectResponse
    {
        $model = $this->modelFor($type);
        $item = $model::findOrFail($record);
        $this->guardAttendanceDeletion(collect([$item]));
        $programmeId = $item->activity_application_id;
        $item->delete();
        if ($programmeId) app(AttendanceRegistrationService::class)->syncProgramme($programmeId);
        return back()->with('notice', 'Record deleted successfully.');
    }

    public function destroyBatch(Request $request, int $batch): RedirectResponse
    {
        $validated = $request->validate(['confirmation' => ['required', 'in:DELETE']]);
        $file = ParticipationImportBatch::findOrFail($batch);
        $deleted = DB::transaction(function () use ($file) {
            // Delete only records successfully imported by this specific file.
            $model = $this->modelFor($file->type);
            $records = $model::query()->where('import_batch_id', $file->id)->get();
            $this->guardAttendanceDeletion($records);
            $count = $model::query()->where('import_batch_id', $file->id)->delete();
            $file->delete();
            if ($file->activity_application_id) app(AttendanceRegistrationService::class)->syncProgramme($file->activity_application_id);
            return $count;
        });
        return back()->with('notice', "Deleted {$deleted} records imported by the selected file.");
    }

    public function destroyAll(Request $request, string $type): RedirectResponse
    {
        $this->modelFor($type);
        $validated = $request->validate([
            'scope' => ['required', Rule::in(['session', 'all'])],
            'academic_session_id' => ['required_if:scope,session', 'nullable', 'integer', Rule::exists('academic_sessions', 'id')],
            'confirmation' => ['required', 'in:DELETE'],
        ]);
        $query = $this->modelFor($type)::query();
        if ($validated['scope'] === 'session') $query->where('academic_session_id', $validated['academic_session_id']);
        $count = DB::transaction(function () use ($query, $type, $validated) {
            $records = (clone $query)->get();
            $this->guardAttendanceDeletion($records);
            $programmeIds = $records->pluck('activity_application_id')->filter()->unique();
            $deleted = $query->delete();
            foreach ($programmeIds as $pid) app(AttendanceRegistrationService::class)->syncProgramme((int) $pid);
            $batchQuery = ParticipationImportBatch::where('type', $type);
            if ($validated['scope'] === 'session') {
                $batchQuery->where('academic_session_id', $validated['academic_session_id']);
            }
            $batchQuery->delete();
            return $deleted;
        });
        return back()->with('notice', "Deleted {$count} {$type} records.");
    }

    private function guardAttendanceDeletion($records): void
    {
        foreach ($records as $record) {
            if (!$record->activity_application_id) continue;
            $attendance = \App\Models\ProgrammeAttendance::query()
                ->where('activity_application_id', $record->activity_application_id)
                ->where('matric_number', $record->matric_number)->first();
            if ($attendance && ($attendance->status === 'confirmed' || $attendance->meritAllocation()->exists())) {
                throw ValidationException::withMessages([
                    'file' => 'Cannot delete a registration with confirmed attendance or awarded merit. Use an audited reversal workflow.',
                ]);
            }
        }
    }

}
