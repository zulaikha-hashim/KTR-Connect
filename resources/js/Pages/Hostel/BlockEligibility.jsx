import { Head, router, useForm } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import BlockClosurePanel from '../../Components/Hostel/BlockClosurePanel';

const profile = {
  name: 'Admin Interface Preview',
  description: 'Local development',
};

function genderLabel(value) {
  if (value === 'male') return 'Male';
  if (value === 'female') return 'Female';

  return 'Not configured';
}

function BlockRow({ block, sessionId }) {
  const form = useForm({
    session: sessionId,
    designated_gender: block.designated_gender,
    original_gender: block.designated_gender,
  });

  const hasChanges =
    form.data.designated_gender !== block.designated_gender;

  const errorId = `block-${block.id}-error`;

  function submit(event) {
    event.preventDefault();

    if (!hasChanges || form.processing) return;

    form.patch(
      `/admin/hostel/blocks/${block.id}/eligibility`,
      {
        preserveScroll: true,
      }
    );
  }

  return (
    <tr className="border-t border-slate-100 align-top">
      <td className="px-5 py-5">
        <p className="font-semibold text-slate-900">
          {block.code}
        </p>
        <p className="mt-1 text-sm text-slate-600">
          {block.name}
        </p>
      </td>

      <td className="px-5 py-5">
        {block.room_count}
      </td>

      <td className="px-5 py-5">
        {block.bed_count}
      </td>

      <td className="px-5 py-5">
        <span className="inline-flex rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-sm font-medium text-slate-700">
          {genderLabel(block.designated_gender)}
        </span>
      </td>

      <td className="px-5 py-5">
        <form onSubmit={submit}>
          <div className="flex flex-wrap items-center gap-3">
            <select
              aria-label={`Designated gender for ${block.code}`}
              aria-invalid={
                form.errors.designated_gender ? true : undefined
              }
              aria-describedby={
                form.errors.designated_gender ? errorId : undefined
              }
              className="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#7A1C2D]"
              value={form.data.designated_gender}
              onChange={(event) => {
                form.setData(
                  'designated_gender',
                  event.target.value
                );

                form.clearErrors();
              }}
              disabled={form.processing}
              required
            >
              <option value="male">Male</option>
              <option value="female">Female</option>
            </select>

            <button
              type="submit"
              disabled={!hasChanges || form.processing}
              className="rounded-lg bg-[#7A1C2D] px-4 py-2 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
            >
              {form.processing ? 'Saving...' : 'Save'}
            </button>
          </div>

          {Object.keys(form.errors).length > 0 && (
            <div
              id={errorId}
              className="mt-3 max-w-md rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800"
              role="alert"
            >
              {Object.entries(form.errors).map(
                ([field, message]) => (
                  <p key={field}>{message}</p>
                )
              )}
            </div>
          )}
        </form>
      </td>
    </tr>
  );
}

export default function BlockEligibility({
  blocks = [],
  closureRooms = [],
  academicSessions = [],
  selectedSessionId = null,
}) {

  const selectedSession = academicSessions.find(
    (session) => String(session.id) === String(selectedSessionId)
  );

  return (
    <AppLayout
      profile={profile}
      sessionLabel={selectedSession?.name ?? 'Block settings'}
    >
      <Head title="Block Eligibility" />

      <div className="space-y-6 py-6">
        <div>
          <p className="text-sm font-semibold uppercase tracking-wide text-[#7A1C2D]">
            Hostel Management
          </p>

          <h1 className="mt-2 font-display-lg text-display-lg-mobile tracking-tight text-on-surface sm:text-display-lg">
            Configure Block Designation
          </h1>

          <p className="mt-2 text-slate-600">
            Set the designated gender for each accommodation block by semester.
          </p>
        </div>

        <div className="rounded-xl border border-slate-200 bg-white p-5">
          <label htmlFor="eligibility-session" className="block text-sm font-semibold text-slate-800">
            Academic session
          </label>
          <select
            id="eligibility-session"
            className="mt-2 w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
            value={selectedSessionId ?? ''}
            disabled={academicSessions.length === 0}
            onChange={(event) => router.get('/admin/hostel/block-eligibility', {
              session: event.target.value,
            }, { preserveScroll: true })}
          >
            {academicSessions.length === 0 && (
              <option value="">No academic sessions available</option>
            )}
            {academicSessions.map((session) => (
              <option key={session.id} value={session.id}>{session.name}</option>
            ))}
          </select>
        </div>

        <div className="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
          Local administrator preview. This setting applies to the selected
          semester. The block’s default designation is used until a semester
          setting is saved. Confirmed reservations or unexpired holds in the
          selected semester prevent a change.
        </div>

        <section className="overflow-hidden rounded-xl border border-slate-200 bg-white">
          <div className="border-b border-slate-200 p-5">
            <h2 className="text-xl font-semibold text-slate-900">
              Accommodation blocks
            </h2>

            <p className="mt-1 text-sm text-slate-600">
              Select a different gender and save the block.
              Room and bed counts reflect the inventory currently
              recorded in the database.
            </p>
          </div>

          <div className="overflow-x-auto">
            <table className="w-full min-w-[800px] text-left text-sm">
              <thead className="bg-slate-50 text-slate-600">
                <tr>
                  <th className="px-5 py-3">Block</th>
                  <th className="px-5 py-3">Rooms</th>
                  <th className="px-5 py-3">Beds</th>
                  <th className="px-5 py-3">
                    Current designated gender
                  </th>
                  <th className="px-5 py-3">
                    Change designated gender
                  </th>
                </tr>
              </thead>

              <tbody>
                {selectedSessionId !== null && blocks.map((block) => (
                  <BlockRow
                    key={`${selectedSessionId}-${block.id}-${block.designated_gender}`}
                    block={block}
                    sessionId={selectedSessionId}
                  />
                ))}

                {(selectedSessionId === null || blocks.length === 0) && (
                  <tr>
                    <td
                      colSpan="5"
                      className="px-5 py-10 text-center text-slate-500"
                    >
                      {selectedSessionId === null
                        ? 'An academic session is required to edit eligibility.'
                        : 'No accommodation blocks have been recorded.'}
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
     
        {selectedSessionId !== null && blocks.length > 0 && (
          <BlockClosurePanel
            key={selectedSessionId}
            blocks={blocks}
            rooms={closureRooms}
            sessionId={selectedSessionId}
          />
        )}

        <div className="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-600">
          Saved changes determine which block’s beds match a
          student’s imported gender in Allocation Simulation.
          Existing room details and inventory filters also read
          the designation for their selected semester.
        </div>
      </div>
    </AppLayout>
  );
}