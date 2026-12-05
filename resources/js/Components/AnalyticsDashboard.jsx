import { useState } from 'react';
import AppLayout from './AppLayout';

const statusLabels = {
  draft: 'Draft',
  pending: 'Awaiting review',
  approved: 'Approved',
  rejected: 'Rejected',
};

const statusStyles = {
  draft: 'bg-surface-container text-secondary',
  pending: 'bg-amber-50 text-amber-800',
  approved: 'bg-tertiary-fixed text-tertiary',
  rejected: 'bg-error-container text-error',
};

function formatDate(value) {
  if (!value) return 'Not scheduled';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Not scheduled'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
}

function MetricCard({ metric, onSelect, selected, interactive }) {
  const content = (
    <>
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-sm font-medium text-secondary">{metric.label}</p>
          <p className="mt-3 text-3xl font-bold tracking-tight text-primary">
            {Number(metric.value ?? 0).toLocaleString()}
          </p>
        </div>
        <span className="material-symbols-outlined rounded-xl bg-primary p-3 text-on-primary shadow-sm" aria-hidden="true">
          {metric.icon}
        </span>
      </div>
      <p className="mt-3 text-xs text-secondary">{metric.detail}</p>
    </>
  );

  if (interactive && metric.filterStatus) {
    return (
      <button
        aria-pressed={selected}
        className={`w-full rounded-2xl bg-surface-container-lowest p-5 text-left shadow-sm transition hover:-translate-y-0.5 hover:shadow-md focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary ${selected ? 'ring-2 ring-primary' : ''}`}
        onClick={() => onSelect(metric.filterStatus === 'all' ? null : metric.filterStatus)}
        type="button"
      >
        {content}
      </button>
    );
  }

  return (
    <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm">
      {content}
    </article>
  );
}

function StatusBreakdown({ counts, selectedStatus, onSelectStatus, interactive }) {
  const total = Object.values(counts).reduce((sum, value) => sum + Number(value || 0), 0);

  return (
    <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
      <div className="mb-5">
        <h2 className="text-lg font-bold text-on-surface">Application status</h2>
        <p className="mt-1 text-sm text-secondary">{total.toLocaleString()} applications in total</p>
      </div>
      <div className="space-y-4">
        {Object.entries(statusLabels).map(([status, label]) => {
          const count = Number(counts[status] || 0);
          const percentage = total ? (count / total) * 100 : 0;

          const row = (
            <>
              <div className="mb-1.5 flex items-center justify-between text-sm">
                <span className="text-on-surface-variant">{label}</span>
                <span className="font-semibold text-on-surface">{count.toLocaleString()}</span>
              </div>
              <div className="h-2 overflow-hidden rounded-full bg-surface-container" role="progressbar" aria-label={`${label} applications`} aria-valuenow={count} aria-valuemin="0" aria-valuemax={Math.max(total, 1)}>
                <div
                  className={`h-full rounded-full ${status === 'pending' ? 'bg-amber-500' : status === 'approved' ? 'bg-tertiary' : status === 'rejected' ? 'bg-error' : 'bg-secondary'}`}
                  style={{ width: `${percentage}%` }}
                />
              </div>
            </>
          );

          return interactive ? (
            <button
              aria-pressed={selectedStatus === status}
              className={`block w-full rounded-lg p-2 text-left transition hover:bg-surface-container-low focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary ${selectedStatus === status ? 'bg-surface-container-low' : ''}`}
              key={status}
              onClick={() => onSelectStatus(selectedStatus === status ? null : status)}
              type="button"
            >
              {row}
            </button>
          ) : (
            <div className="p-2" key={status}>{row}</div>
          );
        })}
      </div>
      {interactive && (
        <button
          className="mt-3 text-sm font-semibold text-primary underline-offset-2 hover:underline"
          onClick={() => onSelectStatus(null)}
          type="button"
        >
          Show all applications
        </button>
      )}
    </section>
  );
}

