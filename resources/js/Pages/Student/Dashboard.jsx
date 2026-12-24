import AppLayout from '../../Components/AppLayout';
import CollegeOrganizationChart from '../../Components/CollegeOrganizationChart';
import { Link } from '@inertiajs/react';
import { useState } from 'react';

function formatActivityDate(value) {
  if (!value) return 'Date to be announced';

  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Date to be announced'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function FellowPhoto({ person }) {
  const [imageFailed, setImageFailed] = useState(false);

  if (!person?.photo_url || imageFailed) {
    return (
      <div aria-hidden="true" className="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-primary-fixed font-headline-sm font-bold text-primary">
        {person?.name?.trim()?.[0]?.toUpperCase() ?? '?'}
      </div>
    );
  }

  return (
    <img
      alt={person.name}
      className="h-16 w-16 shrink-0 rounded-full object-cover"
      onError={() => setImageFailed(true)}
      src={person.photo_url}
    />
  );
}

function FellowDutySection({ currentDuty }) {
  const active = currentDuty?.active_fellow;

  return (
    <section className="rounded-2xl bg-surface-container-lowest p-5 shadow-sm">
      <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
        <div className="min-w-0 flex-1">
          <div className="mb-3 flex flex-wrap items-center gap-2">
            <h2 className="font-headline-sm font-bold text-on-surface">Fellow-in-Charge This Week</h2>
            {currentDuty && (
              <span className="rounded-full bg-primary-fixed px-3 py-1 text-xs font-semibold text-primary">
                Week {currentDuty.academic_week} · {currentDuty.duty_period || `${currentDuty.week_start_date} – ${currentDuty.week_end_date}`}
              </span>
            )}
          </div>

          {currentDuty ? (
            <div className="grid gap-4 xl:grid-cols-[minmax(0,1.1fr)_minmax(280px,0.9fr)]">
              <div className="rounded-xl border border-surface-container p-4">
                {active ? (
                  <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <FellowPhoto person={active} />
                    <div className="min-w-0">
                      <p className="font-label-sm font-semibold uppercase tracking-wide text-primary">{currentDuty.active_role} · Currently active</p>
                      <p className="mt-1 truncate font-label-lg font-bold text-on-surface">{active.name}</p>
                      <p className="font-body-sm text-secondary">{active.role} · {active.status}</p>
                      {active.email && <a className="mt-1 block break-all text-sm text-primary hover:underline" href={`mailto:${active.email}`}>{active.email}</a>}
                      {active.phone && <a className="mt-1 block text-sm text-primary hover:underline" href={`tel:${active.phone}`}>{active.phone}</a>}
                      {active.whatsapp && (
                        <a
                          className="mt-1 block text-sm text-primary hover:underline"
                          href={`https://wa.me/${active.whatsapp.replace(/\D/g, '')}`}
                          rel="noreferrer"
                          target="_blank"
                        >
                          WhatsApp
                        </a>
                      )}
                      {currentDuty.emergency_hotline && (
                        <a className="mt-1 block text-sm font-semibold text-primary hover:underline" href={`tel:${currentDuty.emergency_hotline}`}>
                          Duty hotline · {currentDuty.emergency_hotline}
                        </a>
                      )}
                    </div>
                  </div>
                ) : (
                  <div>
                    <p className="font-label-md font-bold text-on-surface">No duty personnel are available</p>
                    <p className="mt-1 text-sm text-secondary">The primary Fellow, replacement, and standby personnel are unavailable.</p>
                    <a className="mt-2 inline-flex font-label-md font-semibold text-primary hover:underline" href={`tel:${currentDuty.office_contact.phone_link}`}>
                      {currentDuty.office_contact.name} · {currentDuty.office_contact.phone}
                    </a>
                  </div>
                )}
                {active && currentDuty.active_role !== 'Primary Fellow' && (
                  <p className="mt-3 rounded-lg bg-surface-container-low p-3 text-sm text-on-surface">
                    Originally assigned: <strong>{currentDuty.primary_fellow?.name ?? 'Personnel no longer available'}</strong>
                  </p>
                )}
                {!currentDuty.contact_details_visible && (
                  <p className="mt-2 text-xs text-secondary">Direct contact details are not published.</p>
                )}
              </div>

              <div className="space-y-2">
                <p className="text-sm text-on-surface">
                  <strong>Covered blocks:</strong> {currentDuty.assigned_blocks || 'Not specified'}
                </p>
                <p className="text-sm text-on-surface">
                  <strong>Primary availability:</strong> {currentDuty.primary_status}
                </p>
                <p className="text-sm text-on-surface">
                  <strong>Replacement:</strong> {currentDuty.replacement_fellow?.name ?? 'Not assigned'} ({currentDuty.replacement_status})
                </p>
                {currentDuty.standby_personnel.length > 0 && (
                  <div className="text-sm text-on-surface">
                    <strong>Standby:</strong>
                    <ul className="mt-1 list-inside list-disc text-secondary">
                      {currentDuty.standby_personnel.map((person, index) => (
                        <li key={`${person.name}-${index}`}>{person.name} · {person.status}</li>
                      ))}
                    </ul>
                  </div>
                )}
                <p className="text-sm text-secondary">{currentDuty.duty_office_location} · {currentDuty.consultation_hours}</p>
              </div>
            </div>
          ) : (
            <p className="text-sm text-secondary">No duty assignment is published for the current week.</p>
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
    </section>
  );
}

export default function StudentDashboard({
  activities = [],
  currentDuty = null,
  orgMembers = [],
  studentName = null,
}) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">{studentName ? `Welcome, ${studentName}` : 'Kolej Tun Razak · UTM'}</p>
          <h1 className="mt-2 text-3xl font-bold tracking-tight">Student dashboard</h1>
          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">Upcoming approved activities and registration information.</p>
        </header>

        <FellowDutySection currentDuty={currentDuty} />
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
