import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AppLayout from '../../Components/AppLayout';

const statusStyles = {
  active: 'bg-emerald-100 text-emerald-800',
  inactive: 'bg-amber-100 text-amber-800',
  deactivated: 'bg-red-100 text-red-800',
};

function formatDate(value) {
  if (!value) return 'Not recorded';
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? 'Not recorded'
    : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(date);
}

function StatusBadge({ status }) {
  return (
    <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ${statusStyles[status] || 'bg-surface-container text-secondary'}`}>
      {status}
    </span>
  );
}

function AccountCard({ account, statuses }) {
  const correction = useForm({ status: account.account_status, reason: '' });
  const setupLink = useForm({});

  const correctStatus = (event) => {
    event.preventDefault();
    correction.patch(`/admin/accounts/${account.id}/status`, {
      preserveScroll: true,
      onSuccess: () => correction.setData('reason', ''),
    });
  };

  const sendSetupLink = () => {
    setupLink.post(`/admin/accounts/${account.id}/password-setup`, { preserveScroll: true });
  };

  return (
    <article className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
      <div className="flex flex-col justify-between gap-space-md sm:flex-row sm:items-start">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h3 className="font-headline-md text-headline-md text-on-surface">{account.name}</h3>
            <StatusBadge status={account.account_status} />
          </div>
          <p className="mt-1 break-all font-body-sm text-body-sm text-secondary">{account.email}</p>
          <p className="mt-2 font-body-sm text-body-sm text-on-surface-variant">
            Student ID: {account.student_id || 'Not linked'}
            {account.programme ? ` · ${account.programme}` : ''}
          </p>
        </div>
        <button
          className="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-surface-container px-3 py-2 font-label-md text-label-md text-primary hover:bg-surface-container-low disabled:opacity-60"
          disabled={setupLink.processing}
          onClick={sendSetupLink}
          type="button"
        >
          <span className="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span>
          {setupLink.processing ? 'Sending…' : 'Resend setup link'}
        </button>
      </div>
      {setupLink.errors.email && <p className="mt-2 text-sm text-error" role="alert">{setupLink.errors.email}</p>}

      {account.last_change && (
        <div className="mt-space-md rounded-xl bg-surface-container-low p-space-md">
          <p className="font-label-sm text-label-sm text-on-surface">
            Latest status change: {account.last_change.previous_status || 'New account'} → {account.last_change.new_status}
            {' · '}{formatDate(account.last_change.effective_at)}
          </p>
          <p className="mt-1 font-body-sm text-body-sm text-secondary">{account.last_change.reason}</p>
          {account.last_change.residential_record && (
            <p className="mt-1 font-body-sm text-body-sm text-secondary">
              Triggering record: {account.last_change.residential_record}
            </p>
          )}
        </div>
      )}

      <details className="mt-space-md border-t border-surface-container pt-space-md">
        <summary className="cursor-pointer font-label-md text-label-md text-primary">Manual status correction</summary>
        <form className="mt-space-md grid gap-space-md sm:grid-cols-[1fr_2fr_auto]" onSubmit={correctStatus}>
          <div>
            <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor={`account-status-${account.id}`}>New status</label>
            <select
              className="w-full rounded-lg border border-surface-container bg-white px-3 py-2 text-on-surface"
              id={`account-status-${account.id}`}
              onChange={(event) => correction.setData('status', event.target.value)}
              value={correction.data.status}
            >
              {statuses.map((status) => <option key={status} value={status}>{status}</option>)}
            </select>
            {correction.errors.status && <p className="mt-1 text-sm text-error" role="alert">{correction.errors.status}</p>}
          </div>
          <div>
            <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor={`account-reason-${account.id}`}>Required reason</label>
            <textarea
              className="min-h-10 w-full rounded-lg border border-surface-container bg-white px-3 py-2 text-on-surface"
              id={`account-reason-${account.id}`}
              maxLength={1000}
              onChange={(event) => correction.setData('reason', event.target.value)}
              required
              value={correction.data.reason}
            />
            {correction.errors.reason && <p className="mt-1 text-sm text-error" role="alert">{correction.errors.reason}</p>}
          </div>
          <button
            className="self-end rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary disabled:opacity-60"
            disabled={correction.processing}
            type="submit"
          >
            Save correction
          </button>
        </form>
      </details>
    </article>
  );
}

function StaffAccountForm() {
  const form = useForm({ name: '', email: '' });

  const submit = (event) => {
    event.preventDefault();
    form.post('/admin/accounts/staff', {
      preserveScroll: true,
      onSuccess: () => form.reset(),
    });
  };

  return (
    <details className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
      <summary className="cursor-pointer font-headline-md text-headline-md text-primary">
        Create staff account
      </summary>
      <p className="mt-2 font-body-sm text-body-sm text-secondary">
        A password setup email will be sent to the staff member. They can set their password before signing in.
      </p>
      <form className="mt-space-md grid gap-space-md sm:grid-cols-[1fr_1fr_auto]" onSubmit={submit}>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="staff-account-name">Full name</label>
          <input
            autoComplete="name"
            className="w-full rounded-lg border border-surface-container px-3 py-2"
            id="staff-account-name"
            maxLength={255}
            onChange={(event) => form.setData('name', event.target.value)}
            required
            value={form.data.name}
          />
          {form.errors.name && <p className="mt-1 text-sm text-error" role="alert">{form.errors.name}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="staff-account-email">Staff email</label>
          <input
            autoComplete="email"
            className="w-full rounded-lg border border-surface-container px-3 py-2"
            id="staff-account-email"
            onChange={(event) => form.setData('email', event.target.value)}
            required
            type="email"
            value={form.data.email}
          />
          {form.errors.email && <p className="mt-1 text-sm text-error" role="alert">{form.errors.email}</p>}
        </div>
        <button
          className="self-end rounded-lg bg-primary px-5 py-2.5 font-label-md text-label-md text-on-primary disabled:opacity-60"
          disabled={form.processing}
          type="submit"
        >
          {form.processing ? 'Creating…' : 'Create staff account'}
        </button>
      </form>
    </details>
  );
}

function ResidentialRecordForm() {
  const form = useForm({
    student_id: '',
    name: '',
    email: '',
    gender: '',
    ic_number: '',
    programme: '',
    academic_session: '',
    semester: '1',
    residential_status: 'resident',
    placement_start_date: '',
    placement_end_date: '',
    source_reference: '',
  });

  const submit = (event) => {
    event.preventDefault();
    form.post('/admin/accounts/residential-records', {
      preserveScroll: true,
      onSuccess: () => form.reset(),
    });
  };

  return (
    <details className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
      <summary className="cursor-pointer font-headline-md text-headline-md text-primary">
        Record confirmed residential data
      </summary>
      <p className="mt-2 max-w-3xl font-body-sm text-body-sm text-secondary">
        This entry represents confirmed data received by the system. Incomplete non-residential semesters do not count toward deactivation.
        A new resident record reactivates the existing student account; it never creates a duplicate account for the same student ID.
      </p>
      <form className="mt-space-lg grid gap-space-md sm:grid-cols-2 xl:grid-cols-3" onSubmit={submit}>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-student-id">Student ID</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-student-id" maxLength={64} onChange={(event) => form.setData('student_id', event.target.value)} required value={form.data.student_id} />
          {form.errors.student_id && <p className="mt-1 text-sm text-error" role="alert">{form.errors.student_id}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-student-name">Student name</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-student-name" maxLength={255} onChange={(event) => form.setData('name', event.target.value)} required value={form.data.name} />
          {form.errors.name && <p className="mt-1 text-sm text-error" role="alert">{form.errors.name}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-student-email">Student email</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-student-email" onChange={(event) => form.setData('email', event.target.value)} type="email" value={form.data.email} />
          {form.errors.email && <p className="mt-1 text-sm text-error" role="alert">{form.errors.email}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-student-gender">Gender</label>
          <select className="w-full rounded-lg border border-surface-container bg-white px-3 py-2" id="record-student-gender" onChange={(event) => form.setData('gender', event.target.value)} required value={form.data.gender}>
            <option value="">Select gender</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
          </select>
          {form.errors.gender && <p className="mt-1 text-sm text-error" role="alert">{form.errors.gender}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-student-ic">No. IC</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-student-ic" maxLength={32} onChange={(event) => form.setData('ic_number', event.target.value)} value={form.data.ic_number} />
          {form.errors.ic_number && <p className="mt-1 text-sm text-error" role="alert">{form.errors.ic_number}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-programme">Programme</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-programme" maxLength={255} onChange={(event) => form.setData('programme', event.target.value)} value={form.data.programme} />
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-session">Academic session (YYYY/YYYY)</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-session" maxLength={9} onChange={(event) => form.setData('academic_session', event.target.value)} placeholder="2026/2027" required value={form.data.academic_session} />
          {form.errors.academic_session && <p className="mt-1 text-sm text-error" role="alert">{form.errors.academic_session}</p>}
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-semester">Semester</label>
          <select className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-semester" onChange={(event) => form.setData('semester', event.target.value)} value={form.data.semester}>
            <option value="1">Semester 1</option>
            <option value="2">Semester 2</option>
          </select>
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-residential-status">Residential status</label>
          <select className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-residential-status" onChange={(event) => form.setData('residential_status', event.target.value)} value={form.data.residential_status}>
            <option value="resident">Resident</option>
            <option value="non_resident">Non-resident</option>
          </select>
        </div>
        <div>
          <label className="mb-1 block font-label-sm text-label-sm text-secondary" htmlFor="record-source">Source reference</label>
          <input className="w-full rounded-lg border border-surface-container px-3 py-2" id="record-source" maxLength={255} onChange={(event) => form.setData('source_reference', event.target.value)} value={form.data.source_reference} />
        </div>
        <div className="sm:col-span-2 xl:col-span-3">
          <p className="font-body-sm text-body-sm text-secondary">
            If no student account exists for a resident, it is created and a password setup email is sent. Automatic deactivation counts only confirmed, completed, consecutive non-resident records reported by the data sync.
          </p>
        </div>
        <div className="sm:col-span-2 xl:col-span-3">
          <button className="rounded-lg bg-primary px-5 py-2.5 font-label-md text-label-md text-on-primary disabled:opacity-60" disabled={form.processing} type="submit">
            {form.processing ? 'Saving…' : 'Save confirmed record'}
          </button>
        </div>
      </form>
    </details>
  );
}

export default function AccountManagement({ accounts, filters, statuses, summary, recentChanges }) {
  const [search, setSearch] = useState(filters.search || '');
  const [status, setStatus] = useState(filters.status || 'all');
  const [auditIndex, setAuditIndex] = useState(0);
  const activeAuditIndex = recentChanges.length ? auditIndex % recentChanges.length : 0;

  const applyFilters = (event) => {
    event.preventDefault();
    router.get('/admin/accounts', { search, status }, { preserveState: true, preserveScroll: true, replace: true });
  };

  const clearSearch = () => {
    setSearch('');
    router.get('/admin/accounts', { search: '', status }, { preserveState: true, preserveScroll: true, replace: true });
  };

  const moveAudit = (direction) => {
    setAuditIndex((current) => (
      (current + direction + recentChanges.length) % recentChanges.length
    ));
  };

  return (
    <AppLayout sessionLabel="Account management">
      <div className="mx-auto w-full max-w-7xl space-y-space-lg pb-space-xl pt-space-lg">
        <header className="rounded-2xl bg-primary p-space-xl text-on-primary shadow-sm">
          <p className="font-label-sm text-label-sm uppercase tracking-wider text-on-primary/75">Collegiate Administration</p>
          <h1 className="mt-2 font-display-lg text-display-lg">Account management</h1>
          <p className="mt-2 max-w-3xl font-body-md text-body-md text-on-primary/80">
            Manage student access against confirmed residential records and create staff accounts with password setup by email.
          </p>
        </header>

        <section className="grid gap-space-md sm:grid-cols-3" aria-label="Account totals">
          {[
            { label: 'Student accounts', value: summary.total, icon: 'groups' },
            { label: 'Active', value: summary.active, icon: 'check_circle' },
            { label: 'Inactive / deactivated', value: summary.restricted, icon: 'person_off' },
          ].map((item) => (
            <article className="flex items-center justify-between rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm" key={item.label}>
              <div>
                <p className="font-label-md text-label-md text-secondary">{item.label}</p>
                <p className="mt-2 font-display-lg text-display-lg text-on-surface">{Number(item.value).toLocaleString()}</p>
              </div>
              <span className="material-symbols-outlined rounded-xl bg-primary-container p-3 text-primary" aria-hidden="true">{item.icon}</span>
            </article>
          ))}
        </section>

        <StaffAccountForm />

        <ResidentialRecordForm />

        <details className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm" aria-label="Student accounts">
          <summary className="cursor-pointer font-headline-md text-headline-md text-primary">
            Student accounts
          </summary>
          <div className="mt-space-md space-y-space-md">
            <div className="flex flex-col justify-between gap-space-md sm:flex-row sm:items-end">
              <p className="font-body-sm text-body-sm text-secondary">Student accounts are created when resident data is imported through Hostel Management student simulation. Search by matric number to view an account. Manual status changes require a reason and are added to the audit history.</p>
              <form className="flex flex-col gap-2 sm:flex-row" onSubmit={applyFilters}>
                <input
                  aria-label="Search student accounts"
                  className="rounded-lg border border-surface-container bg-white px-3 py-2"
                  onChange={(event) => setSearch(event.target.value)}
                  placeholder="Enter matric number"
                  value={search}
                />
                <select aria-label="Filter by account status" className="rounded-lg border border-surface-container bg-white px-3 py-2" onChange={(event) => setStatus(event.target.value)} value={status}>
                  <option value="all">All statuses</option>
                  {statuses.map((item) => <option key={item} value={item}>{item}</option>)}
                </select>
                <button className="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary" type="submit">Search</button>
                {search && (
                  <button
                    className="rounded-lg border border-surface-container px-4 py-2 font-label-md text-label-md text-primary hover:bg-surface-container-low"
                    onClick={clearSearch}
                    type="button"
                  >
                    Clear
                  </button>
                )}
              </form>
            </div>

            {accounts.data.length ? (
              <div className="space-y-space-md">
                {accounts.data.map((account) => <AccountCard account={account} key={account.id} statuses={statuses} />)}
              </div>
            ) : (
              <div className="rounded-2xl border border-surface-container bg-surface-container-low px-space-lg py-space-xl text-center">
                <p className="font-label-lg text-label-lg text-on-surface">
                  {filters.search ? 'No student account found for this matric number' : 'Enter a matric number to view a student account'}
                </p>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">
                  {filters.search
                    ? 'Resident student accounts become available after the resident Excel roster is imported through Hostel Management student simulation.'
                    : 'Accounts are not listed individually by default. Resident accounts are created when the Excel roster is imported through Hostel Management student simulation.'}
                </p>
              </div>
            )}

            {accounts.links.length > 3 && (
              <nav aria-label="Account pages" className="flex flex-wrap justify-center gap-2">
                {accounts.links.map((link, index) => (
                  <Link
                    aria-current={link.active ? 'page' : undefined}
                    className={`rounded-lg border px-3 py-2 text-sm ${link.active ? 'border-primary bg-primary text-on-primary' : 'border-surface-container text-primary'} ${!link.url ? 'pointer-events-none opacity-40' : ''}`}
                    href={link.url || '#'}
                    key={`${link.label}-${index}`}
                  >
                    {link.label.includes('Previous') ? 'Previous' : link.label.includes('Next') ? 'Next' : link.label.replace(/&laquo;|&raquo;/g, '').trim()}
                  </Link>
                ))}
              </nav>
            )}
          </div>
        </details>

        <section className="rounded-2xl border border-surface-container bg-surface-container-lowest p-space-lg shadow-sm">
          <h2 className="font-headline-md text-headline-md text-on-surface">Recent status audit · Latest 3</h2>
          <p className="mt-1 font-body-sm text-body-sm text-secondary">Automatic lifecycle events and authorised manual corrections</p>
          {recentChanges.length ? (
            <div className="mt-space-md" aria-label="Recent status audit carousel" aria-roledescription="carousel" role="region">
              <div className="overflow-hidden rounded-xl border border-surface-container bg-surface-container-low">
                <div
                  className="flex transition-transform duration-500 ease-in-out motion-reduce:transition-none"
                  style={{
                    transform: `translateX(-${(activeAuditIndex * 100) / recentChanges.length}%)`,
                    width: `${recentChanges.length * 100}%`,
                  }}
                >
                  {recentChanges.map((change, index) => (
                    <article
                      aria-hidden={index !== activeAuditIndex}
                      aria-label={`${index + 1} of ${recentChanges.length}`}
                      aria-roledescription="slide"
                      className="flex w-full shrink-0 flex-col justify-between gap-2 p-space-md sm:flex-row sm:items-start"
                      key={`${change.student_id}-${change.effective_at}-${index}`}
                      role="group"
                      style={{ width: `${100 / recentChanges.length}%` }}
                    >
                      <div>
                        <p className="font-label-md text-label-md text-on-surface">
                          {change.student_name}{change.student_id ? ` (${change.student_id})` : ''} · {change.previous_status || 'New'} → {change.new_status}
                        </p>
                        <p className="mt-1 font-body-sm text-body-sm text-secondary">{change.reason}</p>
                        {change.residential_record && <p className="mt-1 font-body-sm text-body-sm text-secondary">Record: {change.residential_record}</p>}
                      </div>
                      <p className="shrink-0 font-body-sm text-body-sm text-secondary">
                        {change.changed_by} · {formatDate(change.effective_at)}
                      </p>
                    </article>
                  ))}
                </div>
              </div>
              {recentChanges.length > 1 && (
                <div className="mt-space-md flex items-center justify-between gap-3">
                  <button
                    aria-label="Previous audit entry"
                    className="inline-flex items-center gap-1 rounded-lg border border-surface-container px-3 py-2 font-label-sm text-label-sm text-primary hover:bg-surface-container-low"
                    onClick={() => moveAudit(-1)}
                    type="button"
                  >
                    <span className="material-symbols-outlined text-lg" aria-hidden="true">chevron_left</span>
                    Previous
                  </button>
                  <div className="flex items-center gap-2" aria-label="Choose audit entry">
                    {recentChanges.map((change, index) => (
                      <button
                        aria-current={index === activeAuditIndex ? 'true' : undefined}
                        aria-label={`Show audit entry ${index + 1}`}
                        className={`h-2.5 w-2.5 rounded-full ${index === activeAuditIndex ? 'bg-primary' : 'bg-surface-container'}`}
                        key={`${change.effective_at}-${index}`}
                        onClick={() => setAuditIndex(index)}
                        type="button"
                      />
                    ))}
                  </div>
                  <button
                    aria-label="Next audit entry"
                    className="inline-flex items-center gap-1 rounded-lg border border-surface-container px-3 py-2 font-label-sm text-label-sm text-primary hover:bg-surface-container-low"
                    onClick={() => moveAudit(1)}
                    type="button"
                  >
                    Next
                    <span className="material-symbols-outlined text-lg" aria-hidden="true">chevron_right</span>
                  </button>
                </div>
              )}
            </div>
          ) : (
            <p className="mt-space-md font-body-sm text-body-sm text-secondary">No account status changes have been recorded.</p>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
