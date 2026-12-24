import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';

const availabilityStatuses = ['Available', 'Unavailable', 'On Standby'];

const emptyAssignment = (sessionId) => ({
  academic_session_id: sessionId ?? '',
  academic_week: '',
  duty_period: '',
  week_start_date: '',
  week_end_date: '',
  fellow_id: '',
  replacement_fellow_id: '',
  primary_status: 'Available',
  replacement_status: 'Available',
  standby_assignments: [],
  assigned_zone: '',
  assigned_blocks: '',
  duty_office_location: 'KTR Administration Office',
  consultation_hours: '',
  emergency_hotline: '',
  show_contact_details: true,
});

function FieldError({ message }) {
  return message ? <p className="mt-1 text-sm text-error" role="alert">{message}</p> : null;
}

function PersonLabel({ person }) {
  return person
    ? `${person.name} · ${person.role}`
    : 'Personnel no longer available';
}

function PersonAvatar({ person }) {
  const [imageUnavailable, setImageUnavailable] = useState(false);
  const initials = person?.name
    ?.trim()
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
    .toUpperCase() || '—';

  if (!person?.photo_url || imageUnavailable) {
    return (
      <div aria-hidden="true" className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-primary-fixed font-label-lg font-bold text-primary">
        {initials}
      </div>
    );
  }

  return (
    <img
      alt=""
      className="h-14 w-14 shrink-0 rounded-full object-cover"
      onError={() => setImageUnavailable(true)}
      src={person.photo_url}
    />
  );
}

function AvailabilityBadge({ status }) {
  const statusStyles = {
    Available: 'bg-tertiary-container text-on-tertiary',
    Unavailable: 'bg-error-container text-error',
    'On Standby': 'bg-primary-fixed text-primary',
  };

  return (
    <span className={`inline-flex w-fit items-center rounded-full px-2.5 py-1 font-label-sm font-semibold ${statusStyles[status] ?? 'bg-surface-container text-secondary'}`}>
      {status ?? 'Not assigned'}
    </span>
  );
}

function ScheduleStatusBadge({ status }) {
  const statusStyles = {
    Completed: 'bg-surface-container text-secondary',
    Current: 'bg-primary-container text-on-primary',
    Upcoming: 'bg-surface-container-high text-on-surface',
    Unassigned: 'border border-dashed border-outline-variant bg-surface-container-low text-secondary',
  };

  return (
    <span className={`inline-flex w-fit rounded-full px-2.5 py-1 font-label-sm font-semibold ${statusStyles[status] ?? 'bg-surface-container text-secondary'}`}>
      {status}
    </span>
  );
}

function DutyPersonCard({ label, person, status, isActive = false }) {
  return (
    <article className={`flex min-w-0 items-center gap-3 rounded-xl border p-3 ${isActive ? 'border-primary bg-primary-fixed/40' : 'border-surface-container bg-surface-container-lowest'}`}>
      <PersonAvatar key={person?.name ?? label} person={person} />
      <div className="min-w-0 flex-1">
        <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">{label}</p>
        <p className="mt-0.5 truncate font-label-md font-bold text-on-surface">{person?.name ?? 'Not assigned'}</p>
        {person?.role && <p className="truncate text-sm text-secondary">{person.role}</p>}
        <div className="mt-2 flex flex-wrap items-center gap-2">
          <AvailabilityBadge status={status ?? person?.status} />
          {isActive && (
            <span className="inline-flex items-center gap-1 font-label-sm font-bold text-primary">
              <span aria-hidden="true" className="material-symbols-outlined text-base">bolt</span>
              Active now
            </span>
          )}
        </div>
      </div>
    </article>
  );
}

