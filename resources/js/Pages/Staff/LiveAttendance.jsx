import { useEffect, useState } from 'react';
import { router } from '@inertiajs/react';
import axios from 'axios';
import AppLayout from '../../Components/AppLayout';

export default function LiveAttendance({ programmes = [], selectedProgramme, rows = [], notice = null }) {
  const [matric, setMatric] = useState('');
  const [verified, setVerified] = useState(null);
  const [confirmationToken, setConfirmationToken] = useState('');
  const [idChecked, setIdChecked] = useState(false);
  const [error, setError] = useState('');
  const [success, setSuccess] = useState('');
  const [busy, setBusy] = useState(false);
  const [windowForm, setWindowForm] = useState({ start: '', end: '' });
  const [search, setSearch] = useState('');
  const selected = programmes.find(p => Number(p.id) === Number(selectedProgramme));
  const filtered = rows.filter(r => `${r.student} ${r.matric} ${r.role}`.toLowerCase().includes(search.toLowerCase()));

  useEffect(() => {
    if (selected) setWindowForm({ start: selected.start || '', end: selected.end || '' });
  }, [selectedProgramme, selected?.start, selected?.end]);

  useEffect(() => {
    const interval = setInterval(() => {
      if (!verified && !busy) {
        router.reload({ only: ['rows', 'programmes'], preserveScroll: true, preserveState: true });
      }
    }, 5000);
    return () => clearInterval(interval);
  }, [verified, busy]);

  const clearVerification = () => {
    setVerified(null);
    setConfirmationToken('');
    setIdChecked(false);
  };

  const lookup = async (event) => {
    event.preventDefault();
    if (!selectedProgramme || !matric.trim() || busy) return;
    clearVerification();
    setError(''); setSuccess(''); setBusy(true);
    try {
      const { data } = await axios.post('/staff/live-attendance/lookup', {
        programme_id: Number(selectedProgramme),
        matric_number: matric.trim().toUpperCase(),
      });
      setVerified(data);
      setConfirmationToken(data.confirmation_token);
    } catch (err) {
      setError(err.response?.data?.errors?.matric_number?.[0]
        || err.response?.data?.errors?.programme_id?.[0]
        || err.response?.data?.message || 'Student lookup failed.');
    } finally { setBusy(false); }
  };

  const confirm = async () => {
    if (!verified || !idChecked || busy) return;
    setBusy(true); setError(''); setSuccess('');
    try {
      const { data } = await axios.post('/staff/live-attendance/confirm', {
        token: confirmationToken,
        identity_verified: true,
      });
      setSuccess(data.already_confirmed
        ? 'Attendance was already confirmed. No additional merit was awarded.'
        : `Attendance confirmed. ${data.merit_type || 'Merit'}: +${data.points_awarded ?? 0} points awarded.`);
      clearVerification();
      setMatric('');
      router.reload({ only: ['rows', 'programmes'], preserveScroll: true, preserveState: true });
    } catch (err) {
      setError(err.response?.data?.errors?.attendance?.[0]
        || err.response?.data?.errors?.token?.[0]
        || err.response?.data?.errors?.identity_verified?.[0]
        || err.response?.data?.errors?.merit?.[0]
        || err.response?.data?.message || 'Confirmation failed.');
    } finally { setBusy(false); }
  };

  const saveWindow = (event) => {
    event.preventDefault();
    if (!selectedProgramme) return;
    router.patch(`/staff/live-attendance/programmes/${selectedProgramme}/window`, {
      attendance_starts_at: windowForm.start,
      attendance_ends_at: windowForm.end,
    }, { onError: errors => setError(Object.values(errors).join(' ')) });
  };

  return <AppLayout profile={{ name: 'KTR Staff', description: 'Live Attendance' }}>
    <div className="mx-auto max-w-7xl space-y-6 py-8">
      <header>
        <p className="text-sm font-semibold uppercase text-primary">Felo &amp; Staff Operations</p>
        <h1 className="mt-2 text-3xl font-bold">Live Attendance Tracking</h1>
        <p className="mt-2 text-secondary">Search a registered student's matric number, physically check their university ID, then confirm attendance. Merit is awarded automatically.</p>
      </header>
      {notice && <div role="status" className="rounded-xl bg-green-50 p-4 text-green-800">{notice}</div>}
      {success && <div role="status" className="rounded-xl bg-green-50 p-4 text-green-800">{success}</div>}
      {error && <div role="alert" className="rounded-xl bg-red-50 p-4 text-red-800">{error}</div>}

      <section className="rounded-xl bg-surface-container-lowest p-5">
        <label htmlFor="programme" className="font-semibold">Programme</label>
        <select id="programme" className="mt-2 w-full rounded-lg border p-3" value={selectedProgramme || ''}
          onChange={e => { clearVerification(); setMatric(''); setError(''); setSuccess(''); router.get('/staff/live-attendance', { programme: e.target.value }); }}>
          <option value="">Select an imported programme</option>
          {programmes.map(p => <option key={p.id} value={p.id}>{p.name} — {p.confirmed}/{p.registered} confirmed</option>)}
        </select>
        {selected && <form className="mt-4 flex flex-wrap items-end gap-3" onSubmit={saveWindow}>
          <div><label htmlFor="window-start" className="block text-sm">Attendance opens</label><input id="window-start" type="datetime-local" required className="mt-1 rounded-lg border p-2" value={windowForm.start} onChange={e => setWindowForm(x => ({ ...x, start: e.target.value }))} /></div>
          <div><label htmlFor="window-end" className="block text-sm">Attendance closes</label><input id="window-end" type="datetime-local" required className="mt-1 rounded-lg border p-2" value={windowForm.end} onChange={e => setWindowForm(x => ({ ...x, end: e.target.value }))} /></div>
          <button type="submit" className="rounded-lg bg-primary px-4 py-2 text-on-primary">Save Window</button>
        </form>}
      </section>

      <section className="rounded-xl bg-surface-container-lowest p-5">
        <h2 className="text-xl font-bold">Staff-Verified Attendance</h2>
        <p className="mt-2 text-sm text-secondary">Ask the student to present their physical university ID. Search their matric number and verify their identity in person. Students cannot confirm their own attendance.</p>
        <form onSubmit={lookup} className="mt-4 flex flex-wrap items-end gap-3">
          <div className="min-w-[220px] flex-1">
            <label htmlFor="matric-lookup" className="block text-sm font-semibold">Student matric number</label>
            <input id="matric-lookup" type="text" autoComplete="off" required maxLength={40} value={matric}
              onChange={e => { setMatric(e.target.value); if (verified) clearVerification(); }}
              placeholder="e.g. A23CS0001" className="mt-1 w-full rounded-lg border p-3 uppercase" />
          </div>
          <button type="submit" disabled={!selectedProgramme || !matric.trim() || busy}
            className="rounded-lg bg-primary px-5 py-3 font-semibold text-on-primary disabled:opacity-50">{busy ? 'Checking...' : 'Find Student'}</button>
        </form>

        {verified && <div className="mt-5 rounded-xl border-2 border-primary p-4">
          <h3 className="text-lg font-bold">Verify student's physical ID</h3>
          <div className="mt-3 flex flex-wrap gap-4">
            {verified.photo_url
              ? <img src={verified.photo_url} alt="Registered student photo, when available" className="h-36 w-28 rounded-lg border object-cover" />
              : <div className="flex h-36 w-28 items-center justify-center rounded-lg bg-surface-container-low p-2 text-center text-xs">No verified photo on file. Physical student ID required.</div>}
            <div className="space-y-1 text-sm">
              <p><strong>Name:</strong> {verified.student_name}</p>
              <p><strong>Matric:</strong> {verified.matric_number}</p>
              <p><strong>Programme:</strong> {verified.programme}</p>
              <p><strong>Role:</strong> {verified.role}</p>
              <p><strong>Attendance:</strong> {verified.attendance}</p>
            </div>
          </div>
          {verified.attendance === 'pending'
            ? <>
              <label className="mt-4 flex items-start gap-3 rounded-lg bg-surface-container-low p-3 text-sm">
                <input type="checkbox" checked={idChecked} onChange={e => setIdChecked(e.target.checked)} className="mt-1" />
                <span>I have physically checked this student's university ID, verified the matric number, name and face, and confirmed they are present at this programme.</span>
              </label>
              <div className="mt-4 flex flex-wrap gap-2">
                <button type="button" disabled={!idChecked || busy} onClick={confirm} className="rounded-lg bg-green-700 px-5 py-3 font-semibold text-white disabled:opacity-50">Confirm Attendance &amp; Award Merit</button>
                <button type="button" onClick={clearVerification} className="rounded-lg border px-5 py-3">Cancel</button>
              </div>
            </>
            : <p className="mt-4 rounded-lg bg-surface-container-low p-3 text-sm">This attendance is already {verified.attendance}. No additional merit will be awarded.</p>}
        </div>}
      </section>

      <section className="rounded-xl bg-surface-container-lowest p-5">
        <h2 className="text-xl font-bold">Attendance Records ({rows.length})</h2>
        <p className="mt-1 text-sm text-secondary">Assigned points are potential points. Points are awarded only once attendance is confirmed.</p>
        <div className="mt-4 max-w-lg"><label htmlFor="filter-students" className="block text-sm font-semibold">Filter records by name, matric or role</label><input id="filter-students" type="search" value={search} onChange={e => setSearch(e.target.value)} className="mt-1 w-full rounded-lg border p-3" placeholder="Search records..." /></div>
        <div className="mt-4 overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-surface-container-low"><tr>
          {['Student', 'Role', 'Attendance', 'Merit Type', 'Assigned Points'].map(h => <th key={h} className="p-3">{h}</th>)}
        </tr></thead><tbody>
          {filtered.map(r => <tr key={r.id} className="border-b"><td className="p-3"><strong>{r.student}</strong><div className="text-xs text-secondary">{r.matric}</div></td><td className="p-3">{r.role}</td><td className="p-3">{r.attendance}</td><td className="p-3">{r.merit_type}</td><td className="p-3 font-bold">{r.assigned_points == null ? 'Not configured' : `+${r.assigned_points} pts`}</td></tr>)}
        </tbody></table>{!filtered.length && <p className="p-5 text-center text-secondary">No matching attendance records.</p>}</div>
      </section>
    </div>
  </AppLayout>;
}
