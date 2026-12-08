import AppLayout from '../../Components/AppLayout';

const badge = status => status === 'confirmed'
  ? 'bg-green-100 text-green-800'
  : 'bg-amber-100 text-amber-900';

export default function RegisteredProgrammes({ matricNumber, registrations = [] }) {
  return <AppLayout profile={{ name: 'Student', description: 'Registered Programmes' }}>
    <div className="mx-auto max-w-6xl py-8">
      <header>
        <h1 className="text-3xl font-bold">Registered Programmes</h1>
        <p className="mt-2 text-secondary">Attend the programme in person and present your physical university ID to staff for attendance verification. No QR code is needed.</p>
      </header>
      {!matricNumber
        ? <p className="mt-6 rounded-xl bg-amber-50 p-5 text-amber-900">Your account is not linked to a matric number. If you cannot see your registrations, ask KTR staff to check your account details. Staff can still verify attendance using the matric number in the uploaded registration list.</p>
        : <p className="mt-3 text-sm text-secondary">Linked matric number: {matricNumber}</p>}
      <section className="mt-6 grid gap-4 md:grid-cols-2">
        {registrations.map(a => <article key={a.id} className="rounded-xl border border-surface-container bg-surface-container-lowest p-5">
          <h2 className="text-lg font-bold">{a.name}</h2>
          <p className="mt-2 text-sm">Role: <strong>{a.role}</strong></p>
          <span className={`mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold ${badge(a.status)}`}>{a.status}</span>
          <p className="mt-3 text-sm text-secondary">Check-in window: {a.attendance_start ? new Date(a.attendance_start).toLocaleString() : 'Not configured'} — {a.attendance_end ? new Date(a.attendance_end).toLocaleString() : 'Not configured'}</p>
          <p className="mt-4 rounded-lg bg-surface-container-low p-3 text-sm">{a.status === 'confirmed' ? 'Attendance confirmed. Any configured merit has been recorded.' : 'On arrival, show staff your physical university ID so they can confirm attendance.'}</p>
        </article>)}
      </section>
      {!registrations.length && <p className="mt-6 rounded-xl bg-surface-container-low p-6">No matched programme registrations are visible for this account. Staff can search the imported registration by matric number at the venue.</p>}
    </div>
  </AppLayout>;
}
