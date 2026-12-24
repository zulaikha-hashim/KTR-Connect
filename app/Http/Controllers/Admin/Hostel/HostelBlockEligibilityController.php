<?php

namespace App\Http\Controllers\Admin\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAcademicSession;
use App\Models\HostelBed;
use App\Models\HostelBlock;
use App\Models\HostelReservation;
use App\Models\HostelRoom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class HostelBlockEligibilityController extends Controller
{
    
    public function index(Request $request): Response
    {
        $this->ensureLocalPreview($request);

        $validated = $request->validate([
            'session' => ['nullable', 'integer', 'exists:hostel_academic_sessions,id'],
        ]);

        $academicSessions = HostelAcademicSession::query()
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get(['id', 'name']);

        $selectedSessionId = isset($validated['session'])
            ? (int) $validated['session']
            : $academicSessions->first()?->id;

        $asOf = now()->utc();

        // 1. Load blocks, eligibility and closure information.
        $blocks = HostelBlock::query()
            ->with([
                'sessionEligibilities' => fn ($query) => $query
                    ->where('hostel_academic_session_id', $selectedSessionId),

                'rooms' => fn ($query) => $query->withCount('beds'),

                'closures' => fn ($query) => $query
                    ->where('hostel_academic_session_id', $selectedSessionId)
                    ->whereNull('ended_at'),
            ])
            ->orderBy('code')
            ->get()
            ->map(function (HostelBlock $block) use ($selectedSessionId, $asOf) {
                $closure = $block->closures->first();

                return [
                    'id' => $block->id,
                    'code' => $block->code,
                    'name' => $block->name,

                    'designated_gender' => $block->designatedGenderForSession(
                        $selectedSessionId
                    ),

                    'room_count' => $block->rooms->count(),

                    'bed_count' => (int) $block->rooms->sum('beds_count'),

                    'closure' => $closure ? [
                        'id' => $closure->id,
                        'reason' => $closure->reason,

                        'starts_at' => $closure->starts_at
                            ->copy()
                            ->utc()
                            ->toIso8601String(),

                        'active' => $closure->starts_at
                            ->copy()
                            ->utc()
                            ->lte($asOf),
                    ] : null,
                ];
            })
            ->values();

        // 2. Load minimal room, bed and reservation information
        //    required by Block Closure Management.
        $closureRooms = $selectedSessionId === null
            ? collect()
            : HostelRoom::query()
                ->with([
                    'block:id',

                    'beds' => fn ($query) => $query->orderBy('label'),

                    'beds.reservations' => function ($query) use (
                        $selectedSessionId,
                        $asOf
                    ) {
                        $query
                            ->where(
                                'hostel_academic_session_id',
                                $selectedSessionId
                            )
                            ->where(function ($query) use ($asOf) {
                                $query
                                    ->where('status', 'confirmed')
                                    ->orWhere(function ($query) use ($asOf) {
                                        $query
                                            ->where('status', 'held')
                                            ->where('hold_expires_at', '>', $asOf);
                                    });
                            })
                            ->with('student:id,name');
                    },
                ])
                ->orderBy('room_number')
                ->get()
                ->map(function (HostelRoom $room) {
                    return [
                        'room_number' => $room->room_number,

                        'block' => [
                            'id' => $room->block->id,
                        ],

                        'beds' => $room->beds
                            ->map(function ($bed) {
                                $reservation = $bed->reservations->first();

                                return [
                                    'id' => $bed->id,
                                    'label' => $bed->label,

                                    'reservation' => $reservation ? [
                                        'student_name' => $reservation->student?->name,
                                        'status' => $reservation->status,
                                    ] : null,
                                ];
                            })
                            ->values(),
                    ];
                })
                ->values();

        // 3. Return all required data to the Block Eligibility page.
        return Inertia::render('Hostel/BlockEligibility', [
            'blocks' => $blocks,
            'closureRooms' => $closureRooms,
            'academicSessions' => $academicSessions,
            'selectedSessionId' => $selectedSessionId,
        ]);
    }

    public function update(
        Request $request,
        HostelBlock $block
    ): RedirectResponse {
        $this->ensureLocalPreview($request);

        $validated = $request->validate([
            'session' => ['required', 'integer', 'exists:hostel_academic_sessions,id'],
            'designated_gender' => [
                'required',
                'string',
                'in:male,female',
            ],
            'original_gender' => [
                'required',
                'string',
                'in:male,female',
            ],
        ]);

        $sessionId = (int) $validated['session'];

        $changed = DB::transaction(function () use (
            $block,
            $validated,
            $sessionId
        ) {
            // Allocation and availability actions also lock beds.
            // Lock them first so a new allocation cannot slip through
            // while this block's eligibility is being changed.
            HostelBed::query()
                ->whereHas('room', function ($query) use ($block) {
                    $query->where('hostel_block_id', $block->id);
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id']);

            $lockedBlock = HostelBlock::query()
                ->lockForUpdate()
                ->findOrFail($block->id);

            $lockedBlock->load([
                'sessionEligibilities' => fn ($query) => $query
                    ->where('hostel_academic_session_id', $sessionId)
                    ->lockForUpdate(),
            ]);
            $currentGender = $lockedBlock->designatedGenderForSession($sessionId);

            // Reject a form opened before another administrator's change.
            if (
                $currentGender
                !== $validated['original_gender']
            ) {
                throw ValidationException::withMessages([
                    'designated_gender' =>
                        'This block was changed after you opened the page. Refresh the page and review its current designated gender.',
                ]);
            }

            if (
                $currentGender
                === $validated['designated_gender']
            ) {
                return false;
            }

            $asOf = now()->utc();

            $activeReservation = HostelReservation::query()
                ->where('hostel_academic_session_id', $sessionId)
                ->whereHas('bed.room', function ($query) use (
                    $lockedBlock
                ) {
                    $query->where(
                        'hostel_block_id',
                        $lockedBlock->id
                    );
                })
                ->where(function ($query) use ($asOf) {
                    $query->where('status', 'confirmed')
                        ->orWhere(function ($query) use ($asOf) {
                            $query->where('status', 'held')
                                ->where(
                                    'hold_expires_at',
                                    '>',
                                    $asOf
                                );
                        });
                })
                ->lockForUpdate()
                ->first(['id']);

            if ($activeReservation !== null) {
                throw ValidationException::withMessages([
                    'designated_gender' =>
                        'This block has confirmed reservations or unexpired holds in the selected semester. Resolve those allocations before changing its designated gender.',
                ]);
            }

            $lockedBlock->sessionEligibilities()->updateOrCreate(
                ['hostel_academic_session_id' => $sessionId],
                ['designated_gender' => $validated['designated_gender']]
            );

            return true;
        }, 3);

        return redirect()
            ->route('admin.hostel.block-eligibility.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),

                'type' => $changed ? 'success' : 'info',

                'message' => $changed
                    ? 'Block designated gender updated for the selected semester.'
                    : 'No change was needed. The designated gender is already set to that value.',
            ]
        );
    }

    private function ensureLocalPreview(Request $request): void
    {
        abort_unless(
            app()->environment('local')
            && in_array(
                $request->server('REMOTE_ADDR'),
                ['127.0.0.1', '::1'],
                true
            )
            && in_array(
                $request->getHost(),
                ['127.0.0.1', 'localhost', '::1', '[::1]'],
                true
            ),
            403,
            'Block eligibility preview is only available locally.'
        );
    }
}