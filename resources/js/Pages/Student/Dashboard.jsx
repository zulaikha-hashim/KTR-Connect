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
    <AppLayout>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">{studentName ? `Welcome, ${studentName}` : 'Kolej Tun Razak · UTM'}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">Student dashboard</h1>
          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">
            Explore upcoming approved activities and find registration information.
          </p>
        </header>

        <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
          <div className="mb-5">
            <h2 className="text-xl font-bold text-on-surface">Upcoming activities</h2>
            <p className="mt-1 text-sm text-secondary">Approved events and programmes open to students.</p>
          </div>

          {activities.length ? (
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {activities.map((activity) => (
                <article className="flex flex-col rounded-xl border border-surface-container p-5" key={activity.id}>
                  <div className="flex items-start justify-between gap-3">
                    <h3 className="font-bold text-on-surface">{activity.activity_name}</h3>
                    <span className="material-symbols-outlined rounded-lg bg-primary p-2 text-on-primary" aria-hidden="true">event_available</span>
                  </div>
                  <p className="mt-2 text-sm text-on-surface-variant">{activity.organization || 'Kolej Tun Razak'}</p>
                  <dl className="mt-4 space-y-2 text-sm">
                    <div className="flex gap-2">
                      <dt className="font-medium text-secondary">When</dt>
                      <dd className="text-on-surface-variant">{formatActivityDate(activity.start_at)}</dd>
                    </div>
                    {activity.venue && (
                      <div className="flex gap-2">
                        <dt className="font-medium text-secondary">Where</dt>
                        <dd className="text-on-surface-variant">{activity.venue}</dd>
                      </div>
                    )}
                    {activity.merit_tier && (
                      <div className="flex gap-2">
                        <dt className="font-medium text-secondary">Merit</dt>
                        <dd className="text-on-surface-variant">{activity.merit_tier}</dd>
                      </div>
                    )}
                  </dl>
                  {activity.merit_notes && <p className="mt-3 text-xs text-secondary">{activity.merit_notes}</p>}
                  {activity.google_sheet_url && (
                    <a
                      className="mt-auto inline-flex items-center gap-2 pt-5 text-sm font-semibold text-primary hover:underline"
                      href={activity.google_sheet_url}
                      rel="noreferrer"
                      target="_blank"
                    >
                      Registration information
                      <span className="material-symbols-outlined text-base" aria-hidden="true">open_in_new</span>
                    </a>
                  )}
                </article>
              ))}
            </div>
          ) : (
            <div className="rounded-xl bg-surface-container-low px-4 py-10 text-center">
              <span className="material-symbols-outlined text-3xl text-secondary" aria-hidden="true">event_busy</span>
              <p className="mt-2 font-semibold text-on-surface">No upcoming activities yet</p>
              <p className="mt-1 text-sm text-secondary">Approved activities will appear here when available.</p>
            </div>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
