<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\ActivityApplication;
use Illuminate\Validation\ValidationException;
use App\Models\ParticipationImportBatch;
use App\Models\StudentCommitteePosition;
use App\Models\StudentParticipation;
use App\Support\ParticipationText;
use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use Throwable;

class StudentParticipationController extends Controller
{
    private const COLUMNS = [
        'participation' => ['matric_number', 'student_name', 'activity_name', 'activity_date', 'gender', 'ic_number', 'phone_number', 'faculty', 'current_college', 'student_email'],
        'committee' => ['matric_number', 'student_name', 'activity_name', 'position', 'activity_date', 'gender', 'ic_number', 'phone_number', 'faculty', 'current_college', 'student_email'],
    ];

    private function modelFor(string $type): string
    {
        abort_unless(isset(self::COLUMNS[$type]), 404);
        return $type === 'participation' ? StudentParticipation::class : StudentCommitteePosition::class;
    }

    // Academic sessions use a name; applications use academic_year and semester.
    private function approvedActivities(?AcademicSession $session)
    {
        $query = ActivityApplication::query()->where('status', 'approved')
            ->whereNotNull('start_at')->whereNotNull('academic_year')->whereIn('semester', [1, 2]);
        if (!$session || !preg_match('/\b(\d{4})\s*[\/\-]\s*(\d{4})\b/', $session->name, $year)) {
            return $query->whereRaw('1 = 0');
        }
        $query->where('academic_year', $year[1].'/'.$year[2]);
        if (preg_match('/\b(?:semester|sem)\s*[:\-]?\s*([12])\b/i', $session->name, $semester)) {
            $query->where('semester', (int) $semester[1]);
        }
        return $query;
    }

