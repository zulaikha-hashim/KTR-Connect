import AppLayout from '../../Components/AppLayout';
import CollegeOrganizationChart from '../../Components/CollegeOrganizationChart';
import { Link } from '@inertiajs/react';
import { formatActivityDateTime } from '../activityDateTime';
import { useState } from 'react';

const meritChartColors = [
  { stroke: 'stroke-primary', swatch: 'bg-primary' },
  { stroke: 'stroke-primary-container', swatch: 'bg-primary-container' },
  { stroke: 'stroke-secondary', swatch: 'bg-secondary' },
  { stroke: 'stroke-tertiary', swatch: 'bg-tertiary' },
  { stroke: 'stroke-on-primary-container', swatch: 'bg-on-primary-container' },
];

function formatNumber(value) {
  return Number(value || 0).toLocaleString();
}

function formatActivityDate(value) {
  if (!value) return 'Date to be announced';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Date to be announced'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date);
}

function formatActivityTime(value) {
  if (!value) return 'Time to be announced';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Time to be announced'
    : new Intl.DateTimeFormat(undefined, { timeStyle: 'short' }).format(date);
}

function FellowPhoto({ person, size = 'h-14 w-14' }) {
  const [imageFailed, setImageFailed] = useState(false);

  if (!person?.photo_url || imageFailed) {
    return (
      <div
        aria-hidden="true"
        className={`flex ${size} shrink-0 items-center justify-center rounded-full bg-primary-fixed font-headline-sm font-bold text-primary`}
      >
        {person?.name?.trim()?.[0]?.toUpperCase() ?? '?'}
      </div>
    );
  }

  return (
    <img
      alt=""
      className={`${size} shrink-0 rounded-full object-cover`}
      onError={() => setImageFailed(true)}
      src={person.photo_url}
    />
  );
}

function AvailabilityBadge({ status }) {
  const statusStyles = {
    Available: 'bg-tertiary-fixed text-on-tertiary-fixed',
    Unavailable: 'bg-error-container text-on-error-container',
    'On Standby': 'bg-primary-fixed text-on-primary-fixed',
  };
  const dotStyles = {
    Available: 'bg-tertiary',
    Unavailable: 'bg-error',
    'On Standby': 'bg-primary',
  };
  const label = status || 'Not reported';

  return (
    <span className={`inline-flex w-fit items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold ${statusStyles[status] || 'bg-surface-container text-secondary'}`}>
      <span aria-hidden="true" className={`h-2 w-2 rounded-full ${dotStyles[status] || 'bg-outline'}`} />
      {label}
    </span>
  );
}

function StatCard({ icon, label, value, description }) {
  return (
    <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm">
      <div className="flex items-start justify-between gap-3">
        <div>
          <p className="text-sm font-medium text-secondary">{label}</p>
          <p className="mt-3 font-headline-lg text-3xl font-bold text-primary">{value}</p>
        </div>
        <span aria-hidden="true" className="material-symbols-outlined rounded-xl bg-primary-fixed p-3 text-primary">
          {icon}
        </span>
      </div>
      <p className="mt-3 text-xs leading-relaxed text-secondary">{description}</p>
    </article>
  );
}

function DutyPersonCard({ label, person, status }) {
  const assigned = Boolean(person?.id);

  return (
    <article className="rounded-xl border border-surface-container p-4">
      <p className="text-xs font-semibold uppercase tracking-wide text-secondary">{label}</p>
      {assigned ? (
        <div className="mt-3 flex items-start gap-3">
          <FellowPhoto person={person} size="h-12 w-12" />
          <div className="min-w-0 flex-1">
            <h3 className="font-semibold text-on-surface">{person.name}</h3>
            <p className="mt-1 text-sm text-secondary">{person.role}</p>
            <div className="mt-2">
              <AvailabilityBadge status={status || person.status} />
            </div>
            <div className="mt-2 space-y-1 text-sm">
              {person.email && <a className="block break-all text-primary hover:underline" href={`mailto:${person.email}`}>{person.email}</a>}
              {person.phone && <a className="block text-primary hover:underline" href={`tel:${person.phone}`}>{person.phone}</a>}
              {person.whatsapp && (
                <a
                  className="block text-primary hover:underline"
                  href={`https://wa.me/${person.whatsapp.replace(/\D/g, '')}`}
                  rel="noreferrer"
                  target="_blank"
                >
                  WhatsApp
                </a>
              )}
            </div>
          </div>
        </div>
      ) : (
        <p className="mt-3 rounded-lg bg-surface-container-low px-3 py-4 text-sm text-secondary">
          {person?.name === 'Personnel no longer available'
            ? 'The assigned directory record is no longer available.'
            : 'No person is assigned for this duty role.'}
        </p>
      )}
    </article>
  );
}

