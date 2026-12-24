import { useState } from 'react';
import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

function formatPeriod(start, end) {
  if (!start || !end) return 'Dates unavailable';

  const format = (value, includeYear = false) => {
    const date = new Date(`${value}T12:00:00`);
    return Number.isNaN(date.getTime())
      ? value
      : new Intl.DateTimeFormat(undefined, {
        day: 'numeric',
        month: 'short',
        ...(includeYear ? { year: 'numeric' } : {}),
      }).format(date);
  };

  return `${format(start)} – ${format(end, true)}`;
}

function initials(name = '') {
  return name.trim().split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase() || '?';
}

function FellowPhoto({ person, className = '' }) {
  const [imageFailed, setImageFailed] = useState(false);

  if (!person?.photo_url || imageFailed) {
    return (
      <div aria-hidden="true" className={`flex h-24 w-24 shrink-0 items-center justify-center rounded-xl bg-primary-container font-headline-lg font-bold text-on-primary ${className}`}>
        {initials(person?.name)}
      </div>
    );
  }

  return (
    <img
      alt={person.name}
      className={`h-24 w-24 shrink-0 rounded-xl object-cover ${className}`}
      onError={() => setImageFailed(true)}
      src={person.photo_url}
    />
  );
}

function ContactLink({ person }) {
  if (!person) return null;

  const whatsappNumber = person.whatsapp?.replace(/\D/g, '');

  return (
    <div className="mt-3 flex flex-wrap gap-3 text-sm">
      {person.email && (
        <a className="inline-flex items-center gap-1 text-primary hover:underline" href={`mailto:${person.email}`}>
          <span aria-hidden="true" className="material-symbols-outlined text-base">mail</span>
          {person.email}
        </a>
      )}
      {person.phone && (
        <a className="inline-flex items-center gap-1 text-primary hover:underline" href={`tel:${person.phone}`}>
          <span aria-hidden="true" className="material-symbols-outlined text-base">call</span>
          {person.phone}
        </a>
      )}
      {whatsappNumber && (
        <a
          className="inline-flex items-center gap-1 text-primary hover:underline"
          href={`https://wa.me/${whatsappNumber}`}
          rel="noreferrer"
          target="_blank"
        >
          <span aria-hidden="true" className="material-symbols-outlined text-base">chat</span>
          WhatsApp
        </a>
      )}
    </div>
  );
}

function PersonLine({ label, person, status }) {
  return (
    <div className="flex flex-col gap-1 border-b border-surface-container py-3 last:border-0 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">{label}</p>
        <p className="mt-1 font-body-md font-semibold text-on-surface">{person?.name ?? 'Not assigned'}</p>
        {person?.role && <p className="font-body-sm text-secondary">{person.role}</p>}
      </div>
      <span className="w-fit rounded-full bg-surface-container px-3 py-1 font-label-sm font-semibold text-secondary">
        {status ?? 'Not assigned'}
      </span>
    </div>
  );
}

