import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

const staffStatusStyles = {
  active: 'bg-emerald-100 text-emerald-800',
  inactive: 'bg-amber-100 text-amber-800',
  deactivated: 'bg-red-100 text-red-800',
};

function SummaryCard({ card }) {
  return (
    <article className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
      <div className="flex items-start justify-between gap-3">
        <h2 className="font-label-md text-label-md text-secondary">{card.label}</h2>
        <span className={`material-symbols-outlined rounded-xl p-3 ${card.tone}`} aria-hidden="true">
          {card.icon}
        </span>
      </div>
      <div className="mt-4 grid grid-cols-2 divide-x divide-surface-container">
        {card.segments.map((segment, index) => (
          <div className={index === 0 ? 'pr-3' : 'pl-3'} key={segment.label}>
            <p className="font-label-sm text-label-sm text-secondary">{segment.label}</p>
            <p className="mt-1 font-display-md text-display-md text-on-surface">{segment.value}</p>
            <p className="mt-1 font-body-sm text-body-sm text-secondary">{segment.detail}</p>
          </div>
        ))}
      </div>
    </article>
  );
}

function formatDateTime(value) {
  if (!value) return 'Date unavailable';

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'Date unavailable';

  return new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date);
}

export default function AdminDashboard({
  metrics = {},
  staffAccounts = [],
  recentActivity = [],
  residentialSyncLog = [],
}) {
  const totalStudentAccounts = Number(metrics.totalStudentAccounts || 0);
  const activeStudentAccounts = Number(metrics.activeStudentAccounts || 0);
  const inactiveAccounts = Number(metrics.inactiveAccounts || 0);
  const deactivatedAccounts = Number(metrics.deactivatedAccounts || 0);
  const approachingDeactivation = Number(metrics.approachingDeactivation || 0);
  const confirmedResidentRecords = Number(metrics.newResidents || 0);
  const pendingApplications = Number(metrics.pendingApplications || 0);
  const totalStaffAccounts = Number(metrics.totalStaffAccounts || 0);
  const activeStaffAccounts = Number(metrics.activeStaffAccounts || 0);
  const inactiveStaffAccounts = Number(metrics.inactiveStaffAccounts || 0);
  const deactivatedStaffAccounts = Number(metrics.deactivatedStaffAccounts || 0);

  const summaryCards = [
    {
      label: 'Total accounts',
      segments: [
        { label: 'Students', value: totalStudentAccounts.toLocaleString(), detail: 'Registered accounts' },
        { label: 'Staff', value: totalStaffAccounts.toLocaleString(), detail: 'Registered accounts' },
      ],
      icon: 'groups',
      tone: 'bg-primary-container text-primary',
    },
    {
      label: 'Active accounts',
      segments: [
        { label: 'Students', value: activeStudentAccounts.toLocaleString(), detail: 'Active status' },
        { label: 'Staff', value: activeStaffAccounts.toLocaleString(), detail: 'Active status' },
      ],
      icon: 'apartment',
      tone: 'bg-emerald-100 text-emerald-800',
    },
    {
      label: 'Inactive / deactivated',
      segments: [
        {
          label: 'Students',
          value: (inactiveAccounts + deactivatedAccounts).toLocaleString(),
          detail: `${inactiveAccounts} inactive · ${deactivatedAccounts} deactivated`,
        },
        {
          label: 'Staff',
          value: (inactiveStaffAccounts + deactivatedStaffAccounts).toLocaleString(),
          detail: `${inactiveStaffAccounts} inactive · ${deactivatedStaffAccounts} deactivated`,
        },
      ],
      icon: 'person_off',
      tone: 'bg-surface-container text-secondary',
    },
    {
      label: 'Approaching deactivation',
      segments: [
        {
          label: 'Students',
          value: approachingDeactivation.toLocaleString(),
          detail: 'One completed non-residential semester',
        },
        { label: 'Staff', value: 'N/A', detail: 'Not tracked for staff accounts' },
      ],
      icon: 'pending_actions',
      tone: 'bg-amber-100 text-amber-800',
    },
  ];

  const currentRecords = [
    { label: 'Hostel rooms', value: metrics.hostelRooms, icon: 'meeting_room' },
    { label: 'Hostel beds', value: metrics.hostelBeds, icon: 'bed' },
    { label: 'Active reservations', value: metrics.activeReservations, icon: 'event_available' },
  ];

  return (
    <AppLayout sessionLabel="Admin dashboard">
      <div className="mx-auto w-full max-w-7xl space-y-space-xl pb-space-xl pt-space-lg">
        <header className="rounded-2xl bg-primary p-space-xl text-on-primary shadow-sm">
          <p className="font-label-sm text-label-sm uppercase tracking-wider text-on-primary/75">
            Kolej Tun Razak · College leadership
          </p>
          <div className="mt-2 flex flex-col justify-between gap-space-lg sm:flex-row sm:items-end">
            <div>
              <h1 className="font-display-lg text-display-lg">Admin dashboard</h1>
              <p className="mt-2 max-w-2xl font-body-md text-body-md text-on-primary/80">
                College-wide oversight of student accounts, residential placements, and system health.
              </p>
            </div>
            <span className="inline-flex w-fit items-center gap-2 rounded-full bg-surface-container-lowest/15 px-3 py-1.5 font-label-sm text-label-sm text-on-primary">
              <span className="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
              Principal overview
            </span>
          </div>
        </header>

        <aside className="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-space-lg py-space-md text-amber-900" aria-label="Dashboard data notice">
          <span className="material-symbols-outlined mt-0.5" aria-hidden="true">info</span>
          <p className="font-body-sm text-body-sm">
            Counts and activity below are based on current application, account, and residential records.
          </p>
        </aside>

        <section className="grid gap-space-md sm:grid-cols-2 xl:grid-cols-4" aria-label="Student and staff account summary">
          {summaryCards.map((card) => <SummaryCard card={card} key={card.label} />)}
        </section>

        <section className="grid gap-space-md sm:grid-cols-2 xl:grid-cols-3" aria-label="Residential and system overview">
          <article className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-md text-headline-md text-on-surface">Resident records confirmed</h2>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">Confirmed resident records this month</p>
              </div>
              <span className="material-symbols-outlined rounded-xl bg-primary-container p-3 text-primary" aria-hidden="true">person_add</span>
            </div>
            <p className="mt-space-lg font-display-lg text-display-lg text-on-surface">{confirmedResidentRecords.toLocaleString()}</p>
            <p className="mt-1 font-body-sm text-body-sm text-secondary">This month</p>
          </article>

          <article className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-md text-headline-md text-on-surface">Residential record sync log</h2>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">Most recently created admin record import</p>
              </div>
              <span className="material-symbols-outlined rounded-xl bg-emerald-100 p-3 text-emerald-800" aria-hidden="true">sync</span>
            </div>
            <p className="mt-space-lg inline-flex items-center gap-2 font-label-lg text-label-lg text-emerald-800">
              <span className="material-symbols-outlined text-[20px]" aria-hidden="true">
                {metrics.latestResidentialSyncStatus === 'completed' ? 'check_circle' : 'sync_disabled'}
              </span>
              {metrics.latestResidentialSyncAt
                ? `Last recorded · ${formatDateTime(metrics.latestResidentialSyncAt)}`
                : 'No record imports logged'}
            </p>
            <p className="mt-2 font-body-sm text-body-sm text-secondary">
              {Number(metrics.residentialRecords || 0).toLocaleString()} confirmed residential records currently stored
            </p>
            {residentialSyncLog.length ? (
              <ul className="mt-space-md space-y-2 border-t border-surface-container pt-space-md">
                {residentialSyncLog.map((log) => (
                  <li className="flex items-start justify-between gap-2 font-body-sm text-body-sm" key={log.id}>
                    <span className="text-on-surface">
                      {log.status === 'completed' ? 'Completed' : log.status}
                      {' · '}
                      {Number(log.result_counts?.received || 0).toLocaleString()} received
                    </span>
                    <span className="shrink-0 text-secondary">
                      {formatDateTime(log.completed_at || log.started_at)}
                    </span>
                  </li>
                ))}
              </ul>
            ) : (
              <p className="mt-space-md border-t border-surface-container pt-space-md font-body-sm text-body-sm text-secondary">
                No residential record imports have been logged yet.
              </p>
            )}
            <Link
              href="/admin/residential-record-sync-logs"
              className="mt-space-md inline-flex items-center gap-2 font-label-md text-label-md text-primary hover:underline"
            >
              <span className="material-symbols-outlined text-[18px]" aria-hidden="true">history</span>
              View full sync activity log
            </Link>
          </article>

          <article className="rounded-2xl border border-red-200 bg-red-50 p-space-lg shadow-sm">
            <div className="flex items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-md text-headline-md text-red-900">System alerts</h2>
                <p className="mt-1 font-body-sm text-body-sm text-red-800">Items requiring administrator attention</p>
              </div>
              <span className="material-symbols-outlined rounded-xl bg-white p-3 text-red-700" aria-hidden="true">warning</span>
            </div>
            <p className="mt-space-lg font-display-lg text-display-lg text-red-900">{pendingApplications.toLocaleString()}</p>
            <p className="mt-1 font-body-sm text-body-sm text-red-800">Pending applications require administrator review</p>
          </article>
        </section>

        <div className="grid gap-space-lg lg:grid-cols-2">
          <section className="overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest shadow-sm">
            <div className="border-b border-surface-container p-space-lg">
              <h2 className="font-headline-md text-headline-md text-on-surface">Recent system activity</h2>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">Recorded account, residential, and hostel events from the last 3 days</p>
            </div>
            <ul className="max-h-56 overflow-y-auto divide-y divide-surface-container" aria-label="Recent system activity from the last 3 days">
              {recentActivity.length ? recentActivity.map((activity) => (
                <li className="flex items-start gap-3 px-space-lg py-space-md" key={activity.id}>
                  <span className="material-symbols-outlined rounded-lg bg-surface-container-low p-2 text-primary" aria-hidden="true">{activity.icon}</span>
                  <div className="min-w-0">
                    <p className="font-label-md text-label-md text-on-surface">{activity.action}</p>
                    <p className="mt-1 font-body-sm text-body-sm text-secondary">
                      {activity.user} · {formatDateTime(activity.date)}
                    </p>
                  </div>
                </li>
              )) : (
                <li className="px-space-lg py-space-xl text-center font-body-sm text-body-sm text-secondary">
                  No activity has been recorded in the last 3 days.
                </li>
              )}
            </ul>
          </section>

          <section className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="mb-space-md">
              <h2 className="font-headline-md text-headline-md text-on-surface">Current system records</h2>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">Live counts from configured system modules</p>
            </div>
            <ul className="divide-y divide-surface-container">
              {currentRecords.map((indicator) => (
                <li className="flex items-center justify-between gap-3 py-space-md" key={indicator.label}>
                  <span className="flex items-center gap-3 font-body-md text-body-md text-on-surface">
                    <span className="material-symbols-outlined text-primary" aria-hidden="true">{indicator.icon}</span>
                    {indicator.label}
                  </span>
                  <span className="text-right font-label-md text-label-md text-primary">{Number(indicator.value || 0).toLocaleString()}</span>
                </li>
              ))}
            </ul>
          </section>
        </div>

        <section className="overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest shadow-sm">
          <div className="flex flex-col justify-between gap-space-md border-b border-surface-container p-space-lg sm:flex-row sm:items-center">
            <div>
              <h2 className="font-headline-md text-headline-md text-on-surface">Staff accounts</h2>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">
                {Number(metrics.totalStaffAccounts || 0).toLocaleString()} staff accounts · Most recently created
              </p>
            </div>
            <Link
              className="inline-flex min-h-10 items-center justify-center rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:bg-primary-container"
              href="/admin/accounts"
            >
              Manage accounts
            </Link>
          </div>
          {staffAccounts.length ? (
            <ul className="divide-y divide-surface-container">
              {staffAccounts.map((staff) => (
                <li className="flex flex-col justify-between gap-2 px-space-lg py-space-md sm:flex-row sm:items-center" key={staff.id}>
                  <div className="min-w-0">
                    <p className="font-label-md text-label-md text-on-surface">{staff.name}</p>
                    <p className="mt-1 break-all font-body-sm text-body-sm text-secondary">{staff.email}</p>
                  </div>
                  <span className={`w-fit rounded-full px-3 py-1 font-label-sm text-label-sm ${
                    staffStatusStyles[staff.account_status] || 'bg-surface-container text-secondary'
                  }`}>
                    {staff.account_status || 'active'}
                  </span>
                </li>
              ))}
            </ul>
          ) : (
            <p className="px-space-lg py-space-xl text-center font-body-sm text-body-sm text-secondary">
              No staff accounts have been created yet.
            </p>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