function FellowDutySection({ currentDuty }) {
  return (
    <section className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
      <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
        <div>
          <p className="text-xs font-semibold uppercase tracking-[0.14em] text-primary">This week</p>
          <h2 className="mt-1 font-headline-lg text-xl font-bold text-on-surface">Fellow-in-Charge This Week</h2>
          {currentDuty && (
            <p className="mt-1 text-sm text-secondary">
              Week {currentDuty.academic_week} · {currentDuty.duty_period || currentDuty.semester_label}
            </p>
          )}
        </div>
        <Link
          className="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-2.5 text-sm font-semibold text-on-primary shadow-sm transition hover:opacity-90"
          href="/student/duty-roster"
        >
          View Duty Roster
          <span aria-hidden="true" className="material-symbols-outlined text-lg">arrow_forward</span>
        </Link>
      </div>

      {currentDuty ? (
        <div className="mt-5 space-y-4">
          {currentDuty.active_fellow ? (
            <div className="flex flex-col gap-3 rounded-xl bg-primary-fixed p-4 sm:flex-row sm:items-center">
              <FellowPhoto person={currentDuty.active_fellow} />
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-primary">{currentDuty.active_role} · Currently on duty</p>
                <p className="mt-1 font-headline-sm font-bold text-on-primary-fixed">{currentDuty.active_fellow.name}</p>
              </div>
            </div>
          ) : (
            <div className="rounded-xl bg-surface-container-low p-4">
              <p className="font-semibold text-on-surface">No duty personnel are currently available.</p>
              {currentDuty.office_contact && (
                <a className="mt-1 inline-block text-sm font-semibold text-primary hover:underline" href={`tel:${currentDuty.office_contact.phone_link}`}>
                  {currentDuty.office_contact.name} · {currentDuty.office_contact.phone}
                </a>
              )}
            </div>
          )}

          <div className="grid gap-3 md:grid-cols-2">
            <DutyPersonCard
              label="Primary fellow"
              person={currentDuty.primary_fellow}
              status={currentDuty.primary_status}
            />
            <DutyPersonCard
              label="Replacement fellow"
              person={currentDuty.replacement_fellow}
              status={currentDuty.replacement_status}
            />
          </div>

          <div className="grid gap-4 rounded-xl bg-surface-container-low p-4 sm:grid-cols-2">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-secondary">Covered residential blocks</p>
              <p className="mt-1 font-semibold text-on-surface">{currentDuty.assigned_blocks || 'Not specified'}</p>
            </div>
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-secondary">Duty office and hours</p>
              <p className="mt-1 text-sm text-on-surface">
                {currentDuty.duty_office_location || 'Location not provided'}
                {currentDuty.consultation_hours ? ` · ${currentDuty.consultation_hours}` : ''}
              </p>
            </div>
          </div>

          {currentDuty.standby_personnel.length > 0 && (
            <div>
              <h3 className="text-sm font-semibold text-on-surface">Standby fellows</h3>
              <ul className="mt-2 grid gap-2 sm:grid-cols-2">
                {currentDuty.standby_personnel.map((person, index) => (
                  <li className="flex items-center justify-between gap-3 rounded-lg border border-surface-container p-3" key={`${person.id || person.name}-${index}`}>
                    <span className="min-w-0">
                      <span className="block truncate font-medium text-on-surface">{person.name}</span>
                      <span className="text-xs text-secondary">{person.role}</span>
                    </span>
                    <AvailabilityBadge status={person.status} />
                  </li>
                ))}
              </ul>
            </div>
          )}
          {!currentDuty.contact_details_visible && (
            <p className="text-xs text-secondary">Direct contact details are not published for this assignment.</p>
          )}
          {currentDuty.emergency_hotline && (
            <a className="inline-flex text-sm font-semibold text-primary hover:underline" href={`tel:${currentDuty.emergency_hotline}`}>
              Duty hotline · {currentDuty.emergency_hotline}
            </a>
          )}
        </div>
      ) : (
        <p className="mt-5 rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
          No duty assignment is published for the current week.
        </p>
      )}
    </section>
  );
}