function CurrentDutyCard({ assignment }) {
  if (!assignment) {
    return (
      <section className="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm sm:p-8">
        <div className="flex items-start gap-4">
          <span aria-hidden="true" className="material-symbols-outlined rounded-xl bg-primary-fixed p-3 text-primary">info</span>
          <div>
            <h2 className="font-headline-sm font-bold text-on-surface">No duty assignment for the current week</h2>
            <p className="mt-2 font-body-md text-secondary">
              No assignment is published for this duty period. Please check the semester roster or contact KTR College Office.
            </p>
            <a className="mt-3 inline-flex items-center gap-2 font-label-md font-semibold text-primary hover:underline" href="tel:30128">
              <span aria-hidden="true" className="material-symbols-outlined text-lg">call</span>
              KTR College Office · Extension 30128
            </a>
          </div>
        </div>
      </section>
    );
  }

  const active = assignment.active_fellow;

  return (
    <section className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
      <header className="flex flex-col gap-2 bg-primary px-5 py-4 text-on-primary sm:flex-row sm:items-center sm:justify-between sm:px-7">
        <div>
          <p className="font-label-sm uppercase tracking-wider text-on-primary/75">
            Week {assignment.academic_week} · {assignment.academic_session}
          </p>
          <h2 className="mt-1 font-headline-sm font-bold">Fellow-in-Charge this week</h2>
          <p className="mt-1 font-body-sm text-on-primary/80">
            {assignment.duty_period || formatPeriod(assignment.week_start_date, assignment.week_end_date)}
          </p>
        </div>
        <span className="w-fit rounded-full bg-primary-container px-3 py-1.5 font-label-sm font-semibold text-on-primary">
          {active ? `${assignment.active_role} · ${active.status}` : 'Office contact'}
        </span>
      </header>

      <div className="grid gap-space-lg p-space-md sm:p-space-lg lg:grid-cols-[minmax(0,1.1fr)_minmax(300px,0.9fr)]">
        <div>
          {active ? (
            <div className="rounded-xl border border-primary/20 bg-primary-fixed/40 p-space-md">
              <p className="mb-3 font-label-sm font-bold uppercase tracking-wide text-primary">Currently on duty</p>
              <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
                <FellowPhoto person={active} />
                <div className="min-w-0">
                  <h3 className="font-headline-sm font-bold text-on-surface">{active.name}</h3>
                  <p className="mt-1 text-sm text-secondary">{active.role}</p>
                  <ContactLink person={active} />
                  {assignment.emergency_hotline && (
                    <a className="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline" href={`tel:${assignment.emergency_hotline}`}>
                      <span aria-hidden="true" className="material-symbols-outlined text-base">call</span>
                      Duty hotline · {assignment.emergency_hotline}
                    </a>
                  )}
                  {!assignment.contact_details_visible && (
                    <p className="mt-2 text-sm text-secondary">Direct contact details are not published.</p>
                  )}
                </div>
              </div>
              {assignment.active_role !== 'Primary Fellow' && (
                <p className="mt-4 rounded-lg bg-surface-container-low p-3 text-sm text-on-surface">
                  Covering for the originally assigned Fellow: <strong>{assignment.primary_fellow?.name ?? 'Personnel no longer available'}</strong>
                </p>
              )}
            </div>
          ) : (
            <div className="rounded-xl border border-error/30 bg-error-container/40 p-space-md">
              <h3 className="font-headline-sm font-bold text-on-surface">No duty personnel available</h3>
              <p className="mt-2 font-body-sm text-secondary">
                The primary Fellow, replacement, and standby personnel are unavailable for this period.
              </p>
              <a className="mt-3 inline-flex items-center gap-2 font-label-md font-semibold text-primary hover:underline" href={`tel:${assignment.office_contact.phone_link}`}>
                <span aria-hidden="true" className="material-symbols-outlined text-lg">call</span>
                {assignment.office_contact.name} · {assignment.office_contact.phone}
              </a>
            </div>
          )}

          <div className="mt-space-md grid gap-3 sm:grid-cols-2">
            <div className="rounded-xl bg-surface-container-low p-space-md">
              <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">Residential blocks</p>
              <p className="mt-1 font-body-md font-semibold text-on-surface">{assignment.assigned_blocks || 'Not specified'}</p>
              {assignment.assigned_zone && <p className="mt-1 font-body-sm text-secondary">{assignment.assigned_zone}</p>}
            </div>
            <div className="rounded-xl bg-surface-container-low p-space-md">
              <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">Duty period</p>
              <p className="mt-1 font-body-md font-semibold text-on-surface">{formatPeriod(assignment.week_start_date, assignment.week_end_date)}</p>
              <p className="mt-1 font-body-sm text-secondary">{assignment.duty_office_location || 'KTR Administration Office'}</p>
              {assignment.consultation_hours && <p className="mt-1 font-body-sm text-secondary">{assignment.consultation_hours}</p>}
            </div>
          </div>
        </div>

        <div className="rounded-xl border border-surface-container p-space-md">
          <h3 className="mb-1 font-label-lg font-bold text-on-surface">Assigned personnel</h3>
          <PersonLine label="Originally assigned · Primary" person={assignment.primary_fellow} status={assignment.primary_status} />
          <PersonLine label="Replacement" person={assignment.replacement_fellow} status={assignment.replacement_status} />
          {assignment.standby_personnel.map((person, index) => (
            <PersonLine key={`${person.name}-${index}`} label={`Standby ${index + 1}`} person={person} status={person.status} />
          ))}
          {!assignment.standby_personnel.length && (
            <p className="py-3 text-sm text-secondary">No standby personnel assigned.</p>
          )}
        </div>
      </div>
    </section>
  );
}

