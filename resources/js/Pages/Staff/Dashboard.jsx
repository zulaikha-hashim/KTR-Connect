import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import { formatActivityDateTime } from '../activityDateTime';

const statusDetails = {
  draft: { label: 'Draft', color: 'bg-secondary' },
  pending: { label: 'Awaiting approval', color: 'bg-primary' },
  approved: { label: 'Approved', color: 'bg-tertiary' },
  rejected: { label: 'Rejected', color: 'bg-error' },
};

function formatDate(value) {
  if (!value) return 'Date not set';

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'Date not set';

  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
}

function MetricCard({ label, value, icon, detail }) {
  return (
    <article className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="font-label-md text-label-md text-secondary">{label}</p>
          <p className="mt-3 font-display-lg text-display-lg text-on-surface">{value}</p>
          <p className="mt-1 font-body-sm text-body-sm text-secondary">{detail}</p>
        </div>
        <span className="material-symbols-outlined rounded-xl bg-primary-container p-3 text-on-primary" aria-hidden="true">
          {icon}
        </span>
      </div>
    </article>
  );
}

export default function StaffDashboard({
  metrics = {},
  applicationStatusCounts = {},
  recentApplications = { data: [], links: [] },
  topMeritStudents = [],
}) {
  const totalApplications = Number(metrics.totalApplications || 0);
  const statusRows = Object.entries(statusDetails).map(([status, detail]) => ({
    status,
    ...detail,
    count: Number(applicationStatusCounts[status] || 0),
  }));
  const largestStatusCount = Math.max(1, ...statusRows.map((row) => row.count));

  return (
    <AppLayout sessionLabel="Staff dashboard">
      <div className="mx-auto w-full max-w-7xl space-y-space-xl pb-space-xl">
        <header className="flex flex-col justify-between gap-space-lg rounded-2xl bg-primary p-space-xl text-on-primary shadow-sm sm:flex-row sm:items-center">
          <div>
            <p className="font-label-sm text-label-sm uppercase tracking-wider text-on-primary/75">
              Kolej Tun Razak · Felo operations
            </p>
            <h1 className="mt-2 font-display-lg text-display-lg">Staff dashboard</h1>
            <p className="mt-2 max-w-2xl font-body-md text-body-md text-on-primary/80">
              Overview of your activity applications and student participation records.
            </p>
          </div>
          <Link
            href="/"
            className="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-xl bg-surface-container-lowest px-space-lg font-label-lg text-label-lg text-primary transition hover:bg-primary-container sm:self-center"
          >
            <span className="material-symbols-outlined text-[20px]" aria-hidden="true">post_add</span>
            Manage activities
          </Link>
        </header>

        <section aria-label="Staff activity summary" className="grid gap-space-md sm:grid-cols-2 xl:grid-cols-4">
          <MetricCard
            label="Total applications"
            value={totalApplications}
            icon="description"
            detail="Your submitted activity proposals"
          />
          <MetricCard
            label="Awaiting approval"
            value={metrics.pendingApplications || 0}
            icon="pending_actions"
            detail="Applications under review"
          />
          <MetricCard
            label="Approved activities"
            value={metrics.approvedActivities || 0}
            icon="event_available"
            detail="Approved proposals"
          />
          <MetricCard
            label="Participation records"
            value={metrics.participationRecords || 0}
            icon="groups"
            detail="Student activity records"
          />
        </section>

        <div className="grid gap-space-lg lg:grid-cols-2">
          <section className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="mb-space-lg flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-md text-headline-md text-on-surface">Application overview</h2>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">
                  Your applications by current status
                </p>
              </div>
              <span className="rounded-full bg-surface-container px-3 py-1 font-label-sm text-label-sm text-secondary">
                {totalApplications} total
              </span>
            </div>

            <div className="space-y-space-md">
              {statusRows.map((row) => (
                <div key={row.status}>
                  <div className="mb-1.5 flex items-center justify-between gap-3">
                    <span className="font-body-md text-body-md text-on-surface">{row.label}</span>
                    <span className="font-label-md text-label-md text-on-surface">{row.count}</span>
                  </div>
                  <div
                    className="h-2.5 overflow-hidden rounded-full bg-surface-container"
                    role="progressbar"
                    aria-label={`${row.label} applications`}
                    aria-valuemin={0}
                    aria-valuemax={largestStatusCount}
                    aria-valuenow={row.count}
                  >
                    <div
                      className={`h-full rounded-full ${row.color}`}
                      style={{ width: `${(row.count / largestStatusCount) * 100}%` }}
                    />
                  </div>
                </div>
              ))}
            </div>

            <Link
              href="/"
              className="mt-space-lg inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-space-lg font-label-lg text-label-lg text-on-primary transition hover:bg-primary-container"
            >
              View and manage applications
              <span className="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
            </Link>
          </section>

          <section className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="mb-space-lg flex flex-wrap items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-md text-headline-md text-on-surface">Top resident students by merit</h2>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">
                  Combined assigned and awarded merit points
                </p>
              </div>
            </div>

            {topMeritStudents.length ? (
              <ol className="divide-y divide-surface-container">
                {topMeritStudents.map((student, index) => (
                  <li className="flex items-center justify-between gap-3 py-space-md" key={student.student_id}>
                    <div className="flex min-w-0 items-center gap-3">
                      <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary-container font-label-md text-label-md text-white">
                        {index + 1}
                      </span>
                      <div className="min-w-0">
                        <p className="truncate font-label-md text-label-md text-on-surface">{student.student_name}</p>
                        <p className="font-body-sm text-body-sm text-secondary">{student.student_id}</p>
                      </div>
                    </div>
                    <span className="shrink-0 font-label-md text-label-md text-primary">
                      {Number(student.total_merit || 0).toLocaleString()} pts
                    </span>
                  </li>
                ))}
              </ol>
            ) : (
              <p className="py-space-lg text-center font-body-sm text-body-sm text-secondary">
                No current resident students are available.
              </p>
            )}

            <Link
              href="/staff/student-merit"
              className="mt-space-lg inline-flex min-h-11 items-center gap-2 rounded-xl bg-primary px-space-lg font-label-lg text-label-lg text-on-primary transition hover:bg-primary-container"
            >
              <span className="material-symbols-outlined text-[20px]" aria-hidden="true">leaderboard</span>
              View all resident student merit
            </Link>
          </section>
        </div>

        <section className="overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest shadow-sm">
          <div className="flex flex-wrap items-center justify-between gap-3 border-b border-surface-container p-space-lg">
            <div>
              <h2 className="font-headline-md text-headline-md text-on-surface">Recent applications</h2>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">Your most recently updated proposals</p>
            </div>
            <Link href="/" className="font-label-lg text-label-lg text-primary hover:underline">
              View all
            </Link>
          </div>

          {recentApplications.data.length ? (
            <div className="divide-y divide-surface-container">
              {recentApplications.data.map((application) => {
                const status = statusDetails[application.status] || statusDetails.draft;

                return (
                  <div
                    key={application.id}
                    className="flex flex-col gap-2 px-space-lg py-space-md sm:flex-row sm:items-center sm:justify-between"
                  >
                    <div>
                      <p className="font-label-lg text-label-lg text-on-surface">
                        {application.activity_name || 'Untitled activity'}
                      </p>
                      <p className="mt-1 font-body-sm text-body-sm text-secondary">
                        {application.start_at
                          ? formatActivityDateTime(application.start_at)
                          : `Updated ${formatDate(application.created_at)}`}
                      </p>
                    </div>
                    <span className="inline-flex w-fit items-center rounded-full bg-surface-container px-3 py-1 font-label-sm text-label-sm text-on-surface-variant">
                      {status.label}
                    </span>
                  </div>
                );
              })}
            </div>
          ) : (
            <div className="px-space-lg py-space-xl text-center">
              <p className="font-label-lg text-label-lg text-on-surface">No activity applications yet</p>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">
                Create a proposal to start tracking activity applications here.
              </p>
              <Link href="/" className="mt-space-md inline-flex font-label-lg text-label-lg text-primary hover:underline">
                Create an activity application
              </Link>
            </div>
          )}
          {recentApplications.links?.length > 3 && (
            <nav aria-label="Recent applications pages" className="flex flex-wrap justify-center gap-2 border-t border-surface-container p-space-md">
              {recentApplications.links.map((link, index) => {
                const label = link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»');
                const className = `rounded-lg border px-3 py-2 text-sm ${link.active ? 'border-primary bg-primary text-on-primary' : 'border-surface-container text-primary'} ${!link.url ? 'pointer-events-none opacity-40' : ''}`;

                return link.url ? (
                  <Link
                    aria-current={link.active ? 'page' : undefined}
                    className={className}
                    href={link.url}
                    key={`${label}-${index}`}
                    preserveScroll
                  >
                    {label}
                  </Link>
                ) : (
                  <span className={className} key={`${label}-${index}`}>
                    {label}
                  </span>
                );
              })}
            </nav>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
