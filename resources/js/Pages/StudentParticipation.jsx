import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import AppLayout from '../Components/AppLayout';

const profile = { name: 'KTR Staff', description: 'Participation Records' };
const files = {
  participation: [
    { label: 'CSV Template', href: '/templates/participation_template.csv' },
    { label: 'Excel Template', href: '/templates/participation_template.xlsx' },
  ],
  committee: [
    { label: 'CSV Template', href: '/templates/committee_template.csv' },
    { label: 'Excel Template', href: '/templates/committee_template.xlsx' },
  ],
};
const detailFields = [['gender', 'Gender'], ['ic_number', 'IC Number'], ['phone_number', 'Phone'], ['faculty', 'Faculty'], ['student_email', 'Student Email']];
const blankRecord = { matric_number: '', student_name: '', activity_name: '', activity_date: '', position: 'AJK' };
const inputClass = 'mt-1 w-full rounded-lg border border-surface-container bg-surface-container-low p-3 text-on-surface';
function Icon({ children }) { return <span className="material-symbols-outlined">{children}</span>; }

function UploadBox({ kind, title, explanation, sessionId, activityId, awarded = false }) {
  const inputRef = useRef(null);
  const [file, setFile] = useState(null);
  const [localError, setLocalError] = useState('');
  const [uploading, setUploading] = useState(false);
  const [progress, setProgress] = useState(0);
  const canUpload = Boolean(sessionId && activityId);

  const changeFile = (event) => {
    if (!canUpload || uploading) return;
    const next = event.target.files?.[0] ?? null;
    setLocalError('');
    if (next && !/\.(csv|xls|xlsx)$/i.test(next.name)) {
      setLocalError('Select a CSV or Excel (.xls/.xlsx) file.');
      setFile(null);
      event.target.value = '';
      return;
    }
    if (next && next.size > 10 * 1024 * 1024) {
      setLocalError('Maximum file size is 10 MB.');
      setFile(null);
      event.target.value = '';
      return;
    }
    setFile(next);
  };

  const submit = (event) => {
    event.preventDefault();
    if (!canUpload || !file || uploading) return;
    const payload = new FormData();
    payload.append('academic_session_id', String(sessionId));
    payload.append('activity_application_id', String(activityId));
    payload.append('file', file);
    setUploading(true);
    setLocalError('');
    router.post(`/staff/participation-records/${awarded ? 'awarded' : 'import'}/${kind}`, payload, {
      forceFormData: true,
      preserveScroll: true,
      onProgress: (e) => setProgress(e.percentage ?? 0),
      onError: (errors) => setLocalError(errors.file || errors.activity_application_id || errors.academic_session_id || 'The upload could not be completed.'),
      onSuccess: () => { setFile(null); if (inputRef.current) inputRef.current.value = ''; },
      onFinish: () => setUploading(false),
    });
  };

  return (
    <section className="rounded-xl bg-surface-container-lowest p-6 shadow-sm">
      <div className="flex items-center gap-3">
        <Icon>upload_file</Icon>
        <h2 className="font-headline-sm font-bold text-on-surface">{title}</h2>
      </div>
      <p className="mt-2 text-sm text-on-surface-variant">{explanation}</p>
      <div className="mt-4 flex flex-wrap gap-2">
        {!awarded && files[kind].map((template) => (
          <a key={template.href} href={template.href} download className="rounded-lg border border-primary px-3 py-2 text-sm font-semibold text-primary hover:opacity-80">
            <Icon>download</Icon> {template.label}
          </a>
        ))}
      </div>
      <form onSubmit={submit} className="mt-5">
        <label htmlFor={`upload-${awarded ? "awarded" : "registration"}-${kind}`} className={`flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-primary/40 bg-surface-container-low p-8 text-center ${canUpload && !uploading ? "cursor-pointer" : "cursor-not-allowed opacity-50"}`}>
          <Icon>{canUpload ? "file_upload" : "lock"}</Icon>
          <span className="font-semibold text-on-surface">Choose CSV / Excel file</span>
          <span className="text-xs text-secondary">{canUpload ? "CSV, XLS or XLSX · Maximum 10 MB" : "Select an academic session and approved activity first."}</span>
        </label>
        <input id={`upload-${awarded ? "awarded" : "registration"}-${kind}`} ref={inputRef} type="file" accept=".csv,.xls,.xlsx" onChange={changeFile} disabled={!canUpload || uploading} className="sr-only" />
        {file && <p className="mt-3 break-all text-sm text-on-surface">Selected: {file.name}</p>}
        {localError && <p role="alert" className="mt-3 text-sm text-red-600">{localError}</p>}
        {uploading && <p className="mt-2 text-sm text-secondary">Uploading: {progress}%</p>}
        <button disabled={!canUpload || !file || uploading} type="submit" className="mt-5 w-full rounded-lg bg-primary px-4 py-3 font-semibold text-on-primary disabled:opacity-50">
          {uploading ? 'Importing...' : `Import ${title}`}
        </button>
      </form>
    </section>
  );
}

