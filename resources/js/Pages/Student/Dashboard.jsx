import AppLayout from '../../Components/AppLayout';
import CollegeOrganizationChart from '../../Components/CollegeOrganizationChart';
import { Link } from '@inertiajs/react';

function formatActivityDate(value) {
  if (!value) return 'Date to be announced';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Date to be announced'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

export default function StudentDashboard({ activities = [], currentDuty, orgMembers, studentName = null }) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">{studentName ? `Welcome, ${studentName}` : 'Kolej Tun Razak · UTM'}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">Student dashboard</h1>
          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">Upcoming approved activities and registration information.</p>
        </header>

        <section className="flex flex-col gap-4 rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
          <div className="flex min-w-0 items-center gap-4">
            <div className="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary-fixed text-primary">
              <span aria-hidden="true" className="material-symbols-outlined">support_agent</span>
            </div>
            <div className="min-w-0">
              <h2 className="font-headline-sm font-bold text-on-surface">Fellow-In-Charge This Week</h2>
              {currentDuty ? (
                <>
                  <p className="mt-1 truncate font-semibold text-on-surface">{currentDuty.fellow.name}</p>
                  <p className="text-sm text-secondary">
                    {currentDuty.fellow.position}
                    {currentDuty.fellow.faculty_department ? ` · ${currentDuty.fellow.faculty_department}` : ''}
                  </p>
                </>
              ) : (
                <p className="mt-1 text-sm text-secondary">Fellow-in-charge information is currently unavailable for this week.</p>
              )}
            </div>
          </div>
          <Link
            className="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90"
            href="/student/duty-roster"
          >
            View duty roster
            <span aria-hidden="true" className="material-symbols-outlined text-lg">arrow_forward</span>
          </Link>
        </section>

        <section id="college-org-chart" className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
          <header className="bg-primary px-6 py-4 text-on-primary">
            <h2 className="text-xl font-bold">College Organization Chart</h2>
            <p className="mt-1 text-sm text-on-primary/80">
              See the college hierarchy and identify committee members.
            </p>
          </header>
          <div className="p-4 sm:p-6">
            <CollegeOrganizationChart members={orgMembers} />
            <a className="mt-4 inline-flex text-sm font-semibold text-primary hover:underline" href="/student/organization-chart">
              View full organization chart
            </a>
          </div>
        </section>

        <section id="activities" className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
          <h2 className="text-xl font-bold text-on-surface">Upcoming activities</h2>
          <p className="mt-1 text-sm text-secondary">Approved events and programmes open to students.</p>
          {activities.length ? (
            <div className="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {activities.map((activity) => (
                <article className="flex flex-col rounded-xl border border-surface-container p-5" key={activity.id}>
                  <h3 className="font-bold text-on-surface">{activity.activity_name}</h3>
                  <p className="mt-2 text-sm text-on-surface-variant">{activity.organization || 'Kolej Tun Razak'}</p>
                  <p className="mt-3 text-sm text-on-surface-variant">
                    {formatActivityDate(activity.start_at)}{activity.venue ? ` · ${activity.venue}` : ''}
                  </p>
                  {activity.merit_tier && <p className="mt-2 text-sm text-secondary">Merit: {activity.merit_tier}</p>}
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
              No upcoming activities yet.
            </p>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