function MeritDonut({ breakdown, totalMeritPoints }) {
  const segments = breakdown.filter((item) => item.points > 0);
  const chartTotal = segments.reduce((total, item) => total + item.points, 0);
  const circumference = 2 * Math.PI * 42;
  let offset = 0;

  return (
    <div className="flex flex-col items-center gap-6 sm:flex-row sm:items-center">
      <div className="relative h-44 w-44 shrink-0">
        <svg
          aria-label={`Merit points earned by academic period, total ${formatNumber(totalMeritPoints)} points`}
          className="h-full w-full"
          role="img"
          viewBox="0 0 100 100"
        >
          <circle className="stroke-surface-container" cx="50" cy="50" fill="none" r="42" strokeWidth="12" />
          {chartTotal > 0 && segments.map((segment, index) => {
            const length = (segment.points / chartTotal) * circumference;
            const color = meritChartColors[index % meritChartColors.length];
            const circle = (
              <circle
                className={color.stroke}
                cx="50"
                cy="50"
                fill="none"
                key={segment.label}
                r="42"
                strokeDasharray={`${length} ${circumference - length}`}
                strokeDashoffset={-offset}
                strokeWidth="12"
                transform="rotate(-90 50 50)"
              />
            );
            offset += length;
            return circle;
          })}
        </svg>
        <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
          <span className="font-headline-lg text-2xl font-bold text-on-surface">{formatNumber(totalMeritPoints)}</span>
          <span className="text-xs text-secondary">points earned</span>
        </div>
      </div>
      {segments.length ? (
        <ul className="w-full space-y-3">
          {segments.map((segment, index) => {
            const color = meritChartColors[index % meritChartColors.length];
            return (
              <li className="flex items-start justify-between gap-3 text-sm" key={segment.label}>
                <span className="flex min-w-0 items-start gap-2 text-on-surface">
                  <span aria-hidden="true" className={`mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${color.swatch}`} />
                  <span>{segment.label}</span>
                </span>
                <span className="shrink-0 font-semibold text-on-surface">{formatNumber(segment.points)}</span>
              </li>
            );
          })}
        </ul>
      ) : (
        <p className="text-center text-sm text-secondary sm:text-left">
          No merit points have been recorded for your account yet.
        </p>
      )}
    </div>
  );
}

function MonthlyParticipationChart({ monthlyParticipation }) {
  const highestCount = Math.max(...monthlyParticipation.map((month) => month.count), 0);

  if (highestCount === 0) {
    return (
      <p className="rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
        No activity participation is recorded for the last six months.
      </p>
    );
  }

  return (
    <div aria-label="Activity participation during the last six months" className="grid grid-cols-3 gap-3 sm:grid-cols-6" role="img">
      {monthlyParticipation.map((month) => (
        <div className="flex min-w-0 flex-col items-center gap-2" key={month.month}>
          <span className="text-xs font-semibold text-on-surface">{month.count}</span>
          <div className="flex h-32 w-full items-end justify-center rounded-lg bg-surface-container-low p-2">
            <div
              className="w-full max-w-8 rounded-t-md bg-primary transition-[height]"
              style={{ height: `${(month.count / highestCount) * 100}%` }}
              title={`${month.label}: ${month.count} activities`}
            />
          </div>
          <span className="text-xs text-secondary">{month.label}</span>
        </div>
      ))}
    </div>
  );
}

