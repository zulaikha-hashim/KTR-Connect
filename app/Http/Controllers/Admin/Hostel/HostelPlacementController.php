<?php

namespace App\Http\Controllers\Admin\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelBed;
use App\Models\HostelBlock;
use App\Models\HostelReservation;
use App\Models\HostelStudentProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HostelPlacementController extends Controller
{
    public function move(Request $request, HostelReservation $reservation): RedirectResponse
    {
        $actor = $this->placementActor($request);

        $validated = $request->validate([
            'session' => ['required', 'integer', 'exists:hostel_academic_sessions,id'],
            'destination_bed_id' => ['required', 'integer', 'exists:hostel_beds,id'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $sessionId = (int) $validated['session'];
        $destinationId = (int) $validated['destination_bed_id'];

        if ($destinationId === (int) $reservation->hostel_bed_id) {
            throw ValidationException::withMessages([
                'destination_bed_id' => 'Choose a different bed.',
            ]);
        }

        DB::transaction(function () use ($reservation, $actor, $validated, $sessionId, $destinationId) {
            // Lock records in the same order as mock allocation.
            $profile = HostelStudentProfile::where('user_id', $reservation->user_id)
                ->lockForUpdate()
                ->first();

            User::lockForUpdate()->findOrFail($reservation->user_id);

            $beds = HostelBed::whereIn('id', [$reservation->hostel_bed_id, $destinationId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $destination = $beds->get($destinationId);

            if ($destination === null) {
                throw ValidationException::withMessages([
                    'destination_bed_id' => 'The destination bed no longer exists.',
                ]);
            }

            $block = HostelBlock::lockForUpdate()->findOrFail($destination->room->hostel_block_id);

            $block->load([
                'sessionEligibilities' => fn ($query) => $query
                    ->where('hostel_academic_session_id', $sessionId)
                    ->lockForUpdate(),
            ]);

            $current = HostelReservation::lockForUpdate()->findOrFail($reservation->id);

            if (
                $current->status !== 'confirmed'
                || (int) $current->hostel_academic_session_id !== $sessionId
                || (int) $current->hostel_bed_id !== (int) $reservation->hostel_bed_id
            ) {
                throw ValidationException::withMessages([
                    'placement' => 'This placement changed. Reopen Room Details and try again.',
                ]);
            }

            if ($profile === null || !in_array($profile->gender, ['male', 'female'], true)) {
                throw ValidationException::withMessages([
                    'placement' => 'The resident needs a student profile with a recorded gender before they can move.',
                ]);
            }

            if ($block->designatedGenderForSession($sessionId) !== $profile->gender) {
                throw ValidationException::withMessages([
                    'destination_bed_id' => 'Choose a bed in a block eligible for this resident.',
                ]);
            }

            $closure = $block->closures()
                ->where('hostel_academic_session_id', $sessionId)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first(['id']);

            $now = now()->utc();

            $restriction = $destination->restrictions()
                ->whereNull('ended_at')
                ->where('starts_at', '<=', $now)
                ->where(fn ($query) => $query->whereNull('hostel_academic_session_id')
                    ->orWhere('hostel_academic_session_id', $sessionId))
                ->lockForUpdate()
                ->first(['id']);

            if ($closure !== null || $restriction !== null) {
                throw ValidationException::withMessages([
                    'destination_bed_id' => 'This bed has a restriction or its block has a closure.',
                ]);
            }

            $booking = $destination->reservations()
                ->where('hostel_academic_session_id', $sessionId)
                ->whereIn('status', ['held', 'confirmed'])
                ->lockForUpdate()
                ->first();

            if ($booking?->status === 'held' && $booking->hold_expires_at->lte($now)) {
                $booking->update(['status' => 'expired']);
            } elseif ($booking !== null) {
                throw ValidationException::withMessages([
                    'destination_bed_id' => 'This bed is already occupied or held for the selected semester.',
                ]);
            }

            // Release the old placement and create the new one in one transaction.
            $current->update([
                'status' => 'released',
                'released_at' => $now,
                'placement_changed_by' => $actor->id,
                'placement_change_reason' => $validated['reason'],
            ]);

            $newPlacement = HostelReservation::create([
                'reference' => 'MOV-' . Str::uuid(),
                'user_id' => $current->user_id,
                'hostel_bed_id' => $destination->id,
                'hostel_academic_session_id' => $sessionId,
                'status' => 'confirmed',
                'hold_started_at' => $now,
                'hold_expires_at' => $now,
                'confirmed_at' => $now,
            ]);

            $current->update(['moved_to_reservation_id' => $newPlacement->id]);
        }, 3);

        return redirect()
            ->route('admin.hostel.rooms.index', [
                'session' => $sessionId,
            ])
            ->with('toast', [
                'id' => (string) Str::uuid(),
                'type' => 'success',
                'message' => 'Resident successfully moved to the selected bed.',
            ]
        );
    }

    public function release(Request $request, HostelReservation $reservation): RedirectResponse
    {
    $actor = $this->placementActor($request);

    $validated = $request->validate([
        'session' => ['required', 'integer', 'exists:hostel_academic_sessions,id'],
        'reason' => ['required', 'string', 'min:3', 'max:1000'],
    ]);

    $sessionId = (int) $validated['session'];

    DB::transaction(function () use ($reservation, $actor, $validated, $sessionId) {
        User::lockForUpdate()->findOrFail($reservation->user_id);
        HostelBed::lockForUpdate()->findOrFail($reservation->hostel_bed_id);

        $current = HostelReservation::lockForUpdate()->findOrFail($reservation->id);

        if (
            $current->status !== 'confirmed'
            || (int) $current->hostel_academic_session_id !== $sessionId
            || (int) $current->hostel_bed_id !== (int) $reservation->hostel_bed_id
        ) {
            throw ValidationException::withMessages([
                'placement' => 'This placement changed. Reopen Room Details and try again.',
            ]);
        }

        $current->update([
            'status' => 'released',
            'released_at' => now()->utc(),
            'placement_changed_by' => $actor->id,
            'placement_change_reason' => $validated['reason'],
        ]);
    }, 3);

    return redirect()
        ->route('admin.hostel.rooms.index', [
            'session' => $sessionId,
        ])
        ->with('toast', [
            'id' => (string) Str::uuid(),
            'type' => 'success',
            'message' => 'Resident placement successfully released.',
        ]);
    }

    private function placementActor(Request $request): User
    {
        abort_unless(
            app()->environment('local')
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            && in_array($request->getHost(), ['127.0.0.1', 'localhost', '::1', '[::1]'], true),
            403,
            'Placement editing is only enabled for the local preview.'
        );

        $actor = User::where('email', 'hostel-demo-admin@example.invalid')->first();
        abort_unless($actor, 403, 'The demo hostel administrator record is missing.');

        return $actor;
    }
}