    public function index(Request $request): Response
    {
        StaffAttendanceController::finalize();
        $sessions = AcademicSession::orderByDesc('name')->get();
        $sessionId = (int) $request->query('session', 0);
        if (!$sessions->contains('id', $sessionId)) $sessionId = 0;
        $activityId = (int) $request->query('activity', 0);
        if ($activityId && !$this->approvedActivities($sessions->firstWhere('id', $sessionId))->whereKey($activityId)->exists()) $activityId = 0;

        $batches = ParticipationImportBatch::query()
            ->where('academic_session_id', $sessionId)
            ->withCount(['participations', 'committees', 'awardedParticipations', 'awardedCommittees'])
            ->orderByDesc('id')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'type' => $b->type,
                'purpose' => $b->purpose,
                'original_filename' => $b->original_filename,
                'has_original' => (bool) ($b->stored_path && Storage::disk('local')->exists($b->stored_path)),
                'activity_name' => $b->activity_name,
                'activity_date' => $b->activity_date?->format('Y-m-d'),
                'imported_count' => $b->imported_count,
                'remaining_count' => $b->purpose === 'awarded'
                    ? ($b->type === 'committee' ? $b->awarded_committees_count : $b->awarded_participations_count)
                    : ($b->type === 'committee' ? $b->committees_count : $b->participations_count),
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
            if ($batch !== 'all' && !ctype_digit($batch)) $batch = 'all';

            $filters[$type] = compact('search', 'sort', 'direction', 'batch');
            $query = $this->modelFor($type)::query()
                ->with('importBatch:id,original_filename')
                ->where('academic_session_id', $sessionId);
            if ($activityId) $query->where('activity_application_id', $activityId);

            if ($batch !== 'all') {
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
                    foreach (array_keys($this->studentDetailRules()) as $field) {
                        if (Schema::hasColumn((new ($this->modelFor($type)))->getTable(), $field)) $q->orWhere($field, 'like', $pattern);
                    }
                    if ($type === 'committee') $q->orWhere('position', 'like', $pattern);
                });
            }
            $page = $type === 'participation' ? 'participation_page' : 'committee_page';
            $results[$type] = $query->orderBy($sort, $direction)->orderBy('id', $direction)
                ->paginate(30, ['*'], $page)->withQueryString();
            $records = $results[$type]->getCollection();
            $merits = DB::table('activity_participations')
                ->whereIn('activity_application_id', $records->pluck('activity_application_id')->filter()->unique()->values())
                ->whereIn(DB::raw('UPPER(TRIM(student_id))'), $records->pluck('matric_number')->map(fn ($id) => strtoupper(trim($id)))->unique()->values())
                ->get(['activity_application_id', 'student_id', 'merit_allocation'])
                ->groupBy(fn ($row) => $row->activity_application_id.'|'.strtoupper(trim($row->student_id)));
            $records->each(function ($record) use ($merits) {
                $matches = $merits->get($record->activity_application_id.'|'.strtoupper(trim($record->matric_number)));
                $record->setAttribute('merit_allocation', $matches?->count() === 1 ? $matches->first()->merit_allocation : null);
            });
        }
        return Inertia::render('StudentParticipation', [
            'sessions' => $sessions->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'is_current' => $s->is_current])->all(),
            'selectedSession' => $sessionId ?: null,
            'selectedActivity' => $activityId ?: null,
            'approvedApplications' => $this->approvedActivities($sessions->firstWhere('id', $sessionId))
                ->orderByDesc('start_at')->get(['id', 'activity_name', 'academic_year', 'semester', 'start_at'])
                ->map(fn ($a) => [
                    'id' => $a->id, 'activity_name' => $a->activity_name,
                    'academic_year' => $a->academic_year, 'semester' => $a->semester,
                    'activity_date' => $a->start_at->format('Y-m-d'),
                ])->values()->all(),
            'participations' => $results['participation'],
            'committees' => $results['committee'],
            'batches' => $batches->values()->all(),
            'filters' => $filters,
            'importReport' => session('importReport'),
            'notice' => session('notice'),
        ]);
    }

    public function import(Request $request, string $type): RedirectResponse
    {
        $model = $this->modelFor($type);
        $validated = $request->validate([
            'academic_session_id' => ['required', 'integer', Rule::exists('academic_sessions', 'id')],
            'activity_application_id' => ['required', 'integer', Rule::exists('activity_applications', 'id')],
            'file' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xls,xlsx,ods'],
        ]);
        $application = $this->approvedActivities(AcademicSession::find($validated['academic_session_id']))
            ->whereKey($validated['activity_application_id'])->first();
        if (!$application) {
            throw ValidationException::withMessages(['activity_application_id' => 'Select an approved activity for this academic session.']);
        }
        $table = (new $model)->getTable();
        if (!Schema::hasColumns($table, ['activity_application_id', ...array_keys($this->studentDetailRules())])) {
            return back()->withErrors(['file' => 'The participation database needs the activity-link and student-details migrations before importing.']);
        }
        $missingFillable = array_diff(['activity_application_id', ...array_keys($this->studentDetailRules())], (new $model)->getFillable());
        if ($missingFillable) {
            return back()->withErrors(['file' => 'The participation model must allow the new student-detail fields before importing.']);
        }
        $activityName = ParticipationText::normalize($application->activity_name, true);
        $activityDate = $application->start_at->format('Y-m-d');
        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xls', 'xlsx', 'ods'], true)) {
            return back()->withErrors(['file' => 'Upload a CSV, XLS, XLSX or ODS file.']);
        }
        $spreadsheet = null;
        $storedPath = null;
        $committed = false;
        try {
            $reader = IOFactory::createReaderForFile($file->getRealPath());
            $reader->setReadDataOnly(false); // Excel number/date format needed
            $spreadsheet = $reader->load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $columns = self::COLUMNS[$type];
            $columnMap = [];
            $lastCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn(1));
            for ($col = 1; $col <= $lastCol; $col++) {
                $header = $this->normalizeHeader((string) $sheet->getCell([$col, 1])->getValue());
                if (!in_array($header, $columns, true)) continue;
                if (isset($columnMap[$header])) {
                    return back()->withErrors(['file' => "Multiple columns match {$header}. Remove the duplicate column."]);
                }
                $columnMap[$header] = $col;
            }

            // Only student information is compulsory in the spreadsheet.
            $requiredColumns = ['matric_number', 'student_name'];

            if ($type === 'committee') {
                $requiredColumns[] = 'position';
            }

            $missingColumns = array_diff(
            $requiredColumns,
            array_keys($columnMap)
            );

            if (!empty($missingColumns)) {
                return back()->withErrors([
                    'file' => 'Missing required columns: '
                        . implode(', ', $missingColumns)
                        . '. The file must contain student names '
                        . 'and matric numbers.'
                ]);
            }

            $report = ['type' => $type, 'filename' => $file->getClientOriginalName(), 'imported' => 0,
                'duplicates' => 0, 'invalid' => 0, 'errors' => [], 'processed' => 0];
            $isCsv = $extension === 'csv';
            $rows = [];
            $seenMatric = [];
            $activityKey = null;
            $highest = $sheet->getHighestDataRow();

            // Validate first; no database changes if file mixes different activities.
            for ($r = 2; $r <= $highest; $r++) {
                $values = [];
                $cells = [];

                // Read recognised columns using the header mapping.
                foreach ($columnMap as $heading => $columnIndex) {
                    $cell = $sheet->getCell([$columnIndex, $r]);

                    $cells[$heading] = $cell;

                    $values[$heading] = trim(
                        (string) (in_array($heading, ['ic_number', 'phone_number', 'matric_number'], true) ? $cell->getFormattedValue() : ($cell->getValue() ?? ''))
                    );
                }

                // Skip rows that contain no relevant student information.
                if (!array_filter(
                    $values,
                    fn ($value) => $value !== ''
                )) {
                    continue;
                }

                // Validate activity information if the file provides it.
                if (!empty($values['activity_name'])) {
                    $uploadedActivityName = ParticipationText::normalize(
                        $values['activity_name'],
                        true
                    );

                    if ($uploadedActivityName !== $activityName) {
                        return back()->withErrors([
                            'file' => "Row {$r}: The activity name does "
                                . "not match the selected activity."
                        ]);
                    }
                }

                if (!empty($values['activity_date'])) {
                    $uploadedActivityDate = $this->normalizeDate(
                        $cells['activity_date'],
                        $isCsv
                    );

                    if ($uploadedActivityDate !== $activityDate) {
                        return back()->withErrors([
                            'file' => "Row {$r}: The activity date does "
                                . "not match the selected activity."
                        ]);
                    }
                }

                // Automatically retrieve activity information from the
                // approved activity selected by the staff member.
                $values['activity_name'] = $activityName;
                $values['activity_date'] = $activityDate;
                $report['processed']++;
                if ($report['processed'] > 5000) return back()->withErrors(['file' => 'Maximum 5,000 nonempty rows per file.']);

                $values['matric_number'] = strtoupper(trim($values['matric_number']));
                $values['student_name'] = ParticipationText::normalize($values['student_name']);
                $values['activity_name'] = ParticipationText::normalize($values['activity_name'], true);
                if ($type === 'committee') $values['position'] = trim($values['position']);
                $date = $activityDate;
                $values['activity_date'] = $activityDate;
                $values = array_replace($values, $this->studentDetails($values));
                $rules = [
                    'matric_number' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9\/-]+$/'],
                    'student_name' => ['required', 'string', 'max:255'],
                    'activity_name' => ['required', 'string', 'max:255'],
                    'activity_date' => ['required', 'date_format:Y-m-d'],
                    ...$this->studentDetailRules(),
                ];
                if ($type === 'committee') $rules['position'] = ['required'];
                $validator = Validator::make($values, $rules);
                if ($validator->fails() || !$date) {
                    $report['invalid']++;
                    if (count($report['errors']) < 100) {
                        $msgs = $validator->errors()->all();
                        if (!$date && !$msgs) $msgs[] = 'Invalid activity date.';
                        $report['errors'][] = ['row' => $r, 'message' => implode(' ', $msgs)];
                    }
                    continue;
                }
                if ($values['activity_name'] !== $activityName || $values['activity_date'] !== $activityDate) {
                    return back()->withErrors(['file' => 'Row '.$r.' does not match the selected activity name and start date ('.$activityName.', '.$activityDate.'). No records were imported.']);
                }
                $key = $values['activity_name'] . '|' . $values['activity_date'];
                if ($activityKey !== null && $key !== $activityKey) {
                    return back()->withErrors(['file' => 'Each file must contain only one activity and one activity date. Check row '.$r.'. No records were imported.']);
                }
                $activityKey = $key;
                $matric = $values['matric_number'];
                if (isset($seenMatric[$matric])) {
                    $previous = $seenMatric[$matric];
                    if ($previous['values'] !== $values) {
                        return back()->withErrors(['file' => "Rows {$previous['row']} and {$r} share matric number {$matric} but contain different details. Correct the spreadsheet before importing. No records were changed."]);
                    }
                    $report['duplicates']++;
                    continue;
                }
                $seenMatric[$matric] = ['row' => $r, 'values' => $values];
                $rows[] = ['row' => $r, 'values' => $values];
            }
            if (!$rows) {
                return back()->withErrors(['file' => 'No valid rows found. Check the template or correct the invalid values.']);
            }

            if (!Schema::hasColumn('participation_import_batches', 'stored_path')) {
                return back()->withErrors(['file' => 'Run the original-file storage migration before importing.']);
            }
            $storedPath = $file->storeAs('participation-originals', (string) Str::uuid().'.'.$extension, 'local');
            if (!$storedPath) throw new \RuntimeException('Original file could not be stored.');

            // A file is a batch. Each successfully inserted row is associated with that batch.
            // Duplicate rows already present in another batch are skipped and remain owned by their original batch.
            DB::transaction(function () use ($validated, $file, $model, $type, $rows, &$report, $application, $storedPath) {
                $first = $rows[0]['values'];
                $batch = ParticipationImportBatch::create([
                    'academic_session_id' => (int) $validated['academic_session_id'],
                    'type' => $type,
                    'original_filename' => $file->getClientOriginalName(),
                    'stored_path' => $storedPath,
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
                        ...$this->studentDetails($v),
                    ];
                    if ($type === 'committee') $details['position'] = $v['position'];
                    try {
                        $record = $model::query()->createOrFirst($unique, [
                            ...$details, 'activity_application_id' => $application->id,
                        ]);
                        if (!$record->wasRecentlyCreated) {
                            $sameName = mb_strtolower(ParticipationText::normalize($record->student_name)) === mb_strtolower(ParticipationText::normalize($v['student_name']));
                            $identityConflict = !$sameName;
                            foreach (['ic_number', 'student_email'] as $field) {
                                $old = trim((string) $record->{$field});
                                $new = trim((string) ($v[$field] ?? ''));
                                if ($old !== '' && $new !== '' && strcasecmp($old, $new) !== 0) {
                                    $identityConflict = true;
                                }
                            }
                            if ($identityConflict) {
                                $report['invalid']++;
                                if (count($report['errors']) < 100) {
                                    $report['errors'][] = ['row' => $row['row'], 'message' => 'Matric number '.$v['matric_number'].' conflicts with an existing student identity. Review the existing record and original upload. No details were overwritten.'];
                                }
                                continue;
                            }
                        }
                        if (!$record->wasRecentlyCreated && $record->activity_application_id === null) {
                            // Staff explicitly selected this activity and uploaded the matching row again.
                            // Keep the original record and its original file ownership.
                            $record->update(['activity_application_id' => $application->id]);
                            $report['linked'] = ($report['linked'] ?? 0) + 1;
                            continue;
                        }
                        if (!$record->wasRecentlyCreated && (int) $record->activity_application_id !== (int) $application->id) {
                            $report['invalid']++;
                            if (count($report['errors']) < 100) {
                                $report['errors'][] = ['row' => $row['row'], 'message' => 'Another linked activity has the same matric number, activity name and date. Review that record before importing.'];
                            }
                            continue;
                        }
                        // Duplicate registrations never overwrite existing student details.
                        $report[$record->wasRecentlyCreated ? 'imported' : 'duplicates']++;
                    } catch (Throwable $e) {
                        $report['invalid']++;
                        if (count($report['errors']) < 100) {
                            $report['errors'][] = ['row' => $row['row'], 'message' => 'Could not save this row. Review its values.'];
                        }
                        report($e);
                    }
                }
                // Keep a separate archived upload even when all rows already exist.
                // Existing records retain their original batch ownership.
                $batch->update([
                    'imported_count' => $report['imported'],
                    'duplicate_count' => $report['duplicates'],
                    'invalid_count' => $report['invalid'],
                ]);
                $report['batch_id'] = $batch->id;
            });
            $committed = true;
            return redirect()->route('staff.participation.index', ['session' => $validated['academic_session_id']])
                ->with('importReport', $report);
        } catch (Throwable $e) {
            report($e);
            return back()->withErrors(['file' => 'Could not read or import this file. Check the format and values.']);
        } finally {
            if ($spreadsheet) $spreadsheet->disconnectWorksheets();
            if (!$committed && $storedPath) $this->removeOriginal($storedPath);
        }
    }

    public function importAwarded(Request $request, string $type): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role, ['staff', 'admin'], true), 403);
        $model = $this->modelFor($type);
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id'],
            'activity_application_id' => ['required', 'integer', 'exists:activity_applications,id'],
            'file' => ['required', 'file', 'max:10240', 'mimes:csv,txt,xls,xlsx'],
        ]);
        $activity = $this->approvedActivities(AcademicSession::find($data['academic_session_id']))
            ->whereKey($data['activity_application_id'])->first();
        if (!$activity || !$activity->end_at || now()->lt($activity->end_at)) {
            throw ValidationException::withMessages(['file' => 'Select an approved activity that has ended.']);
        }
        $book = null;
        $storedPath = null;
        try {
            $book = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $book->getActiveSheet();
            $map = [];
            for ($col = 1; $col <= Coordinate::columnIndexFromString($sheet->getHighestDataColumn(1)); $col++) {
                $key = $this->normalizeHeader((string) $sheet->getCell([$col, 1])->getValue());
                if (in_array($key, ['matric_num', 'matrics_num', 'matrics_number'], true)) $key = 'matric_number';
                if (!in_array($key, ['student_name', 'matric_number', 'merit_biru', 'merit_merah', 'awarded_points'], true)) continue;
                if (isset($map[$key])) throw ValidationException::withMessages(['file' => 'Duplicate header: '.$key]);
                $map[$key] = $col;
            }
            if (count($map) !== 5) throw ValidationException::withMessages(['file' => 'Required headers: Name, Matric Num., Merit Biru, Merit Merah, Awarded Points.']);
            $rows = [];
            for ($r = 2; $r <= $sheet->getHighestDataRow(); $r++) {
                $name = trim((string) $sheet->getCell([$map['student_name'], $r])->getValue());
                $matric = strtoupper(trim((string) $sheet->getCell([$map['matric_number'], $r])->getValue()));
                $values = [];
                foreach (['merit_biru', 'merit_merah', 'awarded_points'] as $field) {
                    $cell = $sheet->getCell([$map[$field], $r]);
                    $values[$field] = trim((string) ($cell->isFormula() ? $cell->getOldCalculatedValue() : $cell->getValue()));
                }
                $points = $values['awarded_points'];
                if ($name === '' && $matric === '' && !array_filter($values, fn ($v) => $v !== '')) continue;
                if ($name === '' || $matric === '' || count(array_filter($values, fn ($v) => preg_match('/^\d{1,6}$/D', $v))) !== 3 || isset($rows[$matric])) {
                    throw ValidationException::withMessages(['file' => "Row $r: missing details, invalid points or duplicate matric number."]);
                }
                $rows[$matric] = [$name, (int) $points, (int) $values['merit_biru'], (int) $values['merit_merah'], $r];
            }
            if (!$rows) throw ValidationException::withMessages(['file' => 'No merit rows found.']);
            $file = $request->file('file');
            $storedPath = $file->storeAs('participation-originals', (string) Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'local');
            if (!$storedPath) throw new \RuntimeException('Original file could not be stored.');
            DB::transaction(function () use ($model, $data, $rows, $type, $activity, $file, $storedPath) {
                $batch = ParticipationImportBatch::create([
                    'academic_session_id' => $data['academic_session_id'], 'type' => $type,
                    'purpose' => 'awarded', 'original_filename' => $file->getClientOriginalName(),
                    'stored_path' => $storedPath, 'activity_name' => $activity->activity_name,
                    'activity_date' => $activity->start_at->format('Y-m-d'), 'imported_count' => count($rows),
                ]);
                foreach ($rows as $matric => [$name, $points, $biru, $merah, $r]) {
                    $matches = $model::query()->where('academic_session_id', $data['academic_session_id'])
                        ->where('activity_application_id', $data['activity_application_id'])
                        ->where('matric_number', $matric)->lockForUpdate()->get();
                    if ($matches->count() !== 1 || strcasecmp(ParticipationText::normalize($name), ParticipationText::normalize($matches->first()->student_name)) !== 0) {
                        throw ValidationException::withMessages(['file' => "Row $r: student name and matric number do not match a unique registration in this category."]);
                    }
                    $item = $matches->first();
                    $item->awarded_merit_biru = $biru;
                    $item->awarded_merit_merah = $merah;
                    $item->awarded_points = $points;
                    $item->awarded_import_batch_id = $batch->id;
                    $item->save();
                }
            });
        } catch (ValidationException $e) { $this->removeOriginal($storedPath); throw $e; }
        catch (Throwable $e) { $this->removeOriginal($storedPath); report($e); throw ValidationException::withMessages(['file' => 'Could not import awarded merit. No changes were saved.']); }
        finally { if ($book) $book->disconnectWorksheets(); }
        return back()->with('notice', count($rows).' awarded merit records updated.');
    }

    public function updateAwarded(Request $request, string $type, int $record): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role, ['staff', 'admin'], true), 403);
        $model = $this->modelFor($type);
        $item = $model::findOrFail($record);
        $activity = ActivityApplication::find($item->activity_application_id);
        
        abort_unless($activity && $activity->status === 'approved' && $activity->end_at && now()->gte($activity->end_at), 422);
        $data = $request->validate(['awarded_points' => ['required', 'integer', 'min:0', 'max:999999'], 'awarded_merit_biru' => ['required', 'integer', 'min:0', 'max:999999'], 'awarded_merit_merah' => ['required', 'integer', 'min:0', 'max:999999']]);
        $data['awarded_points'] =
            (int) $data['awarded_merit_biru'] +
            ((int) $data['awarded_merit_merah'] * 3);
        
        $item->awarded_import_batch_id = null;
        $item->awarded_points = $data['awarded_points'];
        $item->awarded_merit_biru = $data['awarded_merit_biru'];
        $item->awarded_merit_merah = $data['awarded_merit_merah'];
        $item->save();
        return back()->with('notice', 'Awarded merit updated.');
    }

    public function deleteAwarded(string $type, int $record): RedirectResponse
    {
        abort_unless(in_array(auth()->user()?->role, ['staff', 'admin'], true), 403);
        $model = $this->modelFor($type);
        $item = $model::findOrFail($record);
        $item->awarded_import_batch_id = null;
        $item->awarded_points = null;
        $item->awarded_merit_biru = null;
        $item->awarded_merit_merah = null;
        $item->save();
        return back()->with('notice', 'Awarded merit removed. Student registration retained.');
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
            ...$this->studentDetailRules(),
            ...($type === 'committee' ? ['position' => ['required', 'string', 'max:100']] : []),
        ]);
        foreach (array_keys($this->studentDetailRules()) as $field) {
            if (array_key_exists($field, $data)) {
                $value = trim((string) ($data[$field] ?? ''));
                $data[$field] = $value === '' ? null : ($field === 'student_email' ? strtolower($value) : $value);
            }
        }
        $data['matric_number'] = strtoupper(trim($data['matric_number']));
        $data['student_name'] = ParticipationText::normalize($data['student_name']);
        $data['activity_name'] = ParticipationText::normalize($data['activity_name'], true);
        if ($item->activity_application_id && ($data['activity_name'] !== $item->activity_name
            || $data['activity_date'] !== $item->activity_date->format('Y-m-d'))) {
            return back()->withErrors(['activity_name' => 'The activity and date of a linked record cannot be changed. Import under the correct activity instead.']);
        }
        $existing = $model::query()->where('academic_session_id', $item->academic_session_id)
            ->where('matric_number', $data['matric_number'])
            ->where('activity_name', $data['activity_name'])
            ->whereDate('activity_date', $data['activity_date'])
            ->whereKeyNot($item->id)->exists();
        if ($existing) return back()->withErrors(['matric_number' => 'This participation record already exists.']);
        try {
            $item->update($data);
        } catch (UniqueConstraintViolationException $e) {
            return back()->withErrors(['matric_number' => 'This would duplicate an existing record.']);
        }
        return back()->with('notice', 'Record updated successfully.');
    }

    public function destroy(string $type, int $record): RedirectResponse
    {
        $model = $this->modelFor($type);
        $model::findOrFail($record)->delete();
        return back()->with('notice', 'Record deleted successfully.');
    }

    public function destroyBatch(Request $request, int $batch): RedirectResponse
    {
        $validated = $request->validate(['confirmation' => ['required', 'in:DELETE']]);
        $file = ParticipationImportBatch::findOrFail($batch);
        $deleted = DB::transaction(function () use ($file) {
            // Delete only records successfully imported by this specific file.
            $model = $this->modelFor($file->type);
            $count = $file->purpose === 'awarded'
                ? $model::query()->where('awarded_import_batch_id', $file->id)->update([
                    'awarded_import_batch_id' => null, 'awarded_points' => null,
                    'awarded_merit_biru' => null, 'awarded_merit_merah' => null,
                ])
                : $model::query()->where('import_batch_id', $file->id)->delete();
            $file->delete();
            return $count;
        });
        $this->removeOriginal($file->stored_path);
        return back()->with('notice', $file->purpose === 'awarded' ? "Removed {$deleted} awarded allocations. Registrations and attendance retained." : "Deleted {$deleted} records imported by the selected file.");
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
        $paths = [];
        $count = DB::transaction(function () use ($query, $type, $validated, &$paths) {
            $deleted = $query->delete();
            $batchQuery = ParticipationImportBatch::where('type', $type);
            if ($validated['scope'] === 'session') {
                $batchQuery->where('academic_session_id', $validated['academic_session_id']);
            }
            $paths = $batchQuery->pluck('stored_path')->filter()->all();
            $batchQuery->delete();
            return $deleted;
        });
        foreach ($paths as $path) $this->removeOriginal($path);
        return back()->with('notice', "Deleted {$count} {$type} records.");
    }

    private function removeOriginal(?string $path): void
    {
        if (!$path) return;
        try {
            if (!Storage::disk('local')->delete($path)) {
                report(new \RuntimeException('Could not remove a stored participation file.'));
            }
        } catch (Throwable $e) { report($e); }
    }

    private function originalBatch(Request $request, int $batch): ParticipationImportBatch
    {
        abort_unless(in_array($request->user()?->role, ['staff', 'admin'], true), 403);
        $upload = ParticipationImportBatch::findOrFail($batch);
        abort_unless($upload->stored_path && Storage::disk('local')->exists($upload->stored_path), 404, 'Original file unavailable.');
        return $upload;
    }

    public function downloadOriginal(Request $request, int $batch)
    {
        $upload = $this->originalBatch($request, $batch);
        $name = preg_replace('/[\x00-\x1F\x7F]/', '', basename(str_replace('\\', '/', $upload->original_filename)));
        return Storage::disk('local')->download($upload->stored_path, $name ?: 'spreadsheet', [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewOriginal(Request $request, int $batch): JsonResponse
    {
        $upload = $this->originalBatch($request, $batch);
        $validated = $request->validate([
            'sheet' => ['nullable', 'integer', 'min:0'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $spreadsheet = null;
        try {
            $path = Storage::disk('local')->path($upload->stored_path);
            $reader = IOFactory::createReaderForFile($path);
            $info = $reader->listWorksheetInfo($path);
            $sheetIndex = (int) ($validated['sheet'] ?? 0);
            if (!isset($info[$sheetIndex])) return response()->json(['message' => 'Worksheet not found.'], 404);
            $meta = $info[$sheetIndex];
            $page = (int) ($validated['page'] ?? 1);
            $totalRows = (int) $meta['totalRows'];
            $totalColumns = (int) $meta['totalColumns'];
            $columns = min(60, $totalColumns);
            $perPage = 100;
            $lastPage = max(1, (int) ceil($totalRows / $perPage));
            $page = min($page, $lastPage);
            $start = ($page - 1) * $perPage + 1;
            $end = min($totalRows, $start + $perPage - 1);
            $reader->setReadDataOnly(false);
            $reader->setLoadSheetsOnly($meta['worksheetName']);
            $reader->setReadFilter(new class($start, $end, $columns) implements IReadFilter {
                public function __construct(private int $start, private int $end, private int $columns) {}
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row >= $this->start && $row <= $this->end
                        && Coordinate::columnIndexFromString($columnAddress) <= $this->columns;
                }
            });
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheetByName($meta['worksheetName']) ?? $spreadsheet->getActiveSheet();
            $rows = [];
            for ($r = $start; $r <= $end; $r++) {
                $values = [];
                for ($c = 1; $c <= $columns; $c++) {
                    $cell = $sheet->getCell([$c, $r]);
                    // Never evaluate formulas in an uploaded spreadsheet.
                    $value = $cell->isFormula() ? $cell->getValue() : $cell->getFormattedValue();
                    $values[] = mb_substr((string) ($value ?? ''), 0, 2000);
                }
                $rows[] = ['number' => $r, 'values' => $values];
            }
            return response()->json([
                'sheets' => array_column($info, 'worksheetName'), 'sheet' => $sheetIndex,
                'page' => $page, 'last_page' => $lastPage, 'total_rows' => $totalRows,
                'total_columns' => $totalColumns, 'columns' => $columns, 'rows' => $rows,
            ])->header('Cache-Control', 'private, no-store');
        } catch (Throwable $e) {
            report($e);
            return response()->json(['message' => 'Could not preview this spreadsheet. Try downloading the original.'], 422);
        } finally {
            if ($spreadsheet) $spreadsheet->disconnectWorksheets();
        }
    }

    private function studentDetailRules(): array
    {
        return [
            'gender' => ['nullable', 'string', 'max:32'],
            'ic_number' => ['nullable', 'string', 'max:32'],
            'phone_number' => ['nullable', 'string', 'max:32'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'current_college' => ['nullable', 'string', 'max:255'],
            'student_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    private function studentDetails(array $values): array
    {
        $details = [];
        foreach (array_keys($this->studentDetailRules()) as $field) {
            $value = trim((string) ($values[$field] ?? ''));
            $details[$field] = $value === '' ? null : ($field === 'student_email' ? strtolower($value) : $value);
        }
        return $details;
    }

    private function normalizeHeader(string $header): string
    {
        $header = preg_replace('/^\xEF\xBB\xBF/', '', $header);
        $header = strtolower(trim($header));

        // Remove additional instructions in brackets.
        $header = preg_replace('/\([^)]*\)/', '', $header);

        // Standardise spaces, underscores and punctuation.
        $header = preg_replace('/[^a-z0-9]+/', '_', $header);
        $header = trim($header, '_');

        return match ($header) {
            'matric_number',
            'matric_no',
            'matric',
            'no_matrix',
            'no_matric',
            'no_matrik',
            'matriculation_number',
            'student_id',
            'student_number' => 'matric_number',

            'student_name',
            'full_name',
            'name',
            'nama',
            'nama_penuh',
            'nama_pelajar' => 'student_name',

            'gender', 'sex', 'jantina' => 'gender',
            'ic_number', 'ic_no', 'ic', 'identity_card', 'identity_card_number', 'national_id', 'no_kp', 'no_ic' => 'ic_number',
            'phone_number', 'phone', 'mobile', 'mobile_number', 'contact_number', 'telephone_number', 'no_telefon' => 'phone_number',
            'faculty', 'faculty_name', 'fakulti' => 'faculty',
            'current_college', 'college', 'residential_college', 'current_residence', 'current_stayed_college', 'kolej_kediaman' => 'current_college',
            'email', 'e_mail', 'student_email', 'email_address', 'institutional_email' => 'student_email',

            'activity_name',
            'program_name',
            'programme_name',
            'event_name' => 'activity_name',

            'activity_date',
            'program_date',
            'programme_date',
            'event_date' => 'activity_date',

            'position',
            'role',
            'committee_position',
            'committee_role',
            'jawatan' => 'position',

            default => $header,
        };
    }

    private function normalizeDate(Cell $cell, bool $isCsv): ?string
    {
        $value = $cell->getValue();
        if (!$isCsv && is_numeric($value) && SpreadsheetDate::isDateTime($cell)) {
            return SpreadsheetDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }
        $text = trim((string) $value);
        foreach ($isCsv ? ['Y-m-d'] : ['Y-m-d', 'd-M-Y', 'j F Y', 'j M Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $text);
            if ($date && $date->format($format) === $text) return $date->format('Y-m-d');
        }
        return null;
    }
}