function StaffAvailabilityCard({ person, title }) {
  return (
    <article className="flex min-w-0 items-center gap-3 rounded-xl border border-surface-container p-4">
      {person ? (
        <FellowPhoto person={person} size="h-11 w-11" />
      ) : (
        <div aria-hidden="true" className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-surface-container text-secondary">
          <span className="material-symbols-outlined">person</span>
        </div>
      )}
      <div className="min-w-0 flex-1">
        <p className="truncate font-semibold text-on-surface">{person?.name || title}</p>
        <p className="truncate text-xs text-secondary">{person?.position || 'No matching person is listed in the directory.'}</p>
      </div>
      <AvailabilityBadge status={person?.availability} />
    </article>
  );
}

function CollegeStaffAvailability({ staffAvailability }) {
  const principal = staffAvailability.find((person) => /principal|pengetua/i.test(person.position));
  const headFellow = staffAvailability.find((person) => /head fellow|ketua felo/i.test(person.position));
  const featuredIds = new Set([principal?.id, headFellow?.id].filter(Boolean));
  const otherStaff = staffAvailability.filter((person) => !featuredIds.has(person.id));

  return (
    <section className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
      <div className="mb-4">
        <h2 className="font-headline-lg text-xl font-bold text-on-surface">College Staff Availability</h2>
        <p className="mt-1 text-sm text-secondary">
          Availability is shown only when recorded in the current duty roster; other directory entries are marked not reported.
        </p>
      </div>
      <div className="grid gap-3 lg:grid-cols-2">
        <StaffAvailabilityCard person={principal} title="College Principal" />
        <StaffAvailabilityCard person={headFellow} title="Head Fellow" />
        {otherStaff.map((person) => (
          <StaffAvailabilityCard key={person.id} person={person} title={person.position} />
        ))}
      </div>
      {!staffAvailability.length && (
        <p className="mt-4 rounded-xl bg-surface-container-low px-4 py-6 text-center text-sm text-secondary">
          Staff records are not available in the college directory yet.
        </p>
      )}
    </section>
  );
}