function ApplicationTrend({ months, selectedMonth, onSelectMonth }) {
  const maxCount = Math.max(...months.map(({ count }) => Number(count)), 1);
  const hasSubmissions = months.some(({ count }) => Number(count) > 0);
  const chart = { width: 640, height: 240, left: 44, right: 24, top: 24, bottom: 42 };
  const plotWidth = chart.width - chart.left - chart.right;
  const plotHeight = chart.height - chart.top - chart.bottom;
  const points = months.map((month, index) => ({
    ...month,
    x: chart.left + (months.length > 1 ? (index / (months.length - 1)) * plotWidth : plotWidth / 2),
    y: chart.top + ((maxCount - Number(month.count)) / maxCount) * plotHeight,
  }));
  const linePath = points.map(({ x, y }, index) => `${index ? 'L' : 'M'} ${x} ${y}`).join(' ');
  const areaPath = points.length
    ? `${linePath} L ${points[points.length - 1].x} ${chart.height - chart.bottom} L ${points[0].x} ${chart.height - chart.bottom} Z`
    : '';
  const baseline = chart.height - chart.bottom;

  return (
    <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
      <div className="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h2 className="text-lg font-bold text-on-surface">Application activity</h2>
          <p className="mt-1 text-sm text-secondary">Submissions over the last six months</p>
        </div>
        <span className="material-symbols-outlined rounded-xl bg-surface-container-low p-2 text-primary" aria-hidden="true">monitoring</span>
      </div>
      {selectedMonth && (
        <p className="mt-4 rounded-lg bg-primary-container px-3 py-2 text-sm text-on-primary-container">
          {selectedMonth.label}: {Number(selectedMonth.count).toLocaleString()} application submissions
        </p>
      )}
      {!hasSubmissions && (
        <p className="mt-4 rounded-lg bg-surface-container-low px-3 py-2 text-sm text-secondary">
          No applications were submitted in the last six months.
        </p>
      )}
      <div className="mt-5">
        <svg
          aria-label="Monthly application submissions over the last six months. Select a point to view its total."
          className="w-full overflow-visible"
          role="group"
          viewBox={`0 0 ${chart.width} ${chart.height}`}
        >
          <defs>
            <linearGradient id="application-trend-fill" x1="0" x2="0" y1="0" y2="1">
              <stop offset="0%" stopColor="#8a1538" stopOpacity="0.22" />
              <stop offset="100%" stopColor="#8a1538" stopOpacity="0.01" />
            </linearGradient>
          </defs>
          {[0, 0.5, 1].map((fraction) => {
            const y = chart.top + fraction * plotHeight;
            const value = Math.round((hasSubmissions ? maxCount : 0) * (1 - fraction));

            return (
              <g key={fraction}>
                <line x1={chart.left} x2={chart.width - chart.right} y1={y} y2={y} stroke="#e2e8f0" strokeDasharray="4 6" />
                <text x={chart.left - 10} y={y + 4} fill="#64748b" fontSize="11" textAnchor="end">{value}</text>
              </g>
            );
          })}
          {areaPath && <path d={areaPath} fill="url(#application-trend-fill)" />}
          {points.length > 1 && <path d={linePath} fill="none" stroke="#670024" strokeLinecap="round" strokeLinejoin="round" strokeWidth="3" />}
          {points.map((point) => {
            const selected = selectedMonth?.label === point.label;

            return (
              <g
                aria-label={`${point.label}: ${point.count} applications`}
                aria-pressed={selected}
                className="cursor-pointer"
                key={point.label}
                onClick={() => onSelectMonth(selected ? null : { label: point.label, count: point.count })}
                onKeyDown={(event) => {
                  if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    onSelectMonth(selected ? null : { label: point.label, count: point.count });
                  }
                }}
                role="button"
                tabIndex={0}
              >
                <circle cx={point.x} cy={point.y} r="13" fill="transparent" />
                <circle cx={point.x} cy={point.y} r={selected ? 7 : 5} fill={selected ? '#670024' : '#ffffff'} stroke="#670024" strokeWidth="3" />
                <text fill="#475569" fontSize="12" textAnchor="middle" x={point.x} y={chart.height - 12}>{point.label}</text>
                <title>{`${point.label}: ${point.count} applications`}</title>
              </g>
            );
          })}
          {points.length === 0 && (
            <line x1={chart.left} x2={chart.width - chart.right} y1={baseline} y2={baseline} stroke="#94a3b8" />
          )}
        </svg>
      </div>
    </section>
  );
}