function SummaryCard({ label, value, detail, icon }) {
  return (
    <article className="flex min-w-0 items-start justify-between gap-3 rounded-xl border border-surface-container bg-surface-container-lowest p-space-md shadow-sm">
      <div className="min-w-0">
        <p className="font-label-sm font-semibold text-secondary">{label}</p>
        <p className="mt-2 font-headline-lg font-bold leading-none text-on-surface">{value ?? '—'}</p>
        <p className="mt-2 text-xs leading-relaxed text-secondary">{detail}</p>
      </div>
      <span aria-hidden="true" className="material-symbols-outlined rounded-lg bg-primary-fixed p-2 text-primary">{icon}</span>
    </article>
  );
}

export default function FellowDutyManagement({
  sessions = [],
  selectedSessionId = null,
  fellows = [],
  standbyPersonnel = [],
  assignments = [],
  rosterWeeks = [],
  currentAssignment = null,
  currentAssignmentId = null,
  currentAcademicWeek = null,
  statistics = null,
  adminName = 'Administrator',
  successMessage = null,
}) {
  const [isFormOpen, setIsFormOpen] = useState(false);
  const [editingAssignment, setEditingAssignment] = useState(null);
  const form = useForm(emptyAssignment(selectedSessionId));
  const selectedSession = sessions.find((session) => String(session.id) === String(selectedSessionId));

  const selectSession = (event) => {
    setIsFormOpen(false);
    setEditingAssignment(null);
    router.get('/admin/fellow-duty', { session: event.target.value }, {
      preserveScroll: true,
      preserveState: false,
    });
  };

  const startCreate = (academicWeek = '') => {
    setEditingAssignment(null);
    form.setData({
      ...emptyAssignment(selectedSessionId),
      academic_week: academicWeek,
      duty_period: academicWeek ? `Week ${academicWeek}` : '',
    });
    form.clearErrors();
    setIsFormOpen(true);
  };

  const startEdit = (assignment) => {
    setEditingAssignment(assignment);
    form.clearErrors();
    form.setData({
      academic_session_id: selectedSessionId,
      academic_week: assignment.academic_week,
      duty_period: assignment.duty_period ?? '',
      week_start_date: assignment.week_start_date ?? '',
      week_end_date: assignment.week_end_date ?? '',
      fellow_id: assignment.fellow_id ?? '',
      replacement_fellow_id: assignment.replacement_fellow_id ?? '',
      primary_status: assignment.primary_status ?? 'Available',
      replacement_status: assignment.replacement_status ?? 'Available',
      standby_assignments: assignment.standby_assignments.map((person) => ({
        pic_directory_id: person.id,
        status: person.status,
      })),
      assigned_zone: assignment.assigned_zone ?? '',
      assigned_blocks: assignment.assigned_blocks ?? '',
      duty_office_location: assignment.duty_office_location ?? '',
      consultation_hours: assignment.consultation_hours ?? '',
      emergency_hotline: assignment.emergency_hotline ?? '',
      show_contact_details: assignment.show_contact_details,
    });
    setIsFormOpen(true);
  };

  const closeForm = () => {
    setIsFormOpen(false);
    setEditingAssignment(null);
    form.reset();
    form.clearErrors();
  };

  const submit = (event) => {
    event.preventDefault();
    const options = {
      preserveScroll: true,
      onSuccess: () => closeForm(),
    };

    if (editingAssignment) {
      form.put(`/admin/fellow-duty/${editingAssignment.id}`, options);
    } else {
      form.post('/admin/fellow-duty', options);
    }
  };

  const removeAssignment = (assignment) => {
    if (!window.confirm(`Delete the duty assignment for Week ${assignment.academic_week}?`)) {
      return;
    }

    router.delete(`/admin/fellow-duty/${assignment.id}`, { preserveScroll: true });
  };

  const addStandby = () => {
    form.setData('standby_assignments', [
      ...form.data.standby_assignments,
      { pic_directory_id: '', status: 'On Standby' },
    ]);
  };

  const updateStandby = (index, key, value) => {
    form.setData('standby_assignments', form.data.standby_assignments.map((person, personIndex) => (
      personIndex === index ? { ...person, [key]: value } : person
    )));
  };

  const removeStandby = (index) => {
    form.setData('standby_assignments', form.data.standby_assignments.filter((_, personIndex) => personIndex !== index));
  };

  return (
    <AppLayout
      profile={{ name: adminName, description: 'Collegiate Administrator' }}
      sessionLabel={`Academic Session: ${selectedSession?.name ?? 'Not configured'}`}
    >
      <div className="mx-auto w-full max-w-[1800px] pb-space-xl">
        <header className="mb-space-lg flex flex-col justify-between gap-space-md border-b border-surface-container pb-space-md sm:flex-row sm:items-end">
          <div>
            <div className="mb-1 flex items-center gap-2">
              <span className="font-label-sm uppercase tracking-wider text-secondary">Collegiate Administration</span>
              <span aria-hidden="true" className="h-1 w-1 rounded-full bg-secondary" />
              <span className="font-code text-code text-primary">Fellow Duty Management</span>
            </div>
            <h1 className="font-headline-lg font-bold tracking-tight text-on-surface">Fellow Duty Management</h1>
            <p className="mt-1 max-w-3xl font-body-md text-secondary">
              Assign and maintain the weekly fellow duty roster for each academic session.
            </p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Link
              className="inline-flex items-center gap-1 rounded-lg border border-primary px-3 py-2 font-label-md font-semibold text-primary hover:bg-primary-fixed"
              href="/admin/pic-directory"
            >
              + Add New Fellow
            </Link>
            <button
              className="rounded-lg bg-primary px-4 py-2 font-label-md font-semibold text-on-primary disabled:cursor-not-allowed disabled:opacity-50"
              disabled={!selectedSession}
              onClick={() => startCreate()}
              type="button"
            >
              Add duty assignment
            </button>
          </div>
        </header>

        {successMessage && (
          <div className="mb-space-md rounded-lg bg-tertiary-container p-space-md font-body-md text-on-tertiary" role="status">
            {successMessage}
          </div>
        )}

        <section className="mb-space-lg grid gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
          <div>
            <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="duty-session">
              Academic session
            </label>
            <select
              className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface sm:max-w-md"
              id="duty-session"
              onChange={selectSession}
              value={selectedSessionId ?? ''}
            >
              <option value="">Select an academic session</option>
              {sessions.map((session) => (
                <option key={session.id} value={session.id}>
                  {session.name}{session.is_current ? ' (Current)' : ''}
                </option>
              ))}
            </select>
          </div>
          {selectedSession && (
            <p className="font-body-sm text-secondary">
              {fellows.length} eligible Fellow{fellows.length === 1 ? '' : 's'} · {standbyPersonnel.length} standby option{standbyPersonnel.length === 1 ? '' : 's'}
            </p>
          )}
        </section>

        {!sessions.length && (
          <div className="mb-space-lg flex flex-col gap-3 rounded-xl border border-dashed border-outline-variant bg-surface-container-lowest p-space-md sm:flex-row sm:items-center sm:justify-between">
            <p className="font-body-sm text-secondary">
              No academic sessions are configured. Dashboard sections remain available, but session-based values and assignments will appear after a session is added.
            </p>
            <Link className="w-fit font-label-md font-semibold text-primary hover:underline" href="/admin/pic-directory">
              Open PIC Directory Management
            </Link>
          </div>
        )}

        <section aria-label="Fellow duty statistics" className="mb-space-lg grid grid-cols-1 gap-space-md sm:grid-cols-2 xl:grid-cols-4">
          <SummaryCard
            detail={selectedSession
              ? 'PIC Directory Fellows linked to this academic session'
              : 'Select an academic session to load Fellow records'}
            icon="groups"
            label="Total fellows assigned"
            value={statistics?.total_fellows_assigned}
          />
          <SummaryCard
            detail={statistics?.currently_available_fellows === null || !selectedSession
              ? 'Availability is shown when a current-week assignment exists'
              : 'Available or on standby for the current duty week'}
            icon="how_to_reg"
            label="Currently available fellows"
            value={statistics?.currently_available_fellows}
          />
          <SummaryCard
            detail={selectedSession
              ? 'Unique academic weeks with a saved duty assignment'
              : 'No session selected'}
            icon="event_available"
            label="Assigned academic weeks"
            value={statistics?.assigned_academic_weeks}
          />
          <SummaryCard
            detail={statistics?.latest_academic_week
              ? `Unassigned gaps from Week 1 through latest saved Week ${statistics.latest_academic_week}`
              : 'No academic-week range is available yet'}
            icon="event_busy"
            label="Unassigned academic weeks"
            value={statistics?.unassigned_academic_weeks}
          />
        </section>

        <section aria-labelledby="current-duty-heading" className="mb-space-lg overflow-hidden rounded-xl border border-surface-container bg-surface-container-lowest shadow-sm">
          <header className="flex flex-col gap-3 bg-primary px-space-md py-space-md text-on-primary sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p className="font-label-sm font-semibold uppercase tracking-wide text-on-primary/75">
                {selectedSession?.name ?? 'No academic session selected'}
              </p>
              <h2 className="mt-1 font-headline-sm font-bold" id="current-duty-heading">Current Week Duty Assignment</h2>
              <p className="mt-1 font-body-sm text-on-primary/80">
                {currentAssignment
                  ? `Week ${currentAssignment.academic_week} · ${currentAssignment.duty_period || 'Duty period not labeled'}${currentAssignment.week_start_date && currentAssignment.week_end_date ? ` · ${currentAssignment.week_start_date} – ${currentAssignment.week_end_date}` : ''}`
                  : currentAcademicWeek
                    ? `Week ${currentAcademicWeek} · No duty period assigned`
                    : 'Current academic week and duty period are not configured'}
              </p>
            </div>
            <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-surface-container-lowest px-3 py-1.5 font-label-sm font-bold text-primary">
              {currentAssignment?.active_fellow
                ? `${currentAssignment.active_role} on duty`
                : currentAssignment
                  ? 'No available duty personnel'
                  : 'Not assigned'}
            </span>
          </header>

          <div className="space-y-space-md p-space-md">
            {currentAssignment?.active_fellow ? (
              <p className="rounded-lg bg-primary-fixed/50 px-3 py-2 font-body-sm text-on-surface">
                <strong>{currentAssignment.active_fellow.name}</strong> is currently active as the {currentAssignment.active_role.toLowerCase()}.
                {currentAssignment.active_role !== 'Primary Fellow' && currentAssignment.primary_fellow?.name && (
                  <> Originally assigned: <strong>{currentAssignment.primary_fellow.name}</strong>.</>
                )}
              </p>
            ) : (
              <p className="rounded-lg bg-surface-container-low px-3 py-2 font-body-sm text-secondary">
                {currentAssignment
                  ? 'No assigned duty personnel are currently available.'
                  : selectedSession
                    ? 'No duty assignment is published for the current week. Personnel roles are shown as not assigned.'
                    : 'Select an academic session to load the current duty assignment.'}
              </p>
            )}

            <div className="grid gap-space-sm lg:grid-cols-3">
              <DutyPersonCard
                isActive={currentAssignment?.active_role === 'Primary Fellow'}
                label="Primary Fellow in Charge"
                person={currentAssignment?.primary_fellow ?? null}
                status={currentAssignment
                  ? (currentAssignment.primary_fellow?.role ? currentAssignment.primary_status : 'Unavailable')
                  : 'Not assigned'}
              />
              <DutyPersonCard
                isActive={currentAssignment?.active_role === 'Replacement Fellow'}
                label="Replacement fellow"
                person={currentAssignment?.replacement_fellow ?? null}
                status={currentAssignment?.replacement_fellow
                  ? currentAssignment.replacement_status
                  : 'Not assigned'}
              />
              <div className="space-y-2 rounded-xl border border-surface-container bg-surface-container-lowest p-3">
                <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">Standby personnel</p>
                {currentAssignment?.standby_personnel?.length ? (
                  currentAssignment.standby_personnel.map((person, index) => (
                    <DutyPersonCard
                      isActive={currentAssignment.active_role === 'Standby Personnel'
                        && currentAssignment.active_fellow?.name === person.name}
                      key={`${person.name}-${index}`}
                      label="Standby"
                      person={person}
                      status={person.status}
                    />
                  ))
                ) : (
                  <DutyPersonCard label="Standby personnel" person={null} status="Not assigned" />
                )}
              </div>
            </div>

            <div className="flex flex-col gap-3 rounded-xl bg-surface-container-low p-space-md sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p className="font-label-sm font-semibold uppercase tracking-wide text-secondary">Covered residential blocks</p>
                <p className="mt-1 font-label-md font-bold text-on-surface">{currentAssignment?.assigned_blocks || 'Not assigned'}</p>
                {currentAssignment?.assigned_zone && <p className="mt-0.5 text-sm text-secondary">{currentAssignment.assigned_zone}</p>}
              </div>
              <button
                className="inline-flex w-fit items-center gap-2 rounded-lg border border-primary px-3 py-2 font-label-md font-semibold text-primary hover:bg-primary-fixed disabled:cursor-not-allowed disabled:opacity-50"
                disabled={!selectedSession || !currentAssignmentId}
                onClick={() => {
                  const assignment = assignments.find((item) => item.id === currentAssignmentId);
                  if (assignment) startEdit(assignment);
                }}
                type="button"
              >
                <span aria-hidden="true" className="material-symbols-outlined text-lg">edit</span>
                Edit current assignment
              </button>
            </div>
          </div>
        </section>

        {isFormOpen && (
          <section className="mb-space-lg rounded-xl bg-surface-container-lowest p-space-md shadow-sm sm:p-space-lg">
            <div className="mb-space-md flex items-start justify-between gap-3">
              <div>
                <h2 className="font-headline-sm font-bold text-on-surface">
                  {editingAssignment ? 'Edit duty assignment' : 'Add duty assignment'}
                </h2>
                <p className="mt-1 font-body-sm text-secondary">
                  Personnel options are limited to eligible PIC Directory records for {selectedSession?.name}.
                </p>
              </div>
              <button className="rounded-lg px-3 py-2 font-label-md text-secondary hover:bg-surface-container" onClick={closeForm} type="button">
                Cancel
              </button>
            </div>

            <form className="space-y-space-lg" onSubmit={submit}>
              <input name="academic_session_id" type="hidden" value={form.data.academic_session_id} />
              <div className="grid gap-space-md sm:grid-cols-2 lg:grid-cols-4">
                <div>
                  <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="academic-week">Academic week</label>
                  <input
                    className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                    id="academic-week"
                    max="52"
                    min="1"
                    onChange={(event) => form.setData('academic_week', event.target.value)}
                    required
                    type="number"
                    value={form.data.academic_week}
                  />
                  <FieldError message={form.errors.academic_week} />
                </div>
                <div>
                  <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="duty-period">Duty period</label>
                  <input
                    className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                    id="duty-period"
                    maxLength="100"
                    onChange={(event) => form.setData('duty_period', event.target.value)}
                    placeholder="Week 1 · 8–14 Sep"
                    required
                    value={form.data.duty_period}
                  />
                  <FieldError message={form.errors.duty_period} />
                </div>
                <div>
                  <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="week-start">Period starts</label>
                  <input
                    className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                    id="week-start"
                    onChange={(event) => form.setData('week_start_date', event.target.value)}
                    required
                    type="date"
                    value={form.data.week_start_date}
                  />
                  <FieldError message={form.errors.week_start_date} />
                </div>
                <div>
                  <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="week-end">Period ends</label>
                  <input
                    className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                    id="week-end"
                    onChange={(event) => form.setData('week_end_date', event.target.value)}
                    required
                    type="date"
                    value={form.data.week_end_date}
                  />
                  <FieldError message={form.errors.week_end_date} />
                </div>
              </div>

              <div className="grid gap-space-md lg:grid-cols-2">
                <section className="space-y-space-md rounded-lg bg-surface-container-low p-space-md">
                  <h3 className="font-label-lg font-bold text-on-surface">Primary Fellow in Charge</h3>
                  <div>
                    <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="primary-fellow">Fellow</label>
                    <select
                      className="w-full rounded-lg bg-surface-container-lowest px-3 py-2 text-on-surface"
                      id="primary-fellow"
                      onChange={(event) => form.setData('fellow_id', event.target.value)}
                      required
                      value={form.data.fellow_id}
                    >
                      <option value="">Select a Fellow</option>
                      {fellows.map((person) => (
                        <option key={person.id} value={person.id}>{PersonLabel({ person })}</option>
                      ))}
                    </select>
                    <FieldError message={form.errors.fellow_id} />
                  </div>
                  <div>
                    <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="primary-status">Availability</label>
                    <select
                      className="w-full rounded-lg bg-surface-container-lowest px-3 py-2 text-on-surface"
                      id="primary-status"
                      onChange={(event) => form.setData('primary_status', event.target.value)}
                      value={form.data.primary_status}
                    >
                      {availabilityStatuses.map((status) => <option key={status}>{status}</option>)}
                    </select>
                  </div>
                </section>

                <section className="space-y-space-md rounded-lg bg-surface-container-low p-space-md">
                  <h3 className="font-label-lg font-bold text-on-surface">Replacement Fellow</h3>
                  <div>
                    <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="replacement-fellow">Fellow</label>
                    <select
                      className="w-full rounded-lg bg-surface-container-lowest px-3 py-2 text-on-surface"
                      id="replacement-fellow"
                      onChange={(event) => form.setData('replacement_fellow_id', event.target.value)}
                      value={form.data.replacement_fellow_id}
                    >
                      <option value="">No replacement assigned</option>
                      {fellows.map((person) => (
                        <option key={person.id} value={person.id}>{PersonLabel({ person })}</option>
                      ))}
                    </select>
                    <FieldError message={form.errors.replacement_fellow_id} />
                  </div>
                  <div>
                    <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor="replacement-status">Availability</label>
                    <select
                      className="w-full rounded-lg bg-surface-container-lowest px-3 py-2 text-on-surface"
                      id="replacement-status"
                      onChange={(event) => form.setData('replacement_status', event.target.value)}
                      value={form.data.replacement_status}
                    >
                      {availabilityStatuses.map((status) => <option key={status}>{status}</option>)}
                    </select>
                  </div>
                </section>
              </div>

              <section className="space-y-space-md rounded-lg border border-surface-container p-space-md">
                <div className="flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <h3 className="font-label-lg font-bold text-on-surface">Standby personnel</h3>
                    <p className="mt-1 font-body-sm text-secondary">Includes session-linked Fellows, Staff, Head Fellows, and Principals.</p>
                  </div>
                  <button className="rounded-lg bg-surface-container-high px-3 py-2 font-label-md font-semibold text-on-surface hover:bg-surface-variant" onClick={addStandby} type="button">
                    Add standby
                  </button>
                </div>
                {form.data.standby_assignments.map((person, index) => (
                  <div className="grid gap-space-sm sm:grid-cols-[minmax(0,1fr)_minmax(150px,0.6fr)_auto]" key={`standby-${index}`}>
                    <div>
                      <label className="sr-only" htmlFor={`standby-person-${index}`}>Standby personnel {index + 1}</label>
                      <select
                        className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                        id={`standby-person-${index}`}
                        onChange={(event) => updateStandby(index, 'pic_directory_id', event.target.value)}
                        required
                        value={person.pic_directory_id}
                      >
                        <option value="">Select standby personnel</option>
                        {standbyPersonnel.map((candidate) => (
                          <option key={candidate.id} value={candidate.id}>{PersonLabel({ person: candidate })}</option>
                        ))}
                      </select>
                    </div>
                    <div>
                      <label className="sr-only" htmlFor={`standby-status-${index}`}>Availability for standby personnel {index + 1}</label>
                      <select
                        className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                        id={`standby-status-${index}`}
                        onChange={(event) => updateStandby(index, 'status', event.target.value)}
                        value={person.status}
                      >
                        {availabilityStatuses.map((status) => <option key={status}>{status}</option>)}
                      </select>
                    </div>
                    <button className="rounded-lg px-3 py-2 font-label-md font-semibold text-error hover:bg-error-container" onClick={() => removeStandby(index)} type="button">
                      Remove
                    </button>
                  </div>
                ))}
                <FieldError message={form.errors.standby_assignments} />
              </section>

              <div className="grid gap-space-md sm:grid-cols-2">
                {[
                  ['assigned_zone', 'Residential zone', 'TR residential blocks'],
                  ['assigned_blocks', 'Covered blocks', 'TR-A, TR-B'],
                  ['duty_office_location', 'Duty office location', 'KTR Administration Office'],
                  ['consultation_hours', 'Duty / consultation hours', '6:00 PM – 11:00 PM'],
                  ['emergency_hotline', 'Emergency hotline (optional)', ''],
                ].map(([key, label, placeholder]) => (
                  <div key={key}>
                    <label className="mb-1 block font-label-sm font-semibold text-secondary" htmlFor={key}>{label}</label>
                    <input
                      className="w-full rounded-lg bg-surface-container-low px-3 py-2 text-on-surface"
                      id={key}
                      onChange={(event) => form.setData(key, event.target.value)}
                      placeholder={placeholder}
                      required={key !== 'emergency_hotline' && key !== 'assigned_zone'}
                      value={form.data[key]}
                    />
                    <FieldError message={form.errors[key]} />
                  </div>
                ))}
              </div>

              <label className="inline-flex items-center gap-2 font-body-sm text-on-surface">
                <input
                  checked={form.data.show_contact_details}
                  onChange={(event) => form.setData('show_contact_details', event.target.checked)}
                  type="checkbox"
                />
                Show fellow contact details to students
              </label>

              <div className="flex flex-wrap justify-end gap-2 border-t border-surface-container pt-space-md">
                <button className="rounded-lg px-4 py-2 font-label-md font-semibold text-secondary hover:bg-surface-container" onClick={closeForm} type="button">
                  Cancel
                </button>
                <button
                  className="rounded-lg bg-primary px-5 py-2 font-label-md font-semibold text-on-primary disabled:opacity-60"
                  disabled={form.processing}
                  type="submit"
                >
                  {form.processing ? 'Saving…' : editingAssignment ? 'Save changes' : 'Create assignment'}
                </button>
              </div>
            </form>
          </section>
        )}

        <section className="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
            <div className="flex flex-col justify-between gap-2 border-b border-surface-container px-space-md py-space-md sm:flex-row sm:items-center">
              <div>
                <h2 className="font-headline-sm font-bold text-on-surface">Semester duty roster</h2>
                <p className="mt-1 font-body-sm text-secondary">
                  {selectedSession?.name ?? 'Select a session to load the semester roster'}
                  {selectedSession && ` · ${assignments.length} assigned week${assignments.length === 1 ? '' : 's'}`}
                </p>
              </div>
              <span className="font-label-sm text-secondary">
                Statuses: completed · current · upcoming · unassigned
              </span>
            </div>

            <div className="overflow-x-auto">
              <table className="w-full min-w-[1050px] text-left">
                <thead className="bg-surface-container-low font-label-sm uppercase tracking-wide text-secondary">
                  <tr>
                    <th className="px-space-md py-3">Academic week</th>
                    <th className="px-space-md py-3">Duty period</th>
                    <th className="px-space-md py-3">Primary fellow</th>
                    <th className="px-space-md py-3">Replacement fellow</th>
                    <th className="px-space-md py-3">Covered blocks</th>
                    <th className="px-space-md py-3">Duty status</th>
                    <th className="px-space-md py-3 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-surface-container text-body-sm">
                  {rosterWeeks.length ? rosterWeeks.map((week) => (
                      <tr
                        className={week.is_current
                          ? 'bg-primary-fixed/40'
                          : week.status === 'Unassigned'
                            ? 'bg-surface-container-low/60'
                            : week.status === 'Completed'
                              ? 'text-secondary'
                              : ''}
                        key={week.is_assigned ? week.id : `unassigned-${week.academic_week}`}
                      >
                        <td className="px-space-md py-4">
                          <p className="font-label-md font-bold text-on-surface">Week {week.academic_week}</p>
                          {week.is_current && <p className="mt-1 font-label-sm font-bold text-primary">Current academic week</p>}
                        </td>
                        <td className="px-space-md py-4 text-secondary">
                          <p className={week.is_assigned ? 'font-semibold text-on-surface' : 'font-semibold text-secondary'}>
                            {week.duty_period || (week.is_assigned ? `Week ${week.academic_week}` : 'No duty period assigned')}
                          </p>
                          {week.week_start_date && week.week_end_date && (
                            <p className="mt-1 text-xs">{week.week_start_date} – {week.week_end_date}</p>
                          )}
                        </td>
                        <td className="px-space-md py-4">
                          <p className="font-semibold text-on-surface">{week.fellow?.name ?? 'Not assigned'}</p>
                          {week.fellow && (
                            <AvailabilityBadge status={week.fellow.role ? week.primary_status : 'Unavailable'} />
                          )}
                        </td>
                        <td className="px-space-md py-4">
                          <p className="font-semibold text-on-surface">{week.replacement_fellow?.name ?? 'Not assigned'}</p>
                          {week.replacement_fellow && <AvailabilityBadge status={week.replacement_status} />}
                        </td>
                        <td className="px-space-md py-4 text-on-surface">{week.assigned_blocks || '—'}</td>
                        <td className="px-space-md py-4">
                          <ScheduleStatusBadge status={week.status} />
                          <p className="mt-1 text-xs text-secondary">
                            {week.status === 'Unassigned'
                              ? 'No duty assignment'
                              : week.status === 'Current'
                                ? (currentAssignment?.active_role
                                  ? `${currentAssignment.active_role} on duty`
                                  : 'No available duty personnel')
                                : week.status === 'Completed'
                                  ? 'Duty period completed'
                                  : 'Duty period scheduled'}
                          </p>
                        </td>
                        <td className="px-space-md py-4">
                          <div className="flex justify-end gap-2">
                            {week.is_assigned ? (
                              <>
                                <button
                                  className="rounded-lg bg-surface-container-high px-3 py-2 font-label-sm font-semibold text-on-surface hover:bg-surface-variant"
                                  onClick={() => startEdit(assignments.find((assignment) => assignment.id === week.id))}
                                  type="button"
                                >
                                  Edit
                                </button>
                                <button
                                  className="rounded-lg px-3 py-2 font-label-sm font-semibold text-error hover:bg-error-container"
                                  onClick={() => removeAssignment(assignments.find((assignment) => assignment.id === week.id))}
                                  type="button"
                                >
                                  Delete
                                </button>
                              </>
                            ) : (
                              <button
                                className="rounded-lg border border-primary px-3 py-2 font-label-sm font-semibold text-primary hover:bg-primary-fixed"
                                onClick={() => startCreate(week.academic_week)}
                                type="button"
                              >
                                Assign
                              </button>
                            )}
                          </div>
                        </td>
                      </tr>
                  )) : (
                    <tr>
                      <td className="px-space-md py-space-xl text-center font-body-md text-secondary" colSpan="7">
                        {selectedSession
                          ? `No duty assignments are available for ${selectedSession.name} yet. Add the first week to publish the roster.`
                          : 'Select an academic session to view duty assignments. No session data is currently available.'}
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
