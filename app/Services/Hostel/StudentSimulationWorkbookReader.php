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

            if ($lastRow > 101) {
                throw ValidationException::withMessages([
                    'student_file' => 'Use up to 100 student rows below the header.',
                ]);
            }

            $rows = $sheet->rangeToArray("A1:D{$lastRow}", null, false, false);
            $fields = ['matric_number', 'full_name', 'faculty', 'gender'];
            $headings = array_map(
                fn ($value) => strtolower(trim((string) $value)),
                array_shift($rows)
            );

            if ($headings !== $fields) {
                throw ValidationException::withMessages([
                    'student_file' => 'The first row must be matric_number, full_name, faculty, gender in that order.',
                ]);
            }

            $students = [];

            foreach ($rows as $row) {
                $filledCells = array_filter($row, fn ($value) => trim((string) $value) !== '');

                if ($filledCells !== []) {
                    $students[] = array_combine($fields, $row);
                }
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