function DutyRosterTable({ roster = [] }) {
  return (
    <section className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
      <header className="border-b border-surface-container px-5 py-4 sm:px-6">
        <h2 className="font-headline-sm font-bold text-on-surface">Semester Duty Roster</h2>
        <p className="mt-1 font-body-sm text-secondary">The current academic week is highlighted.</p>
      </header>
      <div className="overflow-x-auto">
        <table className="w-full min-w-[980px] text-left">
          <thead className="bg-surface-container-low font-label-sm uppercase tracking-wide text-secondary">
            <tr>
              <th className="px-4 py-3">Academic week</th>
              <th className="px-4 py-3">Duty period</th>
              <th className="px-4 py-3">Primary fellow</th>
              <th className="px-4 py-3">Replacement</th>
              <th className="px-4 py-3">Covered blocks</th>
              <th className="px-4 py-3">Contact channels</th>
              <th className="px-4 py-3">Duty status</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-surface-container font-body-sm">
            {roster.length ? roster.map((week) => (
              <tr className={week.is_current ? 'bg-primary-fixed/50' : ''} key={week.id ?? week.academic_week}>
                <td className="px-4 py-4 font-label-md font-bold text-on-surface">
                  Week {week.academic_week}
                  {week.is_current && <span className="ml-2 rounded-full bg-primary-container px-2 py-1 text-xs text-on-primary">Current</span>}
                </td>
                <td className="px-4 py-4 text-secondary">
                  <p>{week.duty_period || `Week ${week.academic_week}`}</p>
                  <p>{formatPeriod(week.week_start_date, week.week_end_date)}</p>
                </td>
                <td className="px-4 py-4 text-on-surface">
                  <p className="font-semibold">{week.primary_fellow}</p>
                  <p className="text-secondary">{week.primary_status}</p>
                </td>
                <td className="px-4 py-4 text-on-surface">
                  <p className="font-semibold">{week.replacement_fellow}</p>
                  <p className="text-secondary">{week.replacement_status}</p>
                </td>
                <td className="px-4 py-4 text-on-surface">{week.covered_blocks}</td>
                <td className="px-4 py-4 text-secondary">{week.contact_channel}</td>
                <td className="px-4 py-4">
                  <span className="rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface">
                    {week.status}
                  </span>
                  <p className="mt-1 text-secondary">{week.duty_status}</p>
                </td>
              </tr>
            )) : (
              <tr>
                <td className="px-4 py-8 text-center text-secondary" colSpan="7">
                  No assignments are available for this academic session yet.
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </section>
  );
}

export default function DutyRoster({
  academicSession = null,
  currentAssignment = null,
  semesterRoster = [],
  statusMessage = null,
  studentName = null,
}) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
          <div>
            <nav aria-label="Breadcrumb" className="mb-3 flex items-center gap-2 text-sm text-secondary">
              <Link className="hover:text-primary hover:underline" href="/student/dashboard">Dashboard</Link>
              <span aria-hidden="true">/</span>
              <span aria-current="page" className="font-semibold text-on-surface">Fellow Duty Roster</span>
            </nav>
            <p className="font-label-sm font-semibold uppercase tracking-wider text-primary">Kolej Tun Razak · Student Services</p>
            <h1 className="mt-1 font-headline-lg font-bold text-on-surface">Fellow Duty Roster</h1>
            <p className="mt-1 font-body-md text-secondary">
              {academicSession?.name ?? 'Academic session not configured'}
            </p>
          </div>
          <Link className="inline-flex w-fit items-center gap-2 rounded-lg border border-primary px-4 py-2 font-label-md font-semibold text-primary hover:bg-primary-fixed" href="/student/dashboard">
            Back to dashboard
          </Link>
        </header>

        {statusMessage && !currentAssignment && (
          <div className="rounded-lg bg-surface-container-low p-space-md font-body-md text-secondary" role="status">
            {statusMessage}
          </div>
        )}

        <CurrentDutyCard assignment={currentAssignment} />
        <DutyRosterTable roster={semesterRoster} />
      </div>
    </AppLayout>
  );
}