function StudentReach({ data }) {
  const [activeGroup, setActiveGroup] = useState(null);
  const groups = [
    { key: 'ktr', label: 'KTR students', accent: 'bg-primary', color: '#670024' },
    { key: 'other', label: 'Other colleges', accent: 'bg-tertiary', color: '#003824' },
    { key: 'unspecified', label: 'College not provided', accent: 'bg-secondary', color: '#526174' },
  ];
  const total = groups.reduce((sum, group) => sum + Number(data[group.key]?.registrations || 0), 0);
  const radius = 82;
  const center = 100;
  let startAngle = -Math.PI / 2;
  const slices = groups.map((group) => {
    const registrations = Number(data[group.key]?.registrations || 0);
    const angle = total ? (registrations / total) * Math.PI * 2 : 0;
    const endAngle = startAngle + angle;
    const startX = center + radius * Math.cos(startAngle);
    const startY = center + radius * Math.sin(startAngle);
    const endX = center + radius * Math.cos(endAngle);
    const endY = center + radius * Math.sin(endAngle);
    const largeArc = angle > Math.PI ? 1 : 0;
    const path = registrations <= 0
      ? ''
      : registrations >= total
        ? `M ${center} ${center - radius} A ${radius} ${radius} 0 1 1 ${center} ${center + radius} A ${radius} ${radius} 0 1 1 ${center} ${center - radius} Z`
        : `M ${center} ${center} L ${startX} ${startY} A ${radius} ${radius} 0 ${largeArc} 1 ${endX} ${endY} Z`;

    startAngle = endAngle;

    return { ...group, registrations, path };
  });
  const activeMetric = slices.find(({ key }) => key === activeGroup);
  const activeShare = activeMetric && total
    ? ((activeMetric.registrations / total) * 100).toFixed(1)
    : null;

  return (
    <section id="student-reach-merit" className="scroll-mt-20 rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-lg font-bold text-on-surface">Student reach &amp; merit</h2>
          <p className="mt-1 text-sm text-secondary">
            Students joining KTR activities, grouped by the college listed in their registration.
          </p>
        </div>
        <span className="material-symbols-outlined rounded-xl bg-surface-container-low p-2 text-primary" aria-hidden="true">workspace_premium</span>
      </div>

      <div className="mt-6 grid items-center gap-6 md:grid-cols-[220px_1fr]">
        <div className="mx-auto w-full max-w-[220px]">
          <svg
            aria-label={`Activity registrations by college, ${total.toLocaleString()} total`}
            className="w-full overflow-visible"
            role="group"
            viewBox="0 0 200 200"
          >
            {slices.map((slice) => (
              slice.path && (
                <path
                  aria-label={`${slice.label}: ${slice.registrations.toLocaleString()} registrations, ${Number(data[slice.key]?.meritPoints || 0).toLocaleString()} merit points`}
                  className="cursor-pointer outline-none transition-opacity hover:opacity-80 focus-visible:opacity-80"
                  d={slice.path}
                  fill={slice.color}
                  key={slice.key}
                  onBlur={() => setActiveGroup(null)}
                  onFocus={() => setActiveGroup(slice.key)}
                  onMouseEnter={() => setActiveGroup(slice.key)}
                  onMouseLeave={() => setActiveGroup(null)}
                  role="img"
                  stroke="white"
                  strokeWidth="2"
                  tabIndex={0}
                >
                  <title>{`${slice.label}: ${slice.registrations.toLocaleString()} registrations`}</title>
                </path>
              )
            ))}
            {!total && (
              <>
                <circle cx={center} cy={center} r={radius} fill="#e2e8f0" />
                <text fill="#526174" fontSize="12" textAnchor="middle" x={center} y={center + 4}>No registrations</text>
              </>
            )}
          </svg>
        </div>

        <div>
          <div className="mb-3 flex items-center justify-between gap-2">
            <h3 className="font-semibold text-on-surface">Registration mix</h3>
            <span className="text-xs text-secondary">{total.toLocaleString()} total</span>
          </div>
          <div className="space-y-3">
            {slices.map((slice) => {
              const share = total ? (slice.registrations / total) * 100 : 0;

              return (
                <div className="flex items-center justify-between gap-3" key={slice.key}>
                  <div className="flex min-w-0 items-center gap-2">
                    <span className={`h-3 w-3 shrink-0 rounded-sm ${slice.accent}`} aria-hidden="true" />
                    <span className="truncate text-sm text-on-surface-variant">{slice.label}</span>
                  </div>
                  <span className="whitespace-nowrap text-sm font-semibold text-on-surface">
                    {slice.registrations.toLocaleString()} <span className="font-normal text-secondary">({share.toFixed(1)}%)</span>
                  </span>
                </div>
              );
            })}
          </div>
          <div className={`mt-4 min-h-16 rounded-lg border border-surface-container bg-surface-container-low px-4 py-3 ${activeMetric ? 'visible' : 'invisible'}`} aria-live="polite" role="status">
            {activeMetric && (
              <>
                <p className="font-semibold text-on-surface">{activeMetric.label} · {activeShare}%</p>
                <p className="mt-1 text-sm text-on-surface-variant">
                  {activeMetric.registrations.toLocaleString()} activity registrations · {Number(data[activeMetric.key]?.meritPoints || 0).toLocaleString()} merit points allocated
                </p>
              </>
            )}
          </div>
        </div>
      </div>

      {data.otherColleges?.length > 0 && (
        <div className="mt-5 border-t border-surface-container pt-4">
          <h3 className="text-sm font-semibold text-on-surface">Other colleges represented</h3>
          <div className="mt-2 flex flex-wrap gap-2">
            {data.otherColleges.map((college) => (
              <span className="rounded-full bg-surface-container-low px-3 py-1.5 text-xs text-on-surface-variant" key={college.name}>
                {college.name} <strong className="ml-1 text-on-surface">{Number(college.registrations).toLocaleString()}</strong>
              </span>
            ))}
          </div>
        </div>
      )}
      <p className="mt-4 text-xs text-secondary">
        Registration counts represent activity sign-ups; a student may be counted for more than one activity.
      </p>
    </section>
  );
}

