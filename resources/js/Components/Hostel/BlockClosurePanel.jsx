import { useForm } from '@inertiajs/react';
import { useState } from 'react';

const fieldClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';

export default function BlockClosurePanel({ blocks, rooms, sessionId }) {
  const [blockId, setBlockId] = useState('');
  const form = useForm({ session: sessionId, reason: '', starts_at: '' });
  const block = blocks.find((item) => String(item.id) === blockId);
  const blockRooms = rooms.filter((room) => String(room.block.id) === blockId);
  const closure = blockRooms[0]?.block_closure;
  const affected = blockRooms.flatMap((room) => room.beds
    .filter((bed) => bed.reservation)
    .map((bed) => ({ ...bed, roomNumber: room.room_number })));
  const reopenLabel = closure?.active ? 'Reopen block' : 'Cancel scheduled closure';
  const dateLabel = closure
    ? new Date(closure.starts_at).toLocaleString('en-MY', {
      dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Kuala_Lumpur',
    })
    : '';

  function submit(event) {
    event.preventDefault();
    if (!block || form.processing) return;

    const url = `/admin/hostel/blocks/${block.id}/closures`;
    const options = {
      preserveScroll: true,
      onSuccess: () => form.reset('reason', 'starts_at'),
    };

    if (closure) {
      form.patch(`${url}/${closure.id}/reopen`, options);
    } else {
      form.post(url, options);
    }
  }

  return (
    <details className="mb-6 rounded-xl border border-slate-200 bg-white p-4">
      <summary className="cursor-pointer font-semibold text-slate-900">Manage block closures</summary>
      <p className="my-3 text-sm text-slate-600">
        Closures apply to the selected semester. Scheduling a closure immediately stops new
        allocations for that semester. Existing residents and holds remain visible.
      </p>

      <label className="block max-w-sm text-sm">
        <span className="mb-1 block">Block</span>
        <select
          className={fieldClass}
          value={blockId}
          disabled={form.processing}
          onChange={(event) => {
            setBlockId(event.target.value);
            form.reset('reason', 'starts_at');
            form.clearErrors();
          }}
        >
          <option value="">Select a block</option>
          {blocks.map((item) => <option value={item.id} key={item.id}>{item.name}</option>)}
        </select>
      </label>

      {block && (
        <>
          <p className="mt-4 text-sm font-semibold">
            {closure ? `${closure.active ? 'Closed' : 'Scheduled'} · ${dateLabel} MYT` : 'No block closure'}
          </p>
          {closure && <p className="mt-1 text-sm text-slate-700">{closure.reason}</p>}
          <h3 className="mt-4 text-sm font-semibold">Affected residents and active holds</h3>
          {affected.length === 0 ? (
            <p className="mt-1 text-sm text-slate-600">No residents or active holds in this block this semester.</p>
          ) : (
            <ul className="mt-1 list-inside list-disc text-sm text-slate-700">
              {affected.map((bed) => (
                <li key={bed.id}>
                  {bed.reservation.student_name ?? 'Unknown resident'} · {bed.roomNumber} · Bed {bed.label}
                  {bed.reservation.status === 'held' && ' (active hold)'}
                </li>
              ))}
            </ul>
          )}

          <form className="mt-4 max-w-md space-y-3" onSubmit={submit}>
            {!closure && (
              <label className="block text-sm">
                <span className="mb-1 block">Start date and time (MYT, optional)</span>
                <input
                  type="datetime-local"
                  className={fieldClass}
                  value={form.data.starts_at}
                  onChange={(event) => form.setData('starts_at', event.target.value)}
                />
                <span className="mt-1 block text-slate-600">Leave blank to close now.</span>
              </label>
            )}
            <label className="block text-sm">
              <span className="mb-1 block">{closure ? 'Reason for ending closure' : 'Reason for closure'}</span>
              <textarea
                required
                minLength={3}
                maxLength={1000}
                className={fieldClass}
                value={form.data.reason}
                onChange={(event) => form.setData('reason', event.target.value)}
              />
            </label>
            {Object.keys(form.errors).length > 0 && (
              <ul role="alert" className="text-sm text-red-700">
                {Object.entries(form.errors).map(([field, message]) => <li key={field}>{message}</li>)}
              </ul>
            )}
            <button
              type="submit"
              disabled={form.processing}
              className="rounded-lg bg-[#7A1C2D] px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
            >
              {closure ? reopenLabel : form.data.starts_at ? 'Schedule closure' : 'Close block now'}
            </button>
          </form>
        </>
      )}
    </details>
  );
}
