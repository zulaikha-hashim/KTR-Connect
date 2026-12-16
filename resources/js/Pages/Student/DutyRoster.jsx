import { useState } from 'react';
import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

function initials(name = '') {
  return name.trim().split(/\s+/).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
}

function formatDate(value, options = { day: 'numeric', month: 'short' }) {
  if (!value) return '';
  const date = new Date(`${value}T12:00:00`);
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en-MY', options).format(date);
}

function formatPeriod(start, end) {
  return `${formatDate(start)} – ${formatDate(end, { day: 'numeric', month: 'short', year: 'numeric' })}`;
}

function FellowPhoto({ fellow }) {
  const [imageFailed, setImageFailed] = useState(false);

  if (!fellow.photo_url || imageFailed) {
    return (
      <div aria-hidden="true" className="flex h-28 w-28 shrink-0 items-center justify-center rounded-xl bg-primary-container font-headline-lg font-bold text-on-primary shadow-sm sm:h-36 sm:w-36">
        {initials(fellow.name)}
      </div>
    );
  }

  return (
    <img
      alt={`${fellow.name}`}
      className="h-28 w-28 shrink-0 rounded-xl object-cover shadow-sm sm:h-36 sm:w-36"
      onError={() => setImageFailed(true)}
      src={fellow.photo_url}
    />
  );
}

function InfoTile({ icon, label, value }) {
  return (
    <div className="flex min-h-20 items-start gap-3 rounded-xl bg-surface-container-low p-4">
      <span aria-hidden="true" className="material-symbols-outlined rounded-lg bg-surface-container-high p-2 text-primary">
        {icon}
      </span>
      <div className="min-w-0">
        <p className="text-xs font-semibold uppercase tracking-wide text-secondary">{label}</p>
        <p className="mt-1 break-words text-sm font-semibold text-on-surface">{value || 'Not available'}</p>
      </div>
    </div>
  );
}

function contactPhone(value) {
  return value?.replace(/[^\d+]/g, '') || '';
}

