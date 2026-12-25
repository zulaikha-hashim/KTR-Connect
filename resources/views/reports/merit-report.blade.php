<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Participation and Merit Report</title>

    <style>
        @page {
            margin: 16mm 15mm 18mm;
        }

        body {
            font-family: Courier, monospace;
            font-size: 10pt;
            color: #000000;
            line-height: 1.3;
        }

        .header {
            font-family: Times-Roman, serif;
            text-align: center;
            margin-bottom: 22px;
            font-size: 9pt;
            line-height: 1.3;
        }

        .university {
            font-family: Times-Roman, serif;
            font-size: 9pt;
            font-weight: bold;
        }

        .report-title {
            font-family: Times-Roman, serif;
            font-size: 14pt;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }

        .metadata {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .metadata td {
            padding: 3px 2px;
            vertical-align: top;
        }

        .metadata-label {
            width: 80px;
            white-space: nowrap;
        }

        .colon {
            width: 8px;
        }

        .records {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 10px 0 18px;
        }

        .records th {
            font-family: Courier, monospace;
            font-size: 10pt;
            font-weight: bold;
            text-align: left;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            padding: 5px 2px;
            vertical-align: middle;
        }

        .records td {
            font-family: Courier, monospace;
            font-size: 10pt;
            padding: 5px 2px;
            vertical-align: top;
            overflow-wrap: break-word;
        }

        .records tbody {
            border-bottom: 1px solid #000;
        }

        .records thead {
            display: table-header-group;
        }

        .records tr {
            page-break-inside: avoid;
        }

        .records .numeric {
            text-align: center;
        }

        .role {
            font-size: 10pt;
            margin-top: 3px;
        }

        .totals {
            width: 100%;
            border-collapse: collapse;
            margin: 18px 0;
            page-break-inside: avoid;
        }

        .totals td {
            padding: 3px 0;
        }

        .totals-label {
            width: 255px;
        }

        .grand-total {
            font-weight: bold;
        }

        .section-title {
            font-size: 10pt;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 8px;
            page-break-after: avoid;
        }

        .student-heading {
            margin-top: 18px;
            margin-bottom: 6px;
            page-break-after: avoid;
        }

        .generated-info {
            margin-top: 22px;
            page-break-inside: avoid;
        }

        .generated-info p {
            margin: 4px 0;
        }

        .remarks {
            margin-top: 20px;
            font-size: 10pt;
            page-break-inside: avoid;
        }

        .remarks p {
            margin: 3px 0;
        }

        .footer {
            position: fixed;
            bottom: -35px;
            left: 0;
            right: 0;
            border-top: 0.5px solid #000;
            padding-top: 6px;
            font-size: 8pt;
            line-height: 1.3;
        }
    </style>
</head>

<body>

    <div class="footer">
        THIS IS A COMPUTER-GENERATED REPORT FROM KTR-CONNECT.
        <br>
        CONFIDENTIAL - FOR AUTHORIZED COLLEGE PERSONNEL ONLY.
    </div>

    <div class="header">
        <div class="university">
            UNIVERSITI TEKNOLOGI MALAYSIA
        </div>

        <div>KOLEJ TUN RAZAK</div>
        <div>81310 UTM JOHOR BAHRU,</div>
        <div>JOHOR, MALAYSIA.</div>
    </div>

    <div class="report-title">
        STUDENT PARTICIPATION AND MERIT REPORT
    </div>

    @php
        $individual = $isIndividual ?? false;

        $student = $individual
            ? $students->first()
            : null;

        $exportedActivities = $students
            ->pluck('activities')
            ->flatten(1)
            ->pluck('activity_id')
            ->unique()
            ->count();
    @endphp

    {{-- INDIVIDUAL STUDENT INFORMATION --}}

    @if ($individual && $student)

        <table class="metadata">
            <tr>
                <td class="metadata-label">NAME</td>
                <td class="colon">:</td>
                <td>
                    {{ mb_strtoupper($student['student_name']) }}
                </td>

                <td class="metadata-label">SESSION</td>
                <td class="colon">:</td>
                <td>{{ $sessionName }}</td>
            </tr>

            <tr>
                <td class="metadata-label">MATRIC NO.</td>
                <td class="colon">:</td>
                <td>{{ $student['matric_number'] }}</td>

                <td class="metadata-label">REPORT TYPE</td>
                <td class="colon">:</td>
                <td>INDIVIDUAL</td>
            </tr>

            <tr>
                <td class="metadata-label">FACULTY</td>
                <td class="colon">:</td>
                <td colspan="4">
                    {{ $student['faculty'] ?: '-' }}
                </td>
            </tr>

            <tr>
                <td class="metadata-label">ACTIVITY</td>
                <td class="colon">:</td>
                <td colspan="4">
                    {{ mb_strtoupper($activityName) }}
                </td>
            </tr>
        </table>

    @else

        {{-- CONSOLIDATED REPORT INFORMATION --}}

        <table class="metadata">
            <tr>
                <td class="metadata-label">SESSION</td>
                <td class="colon">:</td>
                <td>{{ $sessionName }}</td>

                <td class="metadata-label">REPORT TYPE</td>
                <td class="colon">:</td>
                <td>CONSOLIDATED</td>
            </tr>

            <tr>
                <td class="metadata-label">ACTIVITY</td>
                <td class="colon">:</td>
                <td colspan="4">
                    {{ mb_strtoupper($activityName) }}
                </td>
            </tr>

            <tr>
                <td class="metadata-label">SEARCH FILTER</td>
                <td class="colon">:</td>
                <td colspan="4">{{ $search ?: 'None' }}</td>
            </tr>
        </table>

        <div class="section-title">
            STUDENT MERIT SUMMARY
        </div>

        <table class="records">
            <thead>
                <tr>
                    <th style="width: 5%;">NO.</th>
                    <th style="width: 30%;">STUDENT</th>
                    <th style="width: 17%;">MATRIC NO.</th>
                    <th class="numeric" style="width: 8%;">ACT.</th>
                    <th class="numeric" style="width: 8%;">ATT.</th>
                    <th class="numeric" style="width: 8%;">BIRU</th>
                    <th class="numeric" style="width: 8%;">MERAH</th>
                    <th class="numeric" style="width: 8%;">AWD.</th>
                    <th class="numeric" style="width: 8%;">TOTAL</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($students as $index => $record)
                    <tr>
                        <td>{{ $index + 1 }}</td>

                        <td>
                            {{ mb_strtoupper($record['student_name']) }}

                            <div class="role">
                                {{ $record['faculty'] ?: '-' }}
                            </div>
                        </td>

                        <td>{{ $record['matric_number'] }}</td>

                        <td class="numeric">
                            {{ $record['activity_count'] }}
                        </td>

                        <td class="numeric">
                            {{ $record['assigned_points'] }}
                        </td>

                        <td class="numeric">
                            {{ $record['merit_biru'] }}
                        </td>

                        <td class="numeric">
                            {{ $record['merit_merah'] }}
                        </td>

                        <td class="numeric">
                            {{ $record['awarded_points'] }}
                        </td>

                        <td class="numeric">
                            <strong>
                                {{ $record['total_points'] }}
                            </strong>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="numeric">
                            No merit records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    @endif

    {{-- ACTIVITY BREAKDOWN --}}

    @if (!$individual && $students->isNotEmpty())
        <div class="section-title">
            INDIVIDUAL STUDENT ACTIVITY BREAKDOWN
        </div>
    @endif

    @foreach ($students as $record)

        @if (!$individual)
            <div class="student-heading">
                <strong>
                    {{ mb_strtoupper($record['student_name']) }}
                </strong>

                <br>

                MATRIC NO.: {{ $record['matric_number'] }}
                &nbsp; | &nbsp;
                FACULTY: {{ $record['faculty'] ?: '-' }}
            </div>
        @endif

        <table class="records">
            <thead>
                <tr>
                    <th style="width: 5%;">NO.</th>

                    <th style="width: 33%;">
                        ACTIVITY / ROLE
                    </th>

                    <th style="width: 16%;">DATE</th>

                    <th class="numeric" style="width: 9%;">
                        ATT.
                    </th>

                    <th class="numeric" style="width: 9%;">
                        BIRU
                    </th>

                    <th class="numeric" style="width: 10%;">
                        MERAH
                    </th>

                    <th class="numeric" style="width: 9%;">
                        AWD.
                    </th>

                    <th class="numeric" style="width: 9%;">
                        TOTAL
                    </th>
                </tr>
            </thead>

            <tbody>
                @foreach ($record['activities'] as $index => $activity)

                    <tr>
                        <td>{{ $index + 1 }}</td>

                        <td>
                            {{ mb_strtoupper($activity['activity_name']) }}

                            <div class="role">
                                {{ $activity['role'] }}
                            </div>
                        </td>

                        <td>
                            {{ $activity['activity_date']
                                ? \Carbon\Carbon::parse(
                                    $activity['activity_date']
                                )->format('d/m/Y')
                                : '-' }}
                        </td>

                        <td class="numeric">
                            {{ $activity['assigned_points'] }}
                        </td>

                        <td class="numeric">
                            {{ $activity['merit_biru'] }}
                        </td>

                        <td class="numeric">
                            {{ $activity['merit_merah'] }}
                        </td>

                        <td class="numeric">
                            {{ $activity['awarded_points'] }}
                        </td>

                        <td class="numeric">
                            {{ $activity['assigned_points']
                                + $activity['awarded_points'] }}
                        </td>
                    </tr>

                @endforeach
            </tbody>
        </table>

        @if (!$individual)
            <div style="text-align: right; font-weight: bold;">
                ACCUMULATED MERIT POINTS:
                {{ $record['total_points'] }}
            </div>
        @endif

    @endforeach

    {{-- REPORT TOTALS --}}

    <table class="totals">

        @if (!$individual)
            <tr>
                <td class="totals-label">TOTAL STUDENTS</td>
                <td>: {{ $students->count() }}</td>
            </tr>
        @endif

        <tr>
            <td class="totals-label">TOTAL ACTIVITIES</td>
            <td>: {{ $exportedActivities }}</td>
        </tr>

        <tr>
            <td class="totals-label">
                TOTAL ATTENDANCE POINTS
            </td>

            <td>
                : {{ $students->sum('assigned_points') }}
            </td>
        </tr>

        <tr>
            <td class="totals-label">
                TOTAL AWARDED MERIT BIRU
            </td>

            <td>: {{ $students->sum('merit_biru') }}</td>
        </tr>

        <tr>
            <td class="totals-label">
                TOTAL AWARDED MERIT MERAH
            </td>

            <td>: {{ $students->sum('merit_merah') }}</td>
        </tr>

        <tr>
            <td class="totals-label">
                TOTAL AWARDED POINTS
            </td>

            <td>: {{ $students->sum('awarded_points') }}</td>
        </tr>

        <tr class="grand-total">
            <td class="totals-label">
                TOTAL ACCUMULATED MERIT POINTS
            </td>

            <td>: {{ $students->sum('total_points') }}</td>
        </tr>

    </table>

    <div class="generated-info">
        <p>
            GENERATED BY :
            {{ mb_strtoupper($generatedBy) }}
        </p>

        <p>
            DATE : {{ $generatedAt }} MYT
        </p>
    </div>

    <div class="remarks">
        <strong>REMARKS:</strong>

        <p>
            Total merit points = Attendance points
            + Recorded awarded points.
        </p>

        <p>
            ACT. = Activities;
            ATT. = Attendance points;
            AWD. = Awarded points.
        </p>

        <p>
            This report reflects the selected academic session,
            activity and student filters at the time of generation.
        </p>
    </div>

</body>
</html>