function RecentApplications({ applications, selectedStatus }) {
  const [search, setSearch] = useState('');
  const filteredApplications = applications.filter((application) => {
    const matchesStatus = !selectedStatus || application.status === selectedStatus;
    const query = search.trim().toLowerCase();
    const matchesSearch = !query || `${application.activity_name || ''} ${application.organization || ''}`.toLowerCase().includes(query);

    return matchesStatus && matchesSearch;
  });

  return (
    <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
      <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 className="text-lg font-bold text-on-surface">Recent applications</h2>
          <p className="mt-1 text-sm text-secondary">
            {selectedStatus ? `Showing ${statusLabels[selectedStatus]?.toLowerCase() || selectedStatus} applications` : 'The latest activity submissions'}
          </p>
        </div>
      </div>
      <label className="mb-4 block">
        <span className="sr-only">Search recent applications</span>
        <span className="relative block">
          <span className="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-secondary" aria-hidden="true">search</span>
          <input
            className="w-full rounded-lg border border-surface-container bg-surface-container-low py-2.5 pl-10 pr-3 text-sm text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
            onChange={(event) => setSearch(event.target.value)}
            placeholder="Search activities or organizations"
            type="search"
            value={search}
          />
        </span>
      </label>
      {filteredApplications.length ? (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[560px] text-left text-sm">
            <thead className="border-b border-surface-container text-xs uppercase tracking-wide text-secondary">
              <tr>
                <th className="pb-3 pr-4 font-semibold">Activity</th>
                <th className="pb-3 pr-4 font-semibold">Organization</th>
                <th className="pb-3 pr-4 font-semibold">Submitted</th>
                <th className="pb-3 font-semibold">Status</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-surface-container">
              {filteredApplications.map((application) => (
                <tr key={application.id}>
                  <td className="py-3 pr-4 font-semibold text-on-surface">{application.activity_name || 'Untitled draft'}</td>
                  <td className="py-3 pr-4 text-on-surface-variant">{application.organization || '—'}</td>
                  <td className="py-3 pr-4 text-on-surface-variant">{formatDate(application.created_at)}</td>
                  <td className="py-3">
                    <span className={`inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ${statusStyles[application.status] || statusStyles.draft}`}>
                      {statusLabels[application.status] || application.status}
                    </span>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : (
        <div className="rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
          {applications.length ? 'No applications match these filters.' : 'No activity applications to show yet.'}
        </div>
      )}
    </section>
  );
}

export default function AnalyticsDashboard({
  title,
  subtitle,
  greeting,
  metrics,
  statusCounts,
  monthlyApplications,
  recentApplications,
  snapshots,
  links,
  studentReach = null,
  showRecentApplications = true,
}) {
  const [selectedStatus, setSelectedStatus] = useState(null);
  const [selectedMonth, setSelectedMonth] = useState(null);
  const insightsLayout = studentReach && !showRecentApplications
    ? 'grid gap-6 xl:grid-cols-[1.3fr_0.7fr]'
    : showRecentApplications
      ? 'grid gap-6 lg:grid-cols-[1.4fr_1fr]'
      : '';

  return (
    <AppLayout>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="flex flex-wrap items-end justify-between gap-4 rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <div>
            {greeting && <p className="mb-2 text-sm text-on-primary/80">{greeting}</p>}
            <h1 className="text-3xl font-bold tracking-tight">{title}</h1>
            <p className="mt-2 max-w-2xl text-sm text-on-primary/80">{subtitle}</p>
          </div>
          <a href={links[0]?.href} className="inline-flex items-center gap-2 rounded-lg bg-surface-container-lowest px-4 py-2.5 text-sm font-semibold text-primary transition hover:opacity-90">
            <span className="material-symbols-outlined text-lg" aria-hidden="true">{links[0]?.icon || 'arrow_forward'}</span>
            {links[0]?.label || 'Open activities'}
          </a>
        </header>

        <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key metrics">
          {metrics.map((metric) => (
            <MetricCard
              key={metric.label}
              metric={metric}
              onSelect={setSelectedStatus}
              interactive={showRecentApplications}
              selected={metric.filterStatus === 'all' ? selectedStatus === null : selectedStatus === metric.filterStatus}
            />
          ))}
        </section>

        <div className="grid gap-6 lg:grid-cols-[1.4fr_1fr]">
          <ApplicationTrend months={monthlyApplications} selectedMonth={selectedMonth} onSelectMonth={setSelectedMonth} />
          <StatusBreakdown
            counts={statusCounts}
            selectedStatus={selectedStatus}
            onSelectStatus={setSelectedStatus}
            interactive={showRecentApplications}
          />
        </div>

        <div className={insightsLayout}>
          {studentReach && <StudentReach data={studentReach} />}
          {showRecentApplications && (
            <RecentApplications applications={recentApplications} selectedStatus={selectedStatus} />
          )}
          <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">
            <h2 className="text-lg font-bold text-on-surface">Operations at a glance</h2>
            <p className="mt-1 text-sm text-secondary">Other records available in KTR Connect</p>
            <div className="mt-4 divide-y divide-surface-container">
              {snapshots.map((snapshot) => (
                <div className="flex items-center justify-between gap-3 py-3" key={snapshot.label}>
                  <div className="flex items-center gap-3">
                    <span className="material-symbols-outlined text-primary" aria-hidden="true">{snapshot.icon}</span>
                    <span className="text-sm text-on-surface-variant">{snapshot.label}</span>
                  </div>
                  <span className="font-bold text-on-surface">{Number(snapshot.value ?? 0).toLocaleString()}</span>
                </div>
              ))}
            </div>
            <div className="mt-4 flex flex-wrap gap-2">
              {links.slice(1).map((link) => (
                <a className="rounded-lg border border-surface-container px-3 py-2 text-xs font-semibold text-primary transition hover:bg-surface-container-low" href={link.href} key={link.label}>
                  {link.label}
                </a>
              ))}
            </div>
          </section>
        </div>
      </div>
    </AppLayout>
  );
}
