<?php

namespace App\Http\Controllers\Admin\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAuditLog;
use App\Models\HostelBed;
use App\Models\HostelBlock;
use App\Models\HostelBlockClosure;
use App\Models\HostelReservation;
use App\Models\HostelRestriction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HostelAvailabilityController extends Controller
{
    public function store(
        Request $request,
        HostelBed $bed
    ): RedirectResponse {
        $actor = $this->localPreviewActor($request);

        // Remove surrounding spaces before validating the reason.
        $request->merge([
            'reason' => is_string($request->input('reason'))
                ? trim($request->input('reason'))
                : $request->input('reason'),
        ]);

        $validated = $request->validate([
            'session' => [
                'required',
                'integer',
                'exists:hostel_academic_sessions,id',
            ],
            'type' => [
                'required',
                Rule::in([
                    'maintenance',
                    'administrative_block',
                ]),
            ],
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        $sessionId = (int) $validated['session'];
        $type = $validated['type'];

        DB::transaction(function () use (
            $bed,
            $actor,
            $validated,
            $sessionId,
            $type
        ) {
            // Other availability actions must wait for this bed.
            $lockedBed = HostelBed::query()
                ->whereKey($bed->id)
                ->lockForUpdate()
                ->firstOrFail();

            $now = now()->utc();

            // Find confirmed allocations and unexpired holds.
            $bookingQuery = HostelReservation::query()
                ->where('hostel_bed_id', $lockedBed->id)
                ->where(function ($query) use ($now) {
                    $query
                        ->where('status', 'confirmed')
                        ->orWhere(function ($query) use ($now) {
                            $query
                                ->where('status', 'held')
                                ->where('hold_expires_at', '>', $now);
                        });
                });

            // Maintenance affects all sessions.
            // Administrative blocks affect the selected session.
            if ($type === 'administrative_block') {
                $bookingQuery->where(
                    'hostel_academic_session_id',
                    $sessionId
                );
            }

            if ($bookingQuery->exists()) {
                throw ValidationException::withMessages([
                    'availability' =>
                        'This bed has a confirmed allocation or an active hold '
                        . 'within the affected scope. Resolve the booking first.',
                ]);
            }

            // Check for overlapping restrictions that have not ended.
            $restrictionQuery = HostelRestriction::query()
                ->where('hostel_bed_id', $lockedBed->id)
                ->whereNull('ended_at');

            if ($type === 'administrative_block') {
                $restrictionQuery->where(
                    function ($query) use ($sessionId) {
                        $query
                            ->whereNull('hostel_academic_session_id')
                            ->orWhere(
                                'hostel_academic_session_id',
                                $sessionId
                            );
                    }
                );
            }

            if ($restrictionQuery->exists()) {
                throw ValidationException::withMessages([
                    'availability' =>
                        'An overlapping restriction already exists. '
                        . 'Restore that restriction before adding another.',
                ]);
            }

            $restrictionSessionId = $type === 'maintenance'
                ? null
                : $sessionId;

            // Create the restriction.
            $restriction = HostelRestriction::create([
                'reference' => 'HRS-' . Str::uuid()->toString(),
                'hostel_bed_id' => $lockedBed->id,
                'hostel_academic_session_id' => $restrictionSessionId,
                'type' => $type,
                'reason' => $validated['reason'],
                'starts_at' => $now,
                'created_by' => $actor->id,
            ]);

            // Save the audit record in the same transaction.
            HostelAuditLog::create([
                'hostel_restriction_id' => $restriction->id,
                'hostel_bed_id' => $lockedBed->id,
                'hostel_academic_session_id' => $restrictionSessionId,
                'actor_id' => $actor->id,
                'action' => 'restricted',
                'previous_state' => 'available',
                'new_state' => 'unavailable',
                'reason' => $validated['reason'],
                'occurred_at' => $now,
            ]);
        });

        return redirect()
            ->route('admin.hostel.rooms.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),
                'type' => 'success',
                'message' => $type === 'maintenance'
                    ? 'Maintenance restriction successfully added.'
                    : 'Administrative block successfully added.',
            ]);
    }

    public function restore(
        Request $request,
        HostelBed $bed,
        HostelRestriction $restriction
    ): RedirectResponse {
        $actor = $this->localPreviewActor($request);

        $request->merge([
            'reason' => is_string($request->input('reason'))
                ? trim($request->input('reason'))
                : $request->input('reason'),
        ]);

        $validated = $request->validate([
            'session' => [
                'required',
                'integer',
                'exists:hostel_academic_sessions,id',
            ],
            'reason' => [
                'required',
                'string',
                'min:3',
                'max:1000',
            ],
        ]);

        $sessionId = (int) $validated['session'];

        DB::transaction(function () use (
            $bed,
            $restriction,
            $actor,
            $validated,
            $sessionId
        ) {
            // Use the same bed lock as the restriction action.
            $lockedBed = HostelBed::query()
                ->whereKey($bed->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Confirm the restriction belongs to this bed.
            $lockedRestriction = HostelRestriction::query()
                ->whereKey($restriction->id)
                ->where('hostel_bed_id', $lockedBed->id)
                ->lockForUpdate()
                ->firstOrFail();

            // A session-specific restriction must match the selected session.
            if (
                $lockedRestriction->hostel_academic_session_id !== null
                && (int) $lockedRestriction->hostel_academic_session_id !== $sessionId
            ) {
                throw ValidationException::withMessages([
                    'availability' =>
                        'This restriction belongs to another academic session.',
                ]);
            }

            if ($lockedRestriction->ended_at !== null) {
                throw ValidationException::withMessages([
                    'availability' =>
                        'This restriction has already been restored. Refresh the page.',
                ]);
            }

            $now = now()->utc();

            // End the restriction without deleting its original details.
            $lockedRestriction->update([
                'ended_at' => $now,
                'ended_by' => $actor->id,
                'end_reason' => $validated['reason'],
            ]);

            // Another restriction may still affect this bed.
            $hasRemainingRestriction = HostelRestriction::query()
                ->where('hostel_bed_id', $lockedBed->id)
                ->whereNull('ended_at')
                ->where('starts_at', '<=', $now)
                ->where(function ($query) use ($sessionId) {
                    $query
                        ->whereNull('hostel_academic_session_id')
                        ->orWhere(
                            'hostel_academic_session_id',
                            $sessionId
                        );
                })
                ->exists();

            // Ending a restriction must not erase an existing booking.
            $hasActiveBooking = HostelReservation::query()
                ->where('hostel_bed_id', $lockedBed->id)
                ->where('hostel_academic_session_id', $sessionId)
                ->where(function ($query) use ($now) {
                    $query
                        ->where('status', 'confirmed')
                        ->orWhere(function ($query) use ($now) {
                            $query
                                ->where('status', 'held')
                                ->where('hold_expires_at', '>', $now);
                        });
                })
                ->exists();

            // This audit availability is evaluated for the selected session.
            $newState = $hasRemainingRestriction || $hasActiveBooking
                ? 'unavailable'
                : 'available';

            HostelAuditLog::create([
                'hostel_restriction_id' => $lockedRestriction->id,
                'hostel_bed_id' => $lockedBed->id,
                'hostel_academic_session_id' => $sessionId,
                'actor_id' => $actor->id,
                'action' => 'restored',
                'previous_state' => 'unavailable',
                'new_state' => $newState,
                'reason' => $validated['reason'],
                'occurred_at' => $now,
            ]);
        });

        return redirect()
            ->route('admin.hostel.rooms.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),
                'type' => 'success',
                'message' => 'Restriction successfully ended. Bed availability has been reassessed.',
            ]);
    }
    
    public function closeBlock(Request $request, HostelBlock $block): RedirectResponse
    {
        $actor = $this->localPreviewActor($request);

        $validated = $request->validate([
            'session' => ['required', 'integer', 'exists:hostel_academic_sessions,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
        ]);

        $sessionId = (int) $validated['session'];

        $startsAt = isset($validated['starts_at'])
            ? Carbon::createFromFormat(
                'Y-m-d\TH:i',
                $validated['starts_at'],
                'Asia/Kuala_Lumpur'
            )->utc()
            : null;

        DB::transaction(function () use (
            $block,
            $actor,
            $validated,
            $sessionId,
            $startsAt
        ) {
            $lockedBlock = HostelBlock::query()
                ->lockForUpdate()
                ->findOrFail($block->id);

            $now = now()->utc();

            if ($startsAt !== null && $startsAt->lte($now)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Choose a future start time or leave it blank to close now.',
                ]);
            }

            $openClosure = HostelBlockClosure::query()
                ->where('hostel_block_id', $lockedBlock->id)
                ->where('hostel_academic_session_id', $sessionId)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first(['id']);

            if ($openClosure !== null) {
                throw ValidationException::withMessages([
                    'closure' => 'This block already has a closure for the selected semester.',
                ]);
            }

            // Prevent immediate closure when residents or active holds remain.
            if ($startsAt === null) {
                $hasActiveReservations = HostelReservation::query()
                    ->where('hostel_academic_session_id', $sessionId)
                    ->whereHas('bed.room', function ($query) use ($lockedBlock) {
                        $query->where('hostel_block_id', $lockedBlock->id);
                    })
                    ->where(function ($query) use ($now) {
                        $query->where('status', 'confirmed')
                            ->orWhere(function ($query) use ($now) {
                                $query->where('status', 'held')
                                    ->where('hold_expires_at', '>', $now);
                            });
                    })
                    ->exists();

                if ($hasActiveReservations) {
                    throw ValidationException::withMessages([
                        'closure' => 'This block still has residents or active holds. Relocate or release them before closing immediately. You can schedule a future closure instead.',
                    ]);
                }
            }

            HostelBlockClosure::create([
                'hostel_block_id' => $lockedBlock->id,
                'hostel_academic_session_id' => $sessionId,
                'starts_at' => $startsAt ?? $now,
                'reason' => $validated['reason'],
                'created_by' => $actor->id,
            ]);
        }, 3);

        return redirect()
            ->route('admin.hostel.block-eligibility.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),
                'type' => 'success',
                'message' => $startsAt !== null
                    ? 'Block closure successfully scheduled for the selected semester.'
                    : 'Block successfully closed for the selected semester.',
            ]);
    }

    public function reopenBlock(Request $request, HostelBlock $block, HostelBlockClosure $closure): RedirectResponse
    {
        $actor = $this->localPreviewActor($request);
        $validated = $request->validate([
            'session' => ['required', 'integer', 'exists:hostel_academic_sessions,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        $sessionId = (int) $validated['session'];

        DB::transaction(function () use ($block, $closure, $actor, $validated, $sessionId) {
            HostelBlock::query()->lockForUpdate()->findOrFail($block->id);

            $lockedClosure = HostelBlockClosure::query()
                ->where('hostel_block_id', $block->id)
                ->where('hostel_academic_session_id', $sessionId)
                ->lockForUpdate()
                ->findOrFail($closure->id);

            if ($lockedClosure->ended_at !== null) {
                throw ValidationException::withMessages([
                    'closure' => 'This closure has already ended. Refresh the page.',
                ]);
            }

            $lockedClosure->update([
                'ended_at' => now()->utc(),
                'ended_by' => $actor->id,
                'end_reason' => $validated['reason'],
            ]);
        }, 3);
    
        return redirect()
            ->route('admin.hostel.block-eligibility.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),
                'type' => 'success',
                'message' => 'Block closure successfully ended for the selected semester.',
            ]);
    }

    private function localPreviewActor(Request $request): User
    {
        // Temporary local preview only.
        // Replace this with real authentication and authorisation later.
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
            'Availability editing is only enabled for the local preview.'
        );

        $actor = User::query()
            ->where('email', 'hostel-demo-admin@example.invalid')
            ->first();

        abort_unless(
            $actor !== null,
            403,
            'The demo hostel administrator record is missing.'
        );

        return $actor;
    }
}