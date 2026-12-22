import AppLayout from '../../Components/AppLayout';

function formatActivityDate(value) {
  if (!value) return 'Date to be announced';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Date to be announced'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

export default function StudentDashboard({ activities = [], studentName = null }) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">{studentName ? `Welcome, ${studentName}` : 'Kolej Tun Razak · UTM'}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">Student dashboard</h1>
          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">Activities linked to your matric number from staff-uploaded participation lists.</p>
        </header>

        <section id="activities" className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
          <h2 className="text-xl font-bold text-on-surface">My activity participation</h2>
          <p className="mt-1 text-sm text-secondary">Activities where staff recorded your matric number.</p>
          {activities.length ? (
            <div className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {activities.map((activity) => (
                <article className="flex flex-col rounded-xl border border-surface-container p-5" key={activity.id}>
                  <h3 className="font-bold text-on-surface">{activity.activity_name}</h3>
                  <p className="mt-2 text-sm text-on-surface-variant">{activity.organization || 'Kolej Tun Razak'}</p>
                  <p className="mt-3 text-sm text-on-surface-variant">
                    {activity.academic_year} · Semester {activity.semester}
                  </p>
                  <p className="mt-3 text-sm text-on-surface-variant">
                    {formatActivityDate(activity.start_at)}{activity.venue ? ` · ${activity.venue}` : ''}
                  </p>
                  {activity.participation_role && <p className="mt-2 text-sm text-secondary">Role: {activity.participation_role}</p>}
                  {activity.merit_allocation > 0 && <p className="mt-2 text-sm text-secondary">Merit earned: {activity.merit_allocation}</p>}
                  {activity.google_sheet_url && (
                    <a className="mt-auto pt-5 text-sm font-semibold text-primary hover:underline" href={activity.google_sheet_url} rel="noreferrer" target="_blank">
                      Registration information
                    </a>
                  )}
                </article>
              ))}
            </div>
          ) : (
            <p className="mt-5 rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
              No activity participation records match your matric number yet.
            </p>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