function facultyLabel(value) {
  if (!value) return '—';
  const raw = String(value).trim();
  const acronym = raw.match(/\(([A-Z][A-Z0-9]{1,9})\)\s*$/i);
  if (acronym) return acronym[1].toUpperCase();
  const key = raw.toLowerCase();
  const map = {
    'faculty of computing': 'FC', 'fakulti komputeran': 'FC',
    'faculty of electrical engineering': 'FKE', 'fakulti kejuruteraan elektrik': 'FKE',
    'faculty of mechanical engineering': 'FKM', 'fakulti kejuruteraan mekanikal': 'FKM',
    'faculty of civil engineering': 'FKA', 'fakulti kejuruteraan awam': 'FKA',
    'faculty of science': 'FS', 'fakulti sains': 'FS',
    'faculty of chemical and energy engineering': 'FKT', 'fakulti kejuruteraan kimia dan tenaga': 'FKT',
    'faculty of built environment and surveying': 'FABU', 'fakulti alam bina dan ukur': 'FABU',
    'faculty of management': 'FM', 'fakulti pengurusan': 'FM',
    'faculty of social sciences and humanities': 'FSSH', 'fakulti sains sosial dan kemanusiaan': 'FSSH',
    'malaysia-japan international institute of technology': 'MJIIT',
  };
  return map[key] || value;
}

