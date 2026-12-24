
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

const fieldClass =
  'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm';

const statusStyles = {
  open: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
  scheduled: 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
  closed: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
};

function formatDate(date) {
  if (!date) return '';

  return new Date(date).toLocaleString('en-MY', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Kuala_Lumpur',
  });
}

export default function BlockClosurePanel({
  blocks = [],
  rooms = [],
  sessionId,
}) {
  const [editingBlockId, setEditingBlockId] = useState(null);

  const form = useForm({
    session: sessionId,
    reason: '',
    starts_at: '',
  });

  const managedBlocks = blocks.map((block) => {
    const blockRooms = rooms.filter(
      (room) => String(room.block.id) === String(block.id)
    );

    const closure =
      block.closure ?? blockRooms[0]?.block_closure ?? null;

    const affected = blockRooms.flatMap((room) =>
      room.beds
        .filter((bed) => bed.reservation)
        .map((bed) => ({
          ...bed,
          roomNumber: room.room_number,
        }))
    );

    const status = !closure
      ? 'open'
      : closure.active
        ? 'closed'
        : 'scheduled';

    return {
      ...block,
      closure,
      affected,
      status,
    };
  });

  const counts = {
    open: managedBlocks.filter((block) => block.status === 'open').length,
    scheduled: managedBlocks.filter((block) => block.status === 'scheduled').length,
    closed: managedBlocks.filter((block) => block.status === 'closed').length,
  };

  const selectedBlock = managedBlocks.find(
    (block) => String(block.id) === String(editingBlockId)
  );

  function openAction(block) {
    setEditingBlockId(String(block.id));
    form.reset('reason', 'starts_at');
    form.clearErrors();
  }

  function closeAction() {
    setEditingBlockId(null);
    form.reset('reason', 'starts_at');
    form.clearErrors();
  }

  function submit(event) {
    event.preventDefault();

    if (!selectedBlock || form.processing) return;

    const url = `/admin/hostel/blocks/${selectedBlock.id}/closures`;

    const options = {
      preserveScroll: true,
      onSuccess: () => {
        setEditingBlockId(null);
        form.reset('reason', 'starts_at');
      },
    };

    if (selectedBlock.closure) {
      form.patch(
        `${url}/${selectedBlock.closure.id}/reopen`,
        options
      );
    } else {
      form.post(url, options);
    }
  }

  return (
    <section className="mb-6 overflow-hidden rounded-xl border border-slate-200 bg-white">

      <div className="border-b border-slate-200 p-5">
        <h2 className="text-xl font-semibold text-slate-900">
          Block Closure Management
        </h2>

        <p className="mt-1 text-sm text-slate-600">
          Monitor accommodation block statuses and manage scheduled
          or ongoing closures for the selected semester.
        </p>
      </div>

      <div className="grid grid-cols-1 gap-3 border-b border-slate-200 p-5 sm:grid-cols-3">

        {[
          {
            label: 'Open Blocks',
            value: counts.open,
            color: 'text-emerald-700',
          },
          {
            label: 'Scheduled Closures',
            value: counts.scheduled,
            color: 'text-amber-700',
          },
          {
            label: 'Closed Blocks',
            value: counts.closed,
            color: 'text-rose-700',
          },
        ].map((item) => (
          <div
            key={item.label}
            className="rounded-lg border border-slate-200 bg-slate-50 p-4"
          >
            <p className="text-sm text-slate-600">
              {item.label}
            </p>

            <p className={`mt-1 text-2xl font-semibold ${item.color}`}>
              {item.value}
            </p>
          </div>
        ))}

      </div>

      <div className="p-5">
        <h3 className="mb-4 text-base font-semibold text-slate-900">
          Accommodation Blocks
        </h3>

        <div className="space-y-3">

          {managedBlocks.map((block) => (
            <div
              key={block.id}
              className="rounded-lg border border-slate-200 p-4"
            >
              <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">

                <div>
                  <p className="font-semibold text-slate-900">
                    {block.code}
                  </p>

                  <p className="text-sm text-slate-600">
                    {block.name}
                  </p>

                  <p className="mt-1 text-xs text-slate-500">
                    {block.affected.length} current residents / active holds
                  </p>
                </div>

                <div className="flex flex-wrap items-center gap-3">

                  <span
                    className={`rounded-full px-3 py-1 text-xs font-semibold ${statusStyles[block.status]}`}
                  >
                    {block.status === 'open'
                      ? 'Open'
                      : block.status === 'scheduled'
                        ? 'Scheduled'
                        : 'Closed'}
                  </span>

                  <button
                    type="button"
                    disabled={form.processing}
                    onClick={() => openAction(block)}
                    className="rounded-lg border border-[#7A1C2D] px-3 py-2 text-sm font-medium text-[#7A1C2D] hover:bg-rose-50 disabled:opacity-50"
                  >
                    {block.status === 'open'
                      ? 'Schedule Closure'
                      : block.status === 'scheduled'
                        ? 'Cancel Schedule'
                        : 'Reopen Block'}
                  </button>

                </div>
              </div>

              {block.closure && (
                <div className="mt-3 rounded-lg bg-slate-50 p-3 text-sm">

                  <p className="text-slate-700">
                    <span className="font-medium">
                      {block.status === 'scheduled'
                        ? 'Scheduled start: '
                        : 'Closed since: '}
                    </span>
                    {formatDate(block.closure.starts_at)} MYT
                  </p>

                  <p className="mt-1 text-slate-600">
                    <span className="font-medium">Reason: </span>
                    {block.closure.reason}
                  </p>

                </div>
              )}

              {editingBlockId === String(block.id) && (
                <div className="mt-4 border-t border-slate-200 pt-4">

                  <h4 className="font-semibold text-slate-900">
                    {block.status === 'open'
                      ? 'Schedule Block Closure'
                      : block.status === 'scheduled'
                        ? 'Cancel Scheduled Closure'
                        : 'Reopen Block'}
                  </h4>

                  <p className="mt-1 text-sm text-slate-600">
                    {block.status === 'open'
                      ? `Set a closure for ${block.code}.`
                      : block.status === 'scheduled'
                        ? `Cancel the scheduled closure for ${block.code}.`
                        : `End the existing closure for ${block.code}.`}
                  </p>

                  <div className="mt-3 max-w-lg">

                    <form onSubmit={submit} className="space-y-3">

                      {block.status === 'open' && (
                        <label className="block text-sm">
                          <span className="mb-1 block font-medium">
                            Start date and time (MYT, optional)
                          </span>

                          <input
                            type="datetime-local"
                            className={fieldClass}
                            value={form.data.starts_at}
                            onChange={(event) =>
                              form.setData('starts_at', event.target.value)
                            }
                          />

                          <span className="mt-1 block text-xs text-slate-500">
                            Leave blank to close the block immediately.
                          </span>
                        </label>
                      )}

                      <label className="block text-sm">
                        <span className="mb-1 block font-medium">
                          {block.status === 'open'
                            ? 'Reason for closure'
                            : block.status === 'scheduled'
                              ? 'Reason for cancellation'
                              : 'Reason for reopening'}
                        </span>

                        <textarea
                          required
                          minLength={3}
                          maxLength={1000}
                          rows={3}
                          className={fieldClass}
                          value={form.data.reason}
                          onChange={(event) =>
                            form.setData('reason', event.target.value)
                          }
                        />
                      </label>

                      {block.affected.length > 0 && (
                        <div className="rounded-lg border border-amber-200 bg-amber-50 p-3">

                          <p className="text-sm font-semibold text-amber-900">
                            Existing residents and active holds
                          </p>

                          <ul className="mt-2 space-y-1 text-sm text-amber-900">
                            {block.affected.map((bed) => (
                              <li key={bed.id}>
                                {bed.reservation.student_name ?? 'Unknown resident'}
                                {' · '}
                                {bed.roomNumber}
                                {' · Bed '}
                                {bed.label}
                                {bed.reservation.status === 'held' &&
                                  ' (active hold)'}
                              </li>
                            ))}
                          </ul>

                        </div>
                      )}

                      {Object.keys(form.errors).length > 0 && (
                        <ul
                          role="alert"
                          className="text-sm text-red-700"
                        >
                          {Object.entries(form.errors).map(([field, message]) => (
                            <li key={field}>{message}</li>
                          ))}
                        </ul>
                      )}

                      <div className="flex flex-wrap gap-2">

                        <button
                          type="submit"
                          disabled={form.processing}
                          className="rounded-lg bg-[#7A1C2D] px-4 py-2 text-sm font-semibold text-white hover:bg-[#651725] disabled:opacity-50"
                        >
                          {form.processing
                            ? 'Processing...'
                            : block.status === 'open'
                              ? form.data.starts_at
                                ? 'Schedule Closure'
                                : 'Close Block Now'
                              : block.status === 'scheduled'
                                ? 'Confirm Cancellation'
                                : 'Confirm Reopening'}
                        </button>

                        <button
                          type="button"
                          disabled={form.processing}
                          onClick={closeAction}
                          className="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                        >
                          Cancel
                        </button>

                      </div>

                    </form>
                  </div>
                </div>
              )}

            </div>
          ))}

          {managedBlocks.length === 0 && (
            <p className="rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
              No accommodation blocks are available for this session.
            </p>
          )}

        </div>
      </div>

      <div className="border-t border-slate-200 bg-slate-50 px-5 py-3">
        <p className="text-xs text-slate-600">
          Scheduled closures prevent new allocations immediately.
          Existing residents and active holds remain visible.
          Reopening a block restores its eligibility for new allocations,
          subject to other availability restrictions.
        </p>
      </div>

    </section>
  );
}
