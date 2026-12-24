import { Head, router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

const cardClass = 'rounded-xl border border-slate-200 bg-white p-5';

export default function MyRoom({
  isDemoPreview,
  studentName,
  sessions,
  selectedSession,
  assignment,
}) {
  const profile = {
    name: studentName,
    description: isDemoPreview ? 'Local development' : 'Student resident',
  };

  function changeSession(event) {
    router.get('/student/hostel/my-room', { session: event.target.value });
  }

  const roomDetails = assignment ? [
    ['Block', assignment.block],
    ['Room', assignment.roomNumber],
    ['Bed', assignment.bed],
    ['Floor', assignment.floor],
    ['Wing', assignment.wing],
    ['Floor area', assignment.floorArea === null ? null : `${assignment.floorArea} m²`],
    ['Ceiling height', assignment.ceilingHeight === null ? null : `${assignment.ceilingHeight} m`],
    ['Reservation reference', assignment.reference],
  ] : [];

  return (
    <AppLayout profile={profile} sessionLabel={selectedSession?.name ?? 'No academic session'}>
      <Head title="MyRoom" />

      <div className="mx-auto max-w-5xl space-y-5 py-6">
        <h1 className="font-display-lg text-display-lg-mobile text-on-surface sm:text-display-lg">
          MyRoom
        </h1>

        {isDemoPreview && (
          <p className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
            Local preview for SIM9001 · Demo Student
          </p>
        )}

        <label className={`${cardClass} block`}>
          <span className="block text-sm font-medium">Academic session</span>
          <select
            className="mt-2 w-full max-w-md rounded-lg border border-slate-300 bg-white px-3 py-2"
            value={selectedSession?.id ?? ''}
            onChange={changeSession}
            disabled={sessions.length === 0}
          >
            {sessions.length === 0 && <option value="">No academic sessions available</option>}
            {sessions.map((session) => (
              <option key={session.id} value={session.id}>{session.name}</option>
            ))}
          </select>
        </label>

        {assignment ? (
          <>
            <section className={cardClass}>
              <h2 className="text-lg font-semibold">Confirmed placement</h2>

              <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                {roomDetails.map(([label, value]) => (
                  <div key={label}>
                    <dt className="text-sm text-slate-600">{label}</dt>
                    <dd className="break-words font-medium">{value ?? 'Not provided'}</dd>
                  </div>
                ))}
              </dl>

              <h3 className="mt-5 font-semibold">Recorded amenities</h3>
              <p className="mt-1 text-sm text-slate-600">
                {assignment.amenities.join(', ') || 'No amenities recorded.'}
              </p>
            </section>

            <section className={cardClass}>
              <h2 className="text-lg font-semibold">Roommates</h2>

              {assignment.roommates.length === 0 ? (
                <p className="mt-2 text-sm text-slate-600">No roommate assigned yet.</p>
              ) : (
                <ul className="mt-3 divide-y divide-slate-200">
                  {assignment.roommates.map((roommate) => (
                    <li key={roommate.bed} className="py-2">
                      <p className="font-medium">{roommate.name}</p>
                      <p className="text-sm text-slate-600">
                        Bed {roommate.bed} · {roommate.matricNumber ?? 'Matric number unavailable'} ·{' '}
                        {roommate.faculty ?? 'Faculty unavailable'}
                      </p>
                    </li>
                  ))}
                </ul>
              )}
            </section>
          </>
        ) : (
          <p className={cardClass}>No confirmed placement yet for this academic session.</p>
        )}
      </div>
    </AppLayout>
  );
}