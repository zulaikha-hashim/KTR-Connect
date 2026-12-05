import AppLayout from '../../Components/AppLayout';

export default function StudentMerit({ participations = [], totalMerit = 0, activityCount = 0, studentName = null }) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">{studentName ? `Welcome, ${studentName}` : 'Kolej Tun Razak · UTM'}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">My merit</h1>
          <p className="mt-2 text-sm text-on-primary/80">Merit records linked to your sign-in email.</p>
        </header>

        <section className="grid gap-4 sm:grid-cols-2" aria-label="Merit summary">
          <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm">
            <p className="text-sm font-medium text-secondary">Total merit points</p>
            <p className="mt-3 text-3xl font-bold text-primary">{Number(totalMerit).toLocaleString()}</p>
          </article>
          <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm">
            <p className="text-sm font-medium text-secondary">Activities attended</p>
            <p className="mt-3 text-3xl font-bold text-primary">{Number(activityCount).toLocaleString()}</p>
          </article>
        </section>

        <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
          <h2 className="text-xl font-bold text-on-surface">Merit history</h2>
          {participations.length ? (
            <div className="mt-5 overflow-x-auto">
              <table className="w-full min-w-[560px] text-left text-sm">
                <thead className="border-b border-surface-container text-xs uppercase tracking-wide text-secondary">
                  <tr>
                    <th className="pb-3 pr-4 font-semibold">Activity</th>
                    <th className="pb-3 pr-4 font-semibold">Academic session</th>
                    <th className="pb-3 pr-4 font-semibold">Participation</th>
                    <th className="pb-3 text-right font-semibold">Merit points</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-surface-container">
                  {participations.map((participation) => (
                    <tr key={participation.id}>
                      <td className="py-3 pr-4 font-semibold text-on-surface">{participation.activity_application?.activity_name || 'Activity'}</td>
                      <td className="py-3 pr-4 text-on-surface-variant">{participation.academic_year} · Semester {participation.semester}</td>
                      <td className="py-3 pr-4 text-on-surface-variant">{participation.role || 'Participant'}</td>
                      <td className="py-3 text-right font-bold text-on-surface">{Number(participation.merit_allocation || 0).toLocaleString()}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <p className="mt-5 rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
              No merit records are linked to your sign-in email yet.
            </p>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
