<?php

namespace App\Http\Controllers\Admin\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAcademicSession;
use App\Models\HostelBed;
use App\Models\HostelBlock;
use App\Models\HostelReservation;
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

        $blocks = HostelBlock::query()
            ->with([
                'sessionEligibilities' => fn ($query) => $query
                    ->where('hostel_academic_session_id', $selectedSessionId),
                'rooms' => fn ($query) => $query->withCount('beds'),
            ])
            ->orderBy('code')
            ->get()
            ->map(fn (HostelBlock $block) => [
                'id' => $block->id,
                'code' => $block->code,
                'name' => $block->name,
                'designated_gender' => $block->designatedGenderForSession($selectedSessionId),
                'room_count' => $block->rooms->count(),
                'bed_count' => (int) $block->rooms->sum('beds_count'),
            ])
            ->values();

        return Inertia::render('Hostel/BlockEligibility', [
            'blocks' => $blocks,
            'academicSessions' => $academicSessions,
            'selectedSessionId' => $selectedSessionId,
            'successMessage' => $request->session()->get(
                'blockEligibilitySuccess'
            ),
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