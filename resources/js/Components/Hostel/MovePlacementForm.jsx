import { useForm } from '@inertiajs/react';
import { useState } from 'react';

const fieldClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2';
const buttonClass = 'rounded-lg bg-[#7A1C2D] px-3 py-2 font-semibold text-white disabled:opacity-50';

function roomCode(value) {
  return value.toLowerCase().replace(/[^a-z0-9]/g, '');
}

export default function MovePlacementForm({ reservation, rooms, sessionId, onMoved }) {
  const [search, setSearch] = useState('');
  const [selectedRoomId, setSelectedRoomId] = useState(null);
  const [roomConfirmed, setRoomConfirmed] = useState(false);
  const form = useForm({ session: sessionId, destination_bed_id: '', reason: '' });

  if (!['male', 'female'].includes(reservation.student_gender)) {
    return <p className="mt-3 text-sm text-slate-600">A recorded student gender is required to move this resident.</p>;
  }

  const eligibleRooms = rooms
    .filter((room) => !room.block_closure && room.block.residential_zone === reservation.student_gender)
    .map((room) => ({
      ...room,
      beds: room.beds.filter((bed) => bed.availability_status === 'available'),
    }))
    .filter((room) => room.beds.length > 0);

  const query = roomCode(search);
  const selectedRoom = eligibleRooms.find((room) => room.id === selectedRoomId);
  const suggestions = [
    ...eligibleRooms.filter((room) => roomCode(room.room_number).startsWith(query)),
    ...eligibleRooms.filter((room) => {
      const code = roomCode(room.room_number);
      return code.includes(query) && !code.startsWith(query);
    }),
  ].slice(0, 5);

  function changeSearch(event) {
    setSearch(event.target.value);
    setSelectedRoomId(null);
    setRoomConfirmed(false);
    form.setData('destination_bed_id', '');
    form.clearErrors('destination_bed_id');
  }

  function move(event) {
    event.preventDefault();
    if (!roomConfirmed || !selectedRoom || !form.data.destination_bed_id || form.processing) return;

    form.patch(`/admin/hostel/reservations/${reservation.id}/move`, {
      preserveScroll: true,
      onSuccess: onMoved,
    });
  }

  return (
    <details className="mt-4 rounded-lg border border-slate-200 p-3 text-sm">
      <summary className="cursor-pointer font-semibold">Move resident</summary>

      {eligibleRooms.length === 0 ? (
        <p className="mt-2 text-slate-600">No eligible rooms have available beds this semester.</p>
      ) : (
        <form className="mt-3 space-y-3" onSubmit={move}>
          <label className="block space-y-1">
            <span>Find a room</span>
            <input
              type="search"
              className={fieldClass}
              placeholder="e.g. K11-04"
              value={search}
              onChange={changeSearch}
              disabled={form.processing}
            />
          </label>

          {query && !selectedRoom && (
            suggestions.length ? (
              <ul aria-label="Matching rooms" className="space-y-1">
                {suggestions.map((room) => (
                  <li key={room.id}>
                    <button
                      type="button"
                      className="w-full rounded-lg border border-slate-200 px-3 py-2 text-left hover:bg-slate-100"
                      onClick={() => {
                        setSearch(room.room_number);
                        setSelectedRoomId(room.id);
                      }}
                    >
                      <span className="font-medium">{room.room_number}</span>
                      <span className="ml-2 text-slate-600">
                        {room.beds.length} available
                      </span>
                    </button>
                  </li>
                ))}
              </ul>
            ) : (
              <p role="status" className="text-slate-600">
                No eligible rooms match this search.
              </p>
            )
          )}

          {selectedRoom && !roomConfirmed && (
            <button type="button" className={buttonClass} onClick={() => setRoomConfirmed(true)}>
              Confirm room
            </button>
          )}

          {selectedRoom && roomConfirmed && (
            <>
              <label className="block space-y-1">
                <span>Choose a bed in {selectedRoom.room_number}</span>
                <select
                  className={fieldClass}
                  value={form.data.destination_bed_id}
                  onChange={(event) => form.setData('destination_bed_id', event.target.value)}
                  disabled={form.processing}
                  required
                >
                  <option value="">Select a bed</option>
                  {selectedRoom.beds.map((bed) => (
                    <option key={bed.id} value={bed.id}>Bed {bed.label}</option>
                  ))}
                </select>
              </label>

              <label className="block space-y-1">
                <span>Reason for moving</span>
                <textarea
                  className={fieldClass}
                  value={form.data.reason}
                  onChange={(event) => form.setData('reason', event.target.value)}
                  minLength={3}
                  maxLength={1000}
                  disabled={form.processing}
                  required
                />
              </label>

              <button
                type="submit"
                className={buttonClass}
                disabled={form.processing || !form.data.destination_bed_id}
              >
                {form.processing ? 'Moving…' : 'Confirm move'}
              </button>
            </>
          )}

          {Object.keys(form.errors).length > 0 && (
            <ul role="alert" className="space-y-1 text-red-700">
              {Object.entries(form.errors).map(([field, message]) => <li key={field}>{message}</li>)}
            </ul>
          )}
        </form>
      )}
    </details>
  );
}