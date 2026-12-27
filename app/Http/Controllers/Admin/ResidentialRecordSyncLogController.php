<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ResidentialRecordSyncLogController extends Controller
{
    public function index(Request $request): Response
    {
        $timezone = config('app.timezone');
        $toIso8601 = static fn (?string $timestamp): ?string => $timestamp
            ? Carbon::parse($timestamp, $timezone)->toIso8601String()
            : null;

        $logs = DB::table('sync_logs')
            ->where('source', 'admin_residential_record_entry')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn ($log) => [
                'id' => $log->id,
                'status' => $log->status,
                'started_at' => $toIso8601($log->started_at),
                'completed_at' => $toIso8601($log->completed_at),
                'created_at' => $toIso8601($log->created_at),
                'result_counts' => $log->result_counts
                    ? json_decode($log->result_counts, true, 512, JSON_THROW_ON_ERROR)
                    : [],
            ]);

        return Inertia::render('Admin/ResidentialSyncLogs', [
            'logs' => $logs,
        ]);
    }
}