function RecordsTable({ kind, pagination, onEdit, onDelete, filters, onFilter, batches = [], section, onView, onMeritEdit, onMeritDelete }) {
  const records = pagination?.data || [];
  const [search, setSearch] = useState(filters.search || '');

  useEffect(() => { setSearch(filters.search || ''); }, [filters.search]);

  const applySearch = (event) => {
    event.preventDefault();
    onFilter(kind, { ...filters, search });
  };

  return (
    <section className="mt-6 rounded-xl bg-surface-container-lowest p-6 shadow-sm">
      <h2 className="font-headline-sm font-bold text-on-surface">
        {section === 'students' ? 'Student List' : 'Assigned Merit'} ({pagination?.total ?? 0} matching)
      </h2>
      <form onSubmit={applySearch} className="mt-4 flex flex-wrap items-end gap-3">
        <div className="min-w-[220px] flex-1">
          <label htmlFor={`search-${kind}`} className="block text-sm font-semibold">Search any column</label>
          <input id={`search-${kind}`} type="search" value={search} onChange={(e) => setSearch(e.target.value)}
            placeholder="Matric, name, faculty, activity..." className={inputClass} />
        </div>
        <button type="submit" className="rounded-lg bg-primary px-4 py-3 font-semibold text-on-primary">Search</button>
        <button type="button" className="rounded-lg bg-surface-container-low px-4 py-3 font-semibold text-primary"
          onClick={() => { setSearch(''); onFilter(kind, { ...filters, search: '' }); }}>Clear</button>
        <div>
          <label htmlFor={`sort-${kind}`} className="block text-sm font-semibold">Sort by</label>
          <select id={`sort-${kind}`} className={inputClass} value={filters.sort}
            onChange={(e) => onFilter(kind, { ...filters, sort: e.target.value })}>
            <option value="activity_date">Activity Date</option>
            <option value="activity_name">Activity Name</option>
          </select>
        </div>
        <div>
          <label htmlFor={`direction-${kind}`} className="block text-sm font-semibold">Order</label>
          <select id={`direction-${kind}`} className={inputClass} value={filters.direction}
            onChange={(e) => onFilter(kind, { ...filters, direction: e.target.value })}>
            <option value="asc">Ascending</option>
            <option value="desc">Descending</option>
          </select>
        </div>
      </form>
      <div className="mt-4 max-w-lg">
        <label htmlFor={`filter-batch-${kind}`} className="block text-sm font-semibold">Show records from uploaded file</label>
        <select id={`filter-batch-${kind}`} value={filters.batch || 'all'} className={inputClass}
          onChange={(e) => onFilter(kind, { ...filters, batch: e.target.value })}>
          <option value="all">All uploaded files</option>
          {batches.filter((b) => b.type === kind).map((b) =>
            <option key={b.id} value={String(b.id)}>{b.original_filename} — {b.activity_name} ({b.activity_date}) #{b.id}</option>)}
        </select>
      </div>
      <div className="mt-4 overflow-x-auto">
        <table className="w-full text-left text-sm">
          <thead className="bg-surface-container-low text-on-surface"><tr>
            {(section === 'students' ? ['Name', 'Matric Num.', 'Gender', 'IC Num.', 'Phone', 'Faculty', 'Role', 'Actions'] : ['Name', 'Matric Num.', 'Merit Type', 'Assigned Points', 'Awarded Points', 'Total Points', 'Actions']).map((header) => <th key={header} className="p-3">{header}</th>)}
          </tr></thead>
          <tbody>{records.map((record) => <tr key={record.id} className="border-b border-surface-container">
            <td className="p-3">{record.student_name}<div className="text-xs text-secondary">{record.activity_name} · {String(record.activity_date).slice(0, 10)}</div></td>
            <td className="p-3 whitespace-nowrap">{record.matric_number}</td>
            {section === 'students' ? <>
            <td className="p-3">{record.gender || '—'}</td>
            <td className="p-3 whitespace-nowrap">{record.ic_number || '—'}</td>
            <td className="p-3 whitespace-nowrap">{record.phone_number || '—'}</td>
            <td className="p-3">{facultyLabel(record.faculty)}</td>
            <td className="p-3">{kind === 'committee' ? record.position : 'Participant'}</td>
            </> : <>
            <td className="p-3"><div className="text-blue-700">Biru: {Number(record.assigned_points ?? 0) + Number(record.awarded_merit_biru ?? 0)}</div><div className="text-red-700">Merah: {record.awarded_merit_merah ?? 0}</div></td><td className="p-3">{record.assigned_points ?? 0}</td><td className="p-3">{record.awarded_points ?? '—'}</td><td className="p-3">{Number(record.assigned_points ?? 0) + Number(record.awarded_points ?? 0)}</td>
            </>}
            <td className="p-3"><div className="flex flex-wrap gap-2">
              {section === 'students' ? <>
              <button type="button" onClick={() => onEdit(kind, record)} className="rounded-lg bg-surface-container-low px-3 py-2 font-semibold text-primary">Edit</button>
              <button type="button" onClick={() => onDelete(kind, record)} className="rounded-lg bg-red-50 px-3 py-2 font-semibold text-red-700">Delete</button>
              </> : <>
                <button type="button" onClick={() => onMeritEdit(kind, record)} className="rounded-lg bg-surface-container-low px-3 py-2 text-primary">Edit</button>
                <button type="button" disabled={record.awarded_points == null} onClick={() => onMeritDelete(kind, record)} className="rounded-lg bg-red-50 px-3 py-2 text-red-700 disabled:opacity-50">Delete</button>
                <button type="button" onClick={() => onView(record, kind)} className="rounded-lg bg-surface-container-low px-3 py-2 font-semibold text-primary">View More</button>
              </>}
            </div></td>
          </tr>)}</tbody>
        </table>
        {records.length === 0 && <p className="p-6 text-center text-secondary">No matching records for this academic session.</p>}
      </div>
      {pagination?.links?.length > 3 && <nav aria-label={`${kind} pages`} className="mt-4 flex flex-wrap gap-2">
        {pagination.links.map((link, i) => (
          <button key={i} type="button" disabled={!link.url || link.active} onClick={() => router.visit(link.url, { preserveScroll: true, preserveState: true })}
            className={`rounded border px-3 py-2 text-sm ${link.active ? 'bg-primary text-on-primary' : 'text-primary'} disabled:opacity-50`
            }>{link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»')}</button>
        ))}
      </nav>}
    </section>
  );
}

function OriginalFilePreview({ batch, onClose }) {
  const [sheet, setSheet] = useState(0);
  const [page, setPage] = useState(1);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(true);
  const base = `/staff/participation-records/uploads/${batch.id}`;
  useEffect(() => {
    const controller = new AbortController();
    setLoading(true); setError('');
    fetch(`${base}/preview?sheet=${sheet}&page=${page}`, { signal: controller.signal, headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then(async (response) => {
        if (!response.ok) throw new Error('Unable to preview this file. Try downloading it or sign in again.');
        return response.json();
      })
      .then((result) => { if (!controller.signal.aborted) setData(result); })
      .catch((err) => { if (!controller.signal.aborted) setError(err.message); })
      .finally(() => { if (!controller.signal.aborted) setLoading(false); });
    return () => controller.abort();
  }, [base, sheet, page]);
  useEffect(() => {
    const handler = (event) => { if (event.key === 'Escape') onClose(); };
    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, [onClose]);
  const letter = (n) => { let out = ''; for (n++; n > 0; n = Math.floor((n - 1) / 26)) out = String.fromCharCode(65 + (n - 1) % 26) + out; return out; };
  return <div className="fixed inset-0 z-[70] flex items-center justify-center bg-black/50 p-4">
    <section role="dialog" aria-modal="true" aria-labelledby="original-preview-title" className="flex max-h-[90vh] w-full max-w-7xl flex-col rounded-xl bg-surface-container-lowest p-6 shadow-xl">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0 flex-1"><h2 id="original-preview-title" className="break-all font-headline-sm font-bold">{batch.original_filename}</h2>
          <p className="mt-1 text-sm text-secondary">{batch.activity_name} · {batch.activity_date} · Original spreadsheet (read only)</p></div>
        <button autoFocus type="button" onClick={onClose} className="rounded-lg bg-surface-container-low px-4 py-2">Close</button>
      </div>
      <div className="mt-4 flex flex-wrap items-center gap-3">
        <label className="text-sm font-semibold">Worksheet <select className="ml-2 rounded-lg border border-surface-container p-2" value={sheet} disabled={loading || !data} onChange={(e) => { setSheet(Number(e.target.value)); setPage(1); }}>
          {(data?.sheets || []).map((name, i) => <option key={i} value={i}>{name}</option>)}
        </select></label>
        <a href={`${base}/download`} className="rounded-lg bg-primary px-4 py-2 font-semibold text-on-primary">Download Original File</a>
      </div>
      <p className="mt-3 text-xs text-secondary">Cell values only; formulas are shown without evaluation. Download for full formatting and all columns.</p>
      {loading ? <p role="status" className="p-6">Loading spreadsheet…</p> : error ? <p role="alert" className="p-6 text-red-700">{error}</p> : data && <>
        <div className="mt-4 min-h-0 flex-1 overflow-auto rounded-lg border border-surface-container">
          <table className="w-full border-collapse text-left text-sm">
            <thead className="sticky top-0 bg-surface-container-low"><tr><th className="p-3">Row</th>{Array.from({length: data.columns}, (_, i) => <th key={i} className="p-3">{letter(i)}</th>)}</tr></thead>
            <tbody>{data.rows.map(row => <tr key={row.number} className={row.number === 1 ? 'bg-surface-container-low font-semibold' : 'border-b border-surface-container'}><th className="p-3 text-secondary">{row.number}</th>{row.values.map((value, i) => <td key={i} className="min-w-28 max-w-xs whitespace-pre-wrap break-words p-3">{value}</td>)}</tr>)}</tbody>
          </table>
          {!data.rows.length && <p className="p-6">Empty worksheet.</p>}
        </div>
        <div className="mt-4 flex flex-wrap items-center justify-between gap-3 text-sm">
          <span>{data.total_rows} rows · {data.total_columns} columns{data.total_columns > data.columns ? ` (first ${data.columns} shown)` : ''}</span>
          <div className="flex items-center gap-3"><button type="button" disabled={data.page <= 1} onClick={() => setPage(data.page - 1)} className="rounded border px-3 py-2 disabled:opacity-40">Previous</button><span>Page {data.page} / {data.last_page}</span><button type="button" disabled={data.page >= data.last_page} onClick={() => setPage(data.page + 1)} className="rounded border px-3 py-2 disabled:opacity-40">Next</button></div>
        </div>
      </>}
    </section>
  </div>;
}

const defaultFilter = { search: '', sort: 'activity_date', direction: 'desc', batch: 'all' };

export default function StudentParticipation({ sessions = [], selectedSession = null, participations, committees, filters = {}, importReport = null, notice = null, batches = [], approvedApplications = [] }) {
  const [activityId, setActivityId] = useState('');
  const chosenActivity = approvedApplications.find((a) => String(a.id) === String(activityId));
  useEffect(() => { setActivityId(''); }, [selectedSession]);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(blankRecord);
  const [editError, setEditError] = useState({});
  const [saving, setSaving] = useState(false);
  const [tab, setTab] = useState('participation');
  const [section, setSection] = useState('students');
  const [viewing, setViewing] = useState(null);
  const [meritEdit, setMeritEdit] = useState(null);
  const [meritError, setMeritError] = useState('');
  const [meritBusy, setMeritBusy] = useState(false);
  const openMeritEdit = (kind, record) => { setMeritError(''); setMeritEdit({kind, record, awarded_merit_biru: record.awarded_merit_biru ?? 0, awarded_merit_merah: record.awarded_merit_merah ?? 0, awarded_points: record.awarded_points ?? ''}); };
  const removeMerit = (kind, record) => { if (window.confirm('Remove awarded points only? Student registration will remain.')) router.delete(`/staff/participation-records/awarded/${kind}/${record.id}`, {preserveScroll:true, onError: e => window.alert(Object.values(e).join(' '))}); };
  const [deleting, setDeleting] = useState(null);
  const [bulkDelete, setBulkDelete] = useState(null);
  const [confirmText, setConfirmText] = useState('');
  const [deleteError, setDeleteError] = useState('');
  const [deletingNow, setDeletingNow] = useState(false);
  const [deletingBatch, setDeletingBatch] = useState(null);
  const [previewBatch, setPreviewBatch] = useState(null);
  const [batchConfirmation, setBatchConfirmation] = useState('');
  const selected = sessions.find((s) => Number(s.id) === Number(selectedSession));

  const getFilter = (kind) => ({ ...defaultFilter, ...(filters[kind] || {}) });
  const filterQuery = (kind, newFilter) => {
    const next = {
      participation: kind === 'participation' ? newFilter : getFilter('participation'),
      committee: kind === 'committee' ? newFilter : getFilter('committee'),
    };
    return {
      session: selectedSession,
      participation_search: next.participation.search,
      participation_sort: next.participation.sort,
      participation_direction: next.participation.direction,
      participation_batch: next.participation.batch,
      committee_search: next.committee.search,
      committee_sort: next.committee.sort,
      committee_direction: next.committee.direction,
      committee_batch: next.committee.batch,
    };
  };
  const changeFilter = (kind, newFilter) => {
    router.get('/staff/participation-records', filterQuery(kind, newFilter), {
      preserveState: true, preserveScroll: true, replace: true,
    });
  };

  const openEdit = (kind, record) => {
    setEditing({ kind, id: record.id, linked: Boolean(record.activity_application_id) });
    setForm({ matric_number: record.matric_number, student_name: record.student_name, activity_name: record.activity_name,
      activity_date: String(record.activity_date).slice(0, 10), position: record.position || 'AJK', ...Object.fromEntries(detailFields.map(([key]) => [key, record[key] ?? ''])) });
    setEditError({});
  };
  const saveEdit = (event) => {
    event.preventDefault();
    if (!editing || saving) return;
    setSaving(true);
    router.patch(`/staff/participation-records/${editing.kind}/${editing.id}`, form, {
      preserveScroll: true,
      onError: (errors) => setEditError(errors),
      onSuccess: () => { setEditing(null); setEditError({}); },
      onFinish: () => setSaving(false),
    });
  };

  const confirmDelete = () => {
    if (!deleting || deletingNow) return;
    setDeletingNow(true);
    router.delete(`/staff/participation-records/${deleting.kind}/${deleting.record.id}`, {
      preserveScroll: true,
      onSuccess: () => setDeleting(null),
      onError: () => setDeleteError('Could not delete the selected record.'),
      onFinish: () => setDeletingNow(false),
    });
  };
  const confirmBulkDelete = () => {
    if (!bulkDelete || confirmText !== 'DELETE' || deletingNow) return;
    setDeletingNow(true);
    router.delete(`/staff/participation-records/${bulkDelete.kind}`, {
      data: {
        scope: bulkDelete.scope,
        academic_session_id: bulkDelete.scope === 'session' ? selectedSession : null,
        confirmation: confirmText,
      },
      preserveScroll: true,
      onSuccess: () => { setBulkDelete(null); setConfirmText(''); setDeleteError(''); },
      onError: (errors) => setDeleteError(Object.values(errors).join(' ') || 'Could not delete records.'),
      onFinish: () => setDeletingNow(false),
    });
  };

  const confirmDeleteBatch = () => {
    if (!deletingBatch || batchConfirmation !== 'DELETE' || deletingNow) return;
    setDeletingNow(true);
    setDeleteError('');
    router.delete(`/staff/participation-records/uploads/${deletingBatch.id}`, {
      data: { confirmation: 'DELETE' }, preserveScroll: true,
      onSuccess: () => { setDeletingBatch(null); setBatchConfirmation(''); },
      onError: (errors) => setDeleteError(Object.values(errors).join(' ') || 'Could not delete this upload.'),
      onFinish: () => setDeletingNow(false),
    });
  };

  return <AppLayout profile={profile} sessionLabel={`Academic Session: ${selected?.name || 'Select session'}`}>
    <div className="mx-auto w-full max-w-[1500px] pb-space-xl">
      <header className="border-b border-surface-container py-space-lg">
        <span className="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">
                Felo / Staff &middot; Participation Records
              </span>
        <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Record Participation (CSV/Excel)</h1>
        <p className="mt-1 font-body-md text-body-md text-secondary">Import, search, sort, edit and delete participation or committee records.</p>
      </header>
      <div className="mt-6 max-w-sm">
        <label htmlFor="participation-session" className="block font-semibold text-on-surface">Academic Session</label>
        <select id="participation-session" className={inputClass} value={selectedSession || ''}
          onChange={(e) => { setActivityId(''); router.get('/staff/participation-records', { session: e.target.value }, { preserveScroll: true }); }}>
          <option value="">Choose an academic session</option>
          {sessions.map((s) => <option key={s.id} value={s.id}>{s.name}{s.is_current ? ' (Current)' : ''}</option>)}
        </select>
      </div>
      <div className="mt-4 max-w-xl">
        <label htmlFor="approved-activity" className="block font-semibold text-on-surface">Select Approved Activity *</label>
        <select id="approved-activity" disabled={!selectedSession} className={inputClass} value={chosenActivity ? activityId : ''}
          onChange={(e) => setActivityId(e.target.value)}>
          <option value="">Choose an approved activity</option>
          {approvedApplications.map((a) => <option key={a.id} value={String(a.id)}>
            {a.activity_name} — {a.activity_date} · Semester {a.semester}
          </option>)}
        </select>
        <p className="mt-2 text-sm text-secondary">{chosenActivity
          ? `Activity date (${chosenActivity.activity_date}) and name are filled automatically. You can upload Google Forms responses directly.`
          : !selectedSession ? 'Select an academic session first.' : approvedApplications.length ? 'Select an activity before importing either record type.'
          : 'No approved activities match this academic session.'}</p>
      </div>
      {notice && <div role="status" className="mt-5 rounded-lg bg-green-100 p-4 text-green-800">{notice}</div>}
      {importReport && <section role="status" className="mt-6 rounded-xl bg-surface-container-lowest p-5 shadow-sm">
        <h2 className="font-headline-sm font-bold">Import Results — {importReport.type === 'committee' ? 'Committee Positions' : 'Participation'}</h2>
        <div className="mt-3 grid gap-3 sm:grid-cols-4">
          {[['Rows processed', importReport.processed], ['Imported', importReport.imported], ['Duplicates skipped', importReport.duplicates], ['Invalid', importReport.invalid]].map(([label, number]) =>
            <div key={label} className="rounded-lg bg-surface-container-low p-3"><div className="text-2xl font-bold">{number}</div><div className="text-sm text-secondary">{label}</div></div>)}
        </div>
        {importReport.linked > 0 && <p className="mt-3 text-sm text-secondary">Existing records linked to selected activity: {importReport.linked}</p>}
        {importReport.errors?.length > 0 && <div className="mt-4">
          <h3 className="font-semibold">Rows needing correction</h3>
          <ul className="mt-2 max-h-64 list-disc overflow-y-auto pl-6 text-sm text-red-700">
            {importReport.errors.map((error, i) => <li key={i}>Row {error.row}: {error.message}</li>)}
          </ul>
          <p className="mt-2 text-xs text-secondary">Showing up to 100 row errors. Fix those rows and upload again; previously imported rows will be skipped as duplicates.</p>
        </div>}
      </section>}
      <section className="mt-6 rounded-xl bg-surface-container-lowest p-6 shadow-sm">
        <h2 className="font-headline-sm font-bold text-on-surface">Uploaded Activity Files ({batches.length})</h2>
        <p className="mt-2 text-sm text-on-surface-variant">
          View or download archived originals. Delete File Records removes only rows first imported from that file and its stored original. Older uploads may have no original. Re-upload to archive a copy without duplicating students.
        </p>
        <div className="mt-4 overflow-x-auto">
          <table className="w-full text-left text-sm">
            <thead className="bg-surface-container-low"><tr>
              {['File / Activity', 'Category', 'Activity Date', 'Remaining Records', 'Uploaded', 'Actions'].map((h) => <th className="p-3" key={h}>{h}</th>)}
            </tr></thead>
            <tbody>
              {batches.map((b) => <tr key={b.id} className="border-b border-surface-container">
                <td className="p-3"><p className="break-all font-semibold">{b.original_filename}</p><p>{b.activity_name}</p></td>
                <td className="p-3">{b.type === 'committee' ? 'Committee' : 'Participation'}</td>
                <td className="p-3">{b.activity_date}</td>
                <td className="p-3">{b.remaining_count}</td>
                <td className="p-3">{b.created_at}</td>
                <td className="p-3"><div className="flex flex-wrap gap-2">
                  {b.has_original ? <>
                    <button type="button" onClick={() => setPreviewBatch(b)} className="rounded-lg bg-surface-container-low px-3 py-2 font-semibold text-primary">View File</button>
                    <a href={`/staff/participation-records/uploads/${b.id}/download`} className="rounded-lg border border-primary px-3 py-2 font-semibold text-primary">Download</a>
                  </> : <span className="text-xs text-secondary">Original unavailable</span>}
                  <button type="button" className="rounded-lg bg-red-50 px-3 py-2 font-semibold text-red-700" onClick={() => { setDeletingBatch(b); setBatchConfirmation(''); setDeleteError(''); }}>Delete File Records</button>
                </div></td>
              </tr>)}
            </tbody>
          </table>
          {batches.length === 0 && <p className="p-6 text-center text-secondary">No tracked uploads for this session yet.</p>}
        </div>
      </section>
      <div className="mt-7 flex flex-wrap items-center justify-between gap-3">
        <div className="flex gap-2">
          <button type="button" onClick={() => setTab('participation')} className={`rounded-lg px-4 py-2 font-semibold ${tab === 'participation' ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-primary'}`}>Participation</button>
          <button type="button" onClick={() => setTab('committee')} className={`rounded-lg px-4 py-2 font-semibold ${tab === 'committee' ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-primary'}`}>Committee Positions</button>
        </div>
        {section === 'students' && <button type="button" className="rounded-lg border border-red-300 px-4 py-2 font-semibold text-red-700"
          disabled={!selectedSession} onClick={() => { setConfirmText(''); setDeleteError(''); setBulkDelete({ kind: tab, scope: 'session' }); }}>
          Delete All {tab === 'participation' ? 'Participation' : 'Committee'} Records...
        </button>}
      </div>
      <div className="mt-4 flex gap-2 border-b border-surface-container">
        {[['students', 'Student List'], ['merit', 'Assigned Merit']].map(([key, label]) => <button key={key} type="button" onClick={() => setSection(key)} className={`px-4 py-3 font-semibold ${section === key ? 'border-b-2 border-primary text-primary' : 'text-secondary'}`}>{label}</button>)}
      </div>
      {section === 'students' && <div className="mt-4">
        <UploadBox
          key={`registration-${tab}-${selectedSession}-${chosenActivity?.id ?? 'none'}`}
          kind={tab}
          title={tab === 'participation' ? 'Participation Records' : 'Committee Positions'}
          explanation={tab === 'participation' ? 'Upload students who participated in activities.' : 'Upload student committees: AJK, HOD, or MT only.'}
          sessionId={selectedSession}
          activityId={chosenActivity?.id}
        />
      </div>}
      {section === 'merit' && <p className="mt-4 text-sm text-secondary">Attendance allocation is not connected yet. Assigned and total points remain pending.</p>}
      {section === 'merit' && <div className="mt-4"><UploadBox key={`awarded-${tab}-${selectedSession}-${activityId}`} awarded kind={tab} title="Awarded Merit" explanation="After the activity ends, upload Name, Matric Num., Merit Biru, Merit Merah and Awarded Points. Re-upload replaces points for matching students." sessionId={selectedSession} activityId={chosenActivity?.id} /></div>}
      {tab === 'participation'
        ? <RecordsTable onMeritEdit={openMeritEdit} onMeritDelete={removeMerit} section={section} onView={(record, kind) => setViewing({record, kind})} kind="participation" pagination={participations} onEdit={openEdit} onDelete={(kind, record) => { setDeleteError(''); setDeleting({ kind, record }); }} filters={getFilter('participation')} onFilter={changeFilter} batches={batches} />
        : <RecordsTable onMeritEdit={openMeritEdit} onMeritDelete={removeMerit} section={section} onView={(record, kind) => setViewing({record, kind})} kind="committee" pagination={committees} onEdit={openEdit} onDelete={(kind, record) => { setDeleteError(''); setDeleting({ kind, record }); }} filters={getFilter('committee')} onFilter={changeFilter} batches={batches} />}
    </div>

    {meritEdit && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4"><form className="max-h-[90vh] overflow-y-auto w-full max-w-lg rounded-xl bg-surface-container-lowest p-6" onSubmit={e => { e.preventDefault(); if (meritBusy) return; setMeritBusy(true); router.patch(`/staff/participation-records/awarded/${meritEdit.kind}/${meritEdit.record.id}`, {awarded_merit_biru:meritEdit.awarded_merit_biru, awarded_merit_merah:meritEdit.awarded_merit_merah, awarded_points:meritEdit.awarded_points}, {preserveScroll:true,onSuccess:()=>setMeritEdit(null),onError:errors=>setMeritError(Object.values(errors).join(' ')),onFinish:()=>setMeritBusy(false)}); }}><h2 className="font-bold">Edit Awarded Merit</h2><p>{meritEdit.record.student_name} · {meritEdit.record.matric_number}</p><label className="mt-4 block">Merit Biru<input required type="number" min="0" max="999999" step="1" className={inputClass} value={meritEdit.awarded_merit_biru} onChange={e=>setMeritEdit(v=>({...v,awarded_merit_biru:e.target.value}))}/></label><label className="mt-4 block">Merit Merah<input required type="number" min="0" max="999999" step="1" className={inputClass} value={meritEdit.awarded_merit_merah} onChange={e=>setMeritEdit(v=>({...v,awarded_merit_merah:e.target.value}))}/></label><label className="mt-4 block">Awarded Points<input required type="number" min="0" max="999999" step="1" className={inputClass} value={meritEdit.awarded_points} onChange={e=>setMeritEdit(v=>({...v,awarded_points:e.target.value}))}/></label>{meritError && <p className="text-red-600">{meritError}</p>}<div className="mt-4 flex justify-end gap-3"><button type="button" disabled={meritBusy} onClick={()=>setMeritEdit(null)}>Cancel</button><button disabled={meritBusy} className="rounded-lg bg-primary px-4 py-2 text-on-primary">Save Changes</button></div></form></div>}
    {viewing && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
      <div role="dialog" aria-modal="true" aria-label="Student details" className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-surface-container-lowest p-6 shadow-xl">
        <h2 className="font-headline-sm font-bold">Student Details</h2>
        <dl className="mt-4 space-y-3">{[['student_name', 'Name'], ['matric_number', 'Matric Num.'], ...detailFields, ['activity_name', 'Activity'], ['activity_date', 'Activity Date']].map(([key, label]) => <div key={key}><dt className="text-sm text-secondary">{label}</dt><dd className="break-words">{key === 'faculty' ? facultyLabel(viewing.record[key]) : viewing.record[key] || '—'}</dd></div>)}<div><dt className="text-sm text-secondary">Role</dt><dd>{viewing.kind === 'committee' ? viewing.record.position : 'Participant'}</dd></div></dl>
        <button type="button" onClick={() => setViewing(null)} className="mt-5 rounded-lg bg-primary px-4 py-2 text-on-primary">Close</button>
      </div>
    </div>}
    {previewBatch && <OriginalFilePreview key={previewBatch.id} batch={previewBatch} onClose={() => setPreviewBatch(null)} />}

    {editing && <div className="fixed inset-0 z-[60] flex items-center justify-center overflow-y-auto bg-black/50 p-4">
      <div role="dialog" aria-modal="true" aria-labelledby="edit-record-title" className="my-auto max-h-[90vh] overflow-y-auto w-full max-w-lg rounded-xl bg-surface-container-lowest p-6 shadow-xl">
        <h2 id="edit-record-title" className="font-headline-sm font-bold text-on-surface">Edit {editing.kind === 'committee' ? 'Committee Position' : 'Participation'} Record</h2>
        <form onSubmit={saveEdit} className="mt-4 space-y-3">
          {[['matric_number', 'Matric Number', 'text'], ['student_name', 'Student Name', 'text'], ['activity_name', 'Activity Name', 'text'], ['activity_date', 'Activity Date', 'date']].map(([key, label, type]) => <div key={key}>
            <label className="block font-semibold" htmlFor={`edit-${key}`}>{label}</label>
            <input id={`edit-${key}`} type={type} required readOnly={editing.linked && ['activity_name', 'activity_date'].includes(key)} className={inputClass} value={form[key]} onChange={(e) => setForm((f) => ({ ...f, [key]: e.target.value }))} />
            {editError[key] && <p className="mt-1 text-sm text-red-600">{editError[key]}</p>}
          </div>)}
          {detailFields.map(([key, label]) => <div key={key}>
            <label className="block font-semibold" htmlFor={`edit-${key}`}>{label}</label>
            <input id={`edit-${key}`} type={key === 'student_email' ? 'email' : 'text'} className={inputClass} value={form[key] ?? ''} onChange={(e) => setForm((f) => ({ ...f, [key]: e.target.value }))} />
            {editError[key] && <p className="mt-1 text-sm text-red-600">{editError[key]}</p>}
          </div>)}
          {editing.kind === 'committee' && <div>
            <label htmlFor="edit-position" className="block font-semibold">Position</label>
            <select id="edit-position" value={form.position} className={inputClass} onChange={(e) => setForm((f) => ({ ...f, position: e.target.value }))}>
              <option value="AJK">AJK</option><option value="HOD">HOD</option><option value="MT">MT</option>
            </select>
            {editError.position && <p className="text-sm text-red-600">{editError.position}</p>}
          </div>}
          <div className="flex justify-end gap-3 pt-4">
            <button type="button" disabled={saving} onClick={() => setEditing(null)} className="rounded-lg bg-surface-container-low px-4 py-2">Cancel</button>
            <button type="submit" disabled={saving} className="rounded-lg bg-primary px-5 py-2 font-semibold text-on-primary disabled:opacity-50">{saving ? 'Saving...' : 'Save Changes'}</button>
          </div>
        </form>
      </div>
    </div>}

    {deleting && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
      <div role="alertdialog" aria-modal="true" aria-labelledby="delete-one-title" className="w-full max-w-md rounded-xl bg-surface-container-lowest p-6 shadow-xl">
        <h2 id="delete-one-title" className="font-headline-sm font-bold text-on-surface">Permanently delete this record?</h2>
        <p className="mt-3 text-on-surface-variant"><strong>{deleting.record.student_name}</strong> — {deleting.record.activity_name}</p>
        <p className="mt-2 text-sm text-red-700">Only this {deleting.kind} database record will be deleted. This cannot be undone.</p>
        {deleteError && <p role="alert" className="mt-2 text-red-700">{deleteError}</p>}
        <div className="mt-6 flex justify-end gap-3">
          <button type="button" disabled={deletingNow} onClick={() => setDeleting(null)} className="rounded-lg bg-surface-container-low px-4 py-2">Cancel</button>
          <button type="button" disabled={deletingNow} onClick={confirmDelete} className="rounded-lg bg-red-600 px-5 py-2 font-semibold text-white">{deletingNow ? 'Deleting...' : 'Delete Record'}</button>
        </div>
      </div>
    </div>}

    {deletingBatch && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
      <div role="alertdialog" aria-modal="true" aria-labelledby="delete-upload-title"
        className="w-full max-w-lg rounded-xl bg-surface-container-lowest p-6 shadow-xl">
        <h2 id="delete-upload-title" className="font-headline-sm font-bold text-red-700">Delete records from this uploaded file?</h2>
        <p className="mt-3 break-all font-semibold">{deletingBatch.original_filename}</p>
        <p className="mt-1 text-on-surface-variant">{deletingBatch.activity_name} · {deletingBatch.activity_date} · {deletingBatch.remaining_count} record(s)</p>
        <p className="mt-3 text-sm text-red-700">This removes the stored original (if available) and only records first imported from this specific file, not other uploads. It cannot be undone.</p>
        <label htmlFor="delete-file-confirmation" className="mt-4 block font-semibold">Type DELETE to confirm</label>
        <input id="delete-file-confirmation" className={inputClass} value={batchConfirmation}
          onChange={(e) => setBatchConfirmation(e.target.value)} autoComplete="off" />
        {deleteError && <p role="alert" className="mt-2 text-red-700">{deleteError}</p>}
        <div className="mt-6 flex justify-end gap-3">
          <button type="button" disabled={deletingNow} onClick={() => setDeletingBatch(null)} className="rounded-lg bg-surface-container-low px-4 py-2">Cancel</button>
          <button type="button" disabled={deletingNow || batchConfirmation !== 'DELETE'} onClick={confirmDeleteBatch}
            className="rounded-lg bg-red-600 px-5 py-2 font-semibold text-white disabled:opacity-50">{deletingNow ? 'Deleting...' : "Delete This File's Records"}</button>
        </div>
      </div>
    </div>}

    {bulkDelete && <div className="fixed inset-0 z-[60] flex items-center justify-center bg-black/50 p-4">
      <div role="alertdialog" aria-modal="true" aria-labelledby="delete-all-title" className="w-full max-w-lg rounded-xl bg-surface-container-lowest p-6 shadow-xl">
        <h2 id="delete-all-title" className="font-headline-sm font-bold text-red-700">Delete all {bulkDelete.kind} records?</h2>
        <p className="mt-3 text-on-surface-variant">This permanently deletes database records, including those hidden by search filters. It does not affect the other record category.</p>
        <fieldset className="mt-4 space-y-2">
          <legend className="font-semibold">Deletion scope</legend>
          <label className="flex items-start gap-2"><input type="radio" name="delete-scope" checked={bulkDelete.scope === 'session'}
            onChange={() => { setConfirmText(''); setBulkDelete((x) => ({ ...x, scope: 'session' })); }} /> Selected session ({selected?.name || 'none'}) only</label>
          <label className="flex items-start gap-2 text-red-700"><input type="radio" name="delete-scope" checked={bulkDelete.scope === 'all'}
            onChange={() => { setConfirmText(''); setBulkDelete((x) => ({ ...x, scope: 'all' })); }} /> All academic sessions (entire {bulkDelete.kind} table)</label>
        </fieldset>
        <label htmlFor="delete-confirmation" className="mt-5 block font-semibold">Type DELETE to confirm</label>
        <input id="delete-confirmation" value={confirmText} onChange={(e) => setConfirmText(e.target.value)} autoComplete="off" className={inputClass} />
        {deleteError && <p role="alert" className="mt-2 text-red-700">{deleteError}</p>}
        <div className="mt-6 flex justify-end gap-3">
          <button type="button" disabled={deletingNow} onClick={() => setBulkDelete(null)} className="rounded-lg bg-surface-container-low px-4 py-2">Cancel</button>
          <button type="button" disabled={deletingNow || confirmText !== 'DELETE'} onClick={confirmBulkDelete}
            className="rounded-lg bg-red-600 px-5 py-2 font-semibold text-white disabled:opacity-50">{deletingNow ? 'Deleting...' : 'Permanently Delete All'}</button>
        </div>
      </div>
    </div>}
  </AppLayout>;
}
