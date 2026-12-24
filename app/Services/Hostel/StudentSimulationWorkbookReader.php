<?php

namespace App\Services\Hostel;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class StudentSimulationWorkbookReader
{
    public function read(string $path): array
    {
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);

        try {
            $workbook = $reader->load($path);
        } catch (ReaderException $exception) {
            throw ValidationException::withMessages([
                'student_file' => 'The workbook could not be opened. Choose a valid .xlsx file.',
            ]);
        }

        try {
            $sheet = $workbook->getSheet(0);
            $lastRow = $sheet->getHighestDataRow();
            $lastColumn = strtoupper($sheet->getHighestDataColumn());

            if ($lastColumn !== 'G') {
                throw ValidationException::withMessages([
                    'student_file' => 'The workbook must contain exactly seven columns, A to G.',
                ]);
            }

            if ($lastRow > 101) {
                throw ValidationException::withMessages([
                    'student_file' => 'Use up to 100 student rows below the header.',
                ]);
            }

            $fields = [
                'matric_number',
                'full_name',
                'faculty',
                'gender',
                'block_code',
                'room_number',
                'bed_label',
            ];

            $rows = $sheet->rangeToArray(
                "A1:G{$lastRow}",
                null,
                false,
                false
            );

            $headings = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                array_shift($rows) ?? []
            );

            if ($headings !== $fields) {
                throw ValidationException::withMessages([
                    'student_file' =>
                        'The first row must contain all seven required headers in the correct order.',
                ]);
            }

            $students = [];

            foreach ($rows as $row) {
                $row = array_map(
                    fn ($value) => trim((string) ($value ?? '')),
                    $row
                );

                if (count(array_filter($row, fn ($value) => $value !== '')) === 0) {
                    continue;
                }

                $students[] = array_combine($fields, $row);
            }

            if ($students === []) {
                throw ValidationException::withMessages([
                    'student_file' => 'Add at least one student row below the header.',
                ]);
            }

            return $students;

        } finally {
            $workbook->disconnectWorksheets();
        }
    }
}