export default function DutyRoster({ currentAssignment, semesterLabel, semesterRoster = [], studentName = null }) {
  const contactAuthorized = Boolean(currentAssignment?.contact_authorized);
  const fellow = currentAssignment?.fellow;
  const whatsappNumber = contactAuthorized ? fellow?.whatsapp?.replace(/\D/g, '') : '';
  const hotlineNumber = contactAuthorized ? contactPhone(currentAssignment?.emergency_hotline) : '';

  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <div>
          <nav aria-label="Breadcrumb" className="mb-3 flex items-center gap-2 text-sm text-secondary">
            <Link className="hover:text-primary hover:underline" href="/student/dashboard">Dashboard</Link>
            <span aria-hidden="true">/</span>
            <span aria-current="page" className="font-semibold text-on-surface">Fellow Duty Roster</span>
          </nav>
          <h1 className="font-headline-lg font-bold text-on-surface">Fellow-In-Charge Duty Schedule</h1>
          <p className="mt-2 text-sm text-on-surface-variant">
            Find this week’s duty fellow, coverage area, office, and available contact information.
          </p>
        </div>

        {currentAssignment ? (
          <section className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
            <header className="flex flex-col gap-3 bg-primary px-5 py-4 text-on-primary sm:flex-row sm:items-center sm:justify-between sm:px-7">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wider text-on-primary/80">Official collegiate duty roster</p>
                <h2 className="mt-1 font-headline-sm font-bold">
                  Active Duty Fellow: Current Week (Week {currentAssignment.academic_week}: {formatPeriod(currentAssignment.week_start_date, currentAssignment.week_end_date)})
                </h2>
              </div>
              <span className="inline-flex w-fit shrink-0 items-center gap-2 rounded-full bg-tertiary-container px-3 py-1.5 text-xs font-bold text-on-tertiary">
                <span aria-hidden="true" className="h-2 w-2 rounded-full bg-tertiary-fixed-dim" />
                On Active Duty Today
              </span>
            </header>

            <div className="grid gap-5 p-4 sm:p-6 lg:grid-cols-[minmax(250px,0.8fr)_minmax(0,1.5fr)] lg:p-7">
              <div className="flex flex-col items-center text-center sm:flex-row sm:items-start sm:text-left lg:flex-col lg:items-center lg:text-center">
                <FellowPhoto fellow={fellow} />
                <div className="mt-4 sm:ml-4 sm:mt-0 lg:ml-0 lg:mt-4">
                  <span className="inline-flex rounded-full bg-primary-fixed px-3 py-1 text-xs font-bold text-on-primary-fixed">
                    {fellow.position}
                  </span>
                  <h3 className="mt-2 font-headline-lg font-bold text-on-surface">{fellow.name}</h3>
                  {fellow.faculty_department && (
                    <p className="mt-1 text-sm text-on-surface-variant">{fellow.faculty_department}</p>
                  )}
                  {fellow.email && (
                    <a className="mt-2 inline-flex break-all text-sm text-primary hover:underline" href={`mailto:${fellow.email}`}>
                      <span aria-hidden="true" className="material-symbols-outlined mr-1 text-base">mail</span>
                      {fellow.email}
                    </a>
                  )}
                </div>
              </div>

              <div className="space-y-4">
                <div className="grid gap-3 sm:grid-cols-2">
                  <InfoTile icon="apartment" label="Assigned residential zone" value={`${currentAssignment.assigned_zone} · ${currentAssignment.assigned_blocks}`} />
                  <InfoTile icon="location_on" label="Duty office location" value={currentAssignment.duty_office_location} />
                  <InfoTile icon="schedule" label="Office consultation hours" value={currentAssignment.consultation_hours} />
                  <InfoTile
                    icon="emergency"
                    label="Urgent emergency hotline"
                    value={contactAuthorized ? currentAssignment.emergency_hotline : 'Contact details unavailable for student display'}
                  />
                </div>

                {(whatsappNumber || hotlineNumber) && (
                  <div className="flex flex-col gap-3 sm:flex-row">
                    {whatsappNumber && (
                      <a
                        className="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg bg-tertiary-container px-4 py-3 text-sm font-bold text-on-tertiary shadow-sm transition hover:opacity-90"
                        href={`https://wa.me/${whatsappNumber}`}
                        rel="noreferrer"
                        target="_blank"
                      >
                        <span aria-hidden="true" className="material-symbols-outlined text-lg">chat</span>
                        Chat on WhatsApp
                      </a>
                    )}
                    {hotlineNumber && (
                      <a
                        className="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg bg-primary-container px-4 py-3 text-sm font-bold text-on-primary shadow-sm transition hover:opacity-90"
                        href={`tel:${hotlineNumber}`}
                      >
                        <span aria-hidden="true" className="material-symbols-outlined text-lg">call</span>
                        Call Hotline
                      </a>
                    )}
                  </div>
                )}
              </div>
            </div>
          </section>
        ) : (
          <section className="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm sm:p-8">
            <div className="flex items-start gap-4">
              <span aria-hidden="true" className="material-symbols-outlined rounded-xl bg-primary-fixed p-3 text-primary">info</span>
              <div>
                <h2 className="font-headline-sm font-bold text-on-surface">Duty fellow information unavailable</h2>
                <p className="mt-2 text-sm leading-6 text-on-surface-variant">
                  Fellow-in-charge information is currently unavailable for this week. Please contact KTR Pejabat Am at extension 30128.
                </p>
                <a className="mt-4 inline-flex items-center gap-2 font-semibold text-primary hover:underline" href="tel:30128">
                  <span aria-hidden="true" className="material-symbols-outlined text-lg">call</span>
                  Call extension 30128
                </a>
              </div>
            </div>
          </section>
        )}

        <section className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
          <header className="flex flex-col gap-2 border-b border-surface-container px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
              <h2 className="font-headline-sm font-bold text-on-surface">Semester Duty Roster Schedule</h2>
              <p className="mt-1 text-sm text-secondary">{semesterLabel || 'Current semester'} · 14-week fellow rotation</p>
            </div>
            <span className="inline-flex items-center gap-2 text-xs font-semibold text-secondary">
              <span aria-hidden="true" className="h-2.5 w-2.5 rounded-full bg-primary" />
              Current week highlighted
            </span>
          </header>

          <div className="overflow-x-auto">
            <table className="w-full min-w-[760px] border-collapse text-left text-sm">
              <thead className="bg-surface-container-low text-xs uppercase tracking-wide text-secondary">
                <tr>
                  <th className="px-4 py-3 font-semibold">Academic week</th>
                  <th className="px-4 py-3 font-semibold">Duty period</th>
                  <th className="px-4 py-3 font-semibold">Assigned fellow</th>
                  <th className="px-4 py-3 font-semibold">Covered blocks</th>
                  <th className="px-4 py-3 font-semibold">Contact channel</th>
                  <th className="px-4 py-3 font-semibold">Status</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-surface-container">
                {semesterRoster.length ? semesterRoster.map((week) => (
                  <tr className={week.is_current ? 'bg-primary-fixed/60' : 'bg-surface-container-lowest'} key={week.academic_week}>
                    <td className="px-4 py-4 font-semibold text-on-surface">Week {week.academic_week}</td>
                    <td className="px-4 py-4 text-on-surface-variant">{formatPeriod(week.week_start_date, week.week_end_date)}</td>
                    <td className="px-4 py-4 font-semibold text-on-surface">{week.assigned_fellow}</td>
                    <td className="px-4 py-4 text-on-surface-variant">{week.covered_blocks}</td>
                    <td className="px-4 py-4 text-on-surface-variant">{week.contact_channel}</td>
                    <td className="px-4 py-4">
                      <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${
                        week.is_current
                          ? 'bg-primary-container text-on-primary'
                          : 'bg-surface-container text-on-surface-variant'
                      }`}>
                        {week.status}
                      </span>
                    </td>
                  </tr>
                )) : (
                  <tr>
                    <td className="px-4 py-8 text-center text-secondary" colSpan="6">
                      No semester duty roster has been published yet.
                    </td>
                  </tr>
                )}
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </AppLayout>
  );
}