export default function StudentDashboard({
  activities = [],
  activitiesJoined = 0,
  currentDuty = null,
  orgMembers = [],
  totalMeritPoints = 0,
  upcomingActivitiesCount = 0,
  availableFellows = null,
  meritBreakdown = [],
  monthlyParticipation = [],
  participationActivities = [],
  staffAvailability = [],
  studentName = null,
}) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-6 sm:py-8">
        <header className="overflow-hidden rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">Kolej Tun Razak · UTM</p>
          <h1 className="mt-2 font-headline-lg text-3xl font-bold tracking-tight">
            Welcome{studentName ? `, ${studentName}` : ''}
          </h1>
          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">
            Your student dashboard brings together merit, activities, and this week’s fellow duty information.
          </p>
        </header>

        <section aria-label="Student statistics" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <StatCard
            description="Across your recorded activity merit allocations"
            icon="workspace_premium"
            label="Total Merit Points"
            value={formatNumber(totalMeritPoints)}
          />
          <StatCard
            description="Unique activities with a participation record"
            icon="event_available"
            label="Activities Joined"
            value={formatNumber(activitiesJoined)}
          />
          <StatCard
            description="Approved activities scheduled ahead"
            icon="event_upcoming"
            label="Upcoming Activities"
            value={formatNumber(upcomingActivitiesCount)}
          />
          <StatCard
            description={availableFellows === null ? 'No current duty availability data' : 'Available or on standby this week'}
            icon="support_agent"
            label="Available Fellows"
            value={availableFellows === null ? '—' : formatNumber(availableFellows)}
          />
        </section>

        <FellowDutySection currentDuty={currentDuty} />

        <section aria-label="Student analytics" className="grid gap-5 lg:grid-cols-2">
          <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
            <h2 className="font-headline-lg text-xl font-bold text-on-surface">Merit progress</h2>
            <p className="mb-5 mt-1 text-sm text-secondary">
              Points earned by academic session and semester; no target is assumed.
            </p>
            <MeritDonut breakdown={meritBreakdown} totalMeritPoints={totalMeritPoints} />
          </article>
          <article className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
            <h2 className="font-headline-lg text-xl font-bold text-on-surface">Activity participation</h2>
            <p className="mb-5 mt-1 text-sm text-secondary">Recorded participation by activity date, over the last six months.</p>
            <MonthlyParticipationChart monthlyParticipation={monthlyParticipation} />
          </article>
        </section>

        <CollegeStaffAvailability staffAvailability={staffAvailability} />

        <section id="upcoming-activities" className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
          <div className="mb-4">
            <h2 className="font-headline-lg text-xl font-bold text-on-surface">Upcoming Activities</h2>
            <p className="mt-1 text-sm text-secondary">Approved events and programmes open to students.</p>
          </div>
          {activities.length ? (
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {activities.map((activity) => (
                <article className="flex flex-col rounded-xl border border-surface-container p-5" key={activity.id}>
                  <h3 className="font-bold text-on-surface">{activity.activity_name}</h3>
                  <p className="mt-1 text-sm text-secondary">{activity.organization || 'Kolej Tun Razak'}</p>
                  <dl className="mt-4 space-y-2 text-sm">
                    <div className="flex gap-2">
                      <dt className="font-semibold text-on-surface">Date:</dt>
                      <dd className="text-on-surface-variant">{formatActivityDate(activity.start_at)}</dd>
                    </div>
                    <div className="flex gap-2">
                      <dt className="font-semibold text-on-surface">Time:</dt>
                      <dd className="text-on-surface-variant">{formatActivityTime(activity.start_at)}</dd>
                    </div>
                    <div className="flex gap-2">
                      <dt className="font-semibold text-on-surface">Venue:</dt>
                      <dd className="text-on-surface-variant">{activity.venue || 'To be announced'}</dd>
                    </div>
                  </dl>
                  {activity.merit_tier && <p className="mt-3 text-sm text-secondary">Merit: {activity.merit_tier}</p>}
                  {activity.google_sheet_url && (
                    <a className="mt-auto pt-5 text-sm font-semibold text-primary hover:underline" href={activity.google_sheet_url} rel="noreferrer" target="_blank">
                      Registration information
                    </a>
                  )}
                </article>
              ))}
            </div>
          ) : (
            <p className="rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
              No upcoming activities are available right now.
            </p>
          )}
        </section>

        <section id="activities" className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm sm:p-6">
          <div className="mb-4">
            <h2 className="font-headline-lg text-xl font-bold text-on-surface">My Activity Participation</h2>
            <p className="mt-1 text-sm text-secondary">Activities recorded for your student account.</p>
          </div>
          {participationActivities.length ? (
            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
              {participationActivities.map((activity) => (
                <article className="flex flex-col rounded-xl border border-surface-container p-5" key={activity.id}>
                  <h3 className="font-bold text-on-surface">{activity.activity_name}</h3>
                  <p className="mt-2 text-sm text-on-surface-variant">{activity.organization || 'Kolej Tun Razak'}</p>
                  <p className="mt-3 text-sm text-on-surface-variant">
                    {activity.academic_year} · Semester {activity.semester}
                  </p>
                  <p className="mt-3 text-sm text-on-surface-variant">
                    {formatActivityDateTime(activity.start_at, 'Date to be announced')}{activity.venue ? ` · ${activity.venue}` : ''}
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
            <p className="rounded-xl bg-surface-container-low px-4 py-8 text-center text-sm text-secondary">
              No activity participation records match your account yet.
            </p>
          )}
        </section>

        <section id="college-org-chart" className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
          <header className="bg-primary px-5 py-4 text-on-primary sm:px-6">
            <h2 className="font-headline-lg text-xl font-bold">College Organization Chart</h2>
            <p className="mt-1 text-sm text-on-primary/80">See the college hierarchy and identify committee members.</p>
          </header>
          <div className="p-4 sm:p-6">
            <CollegeOrganizationChart members={orgMembers} />
            <Link className="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline" href="/student/organization-chart">
              View full organization chart
              <span aria-hidden="true" className="material-symbols-outlined text-lg">arrow_forward</span>
            </Link>
          </div>
        </section>
      </div>
    </AppLayout>
  );
}
