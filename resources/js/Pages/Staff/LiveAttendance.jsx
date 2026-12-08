import { useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import axios from 'axios';
import AppLayout from '../../Components/AppLayout';

function Scanner({ onResult, disabled }) {
  const videoRef = useRef(null);
  const streamRef = useRef(null);
  const [status, setStatus] = useState('');
  const [active, setActive] = useState(false);
  const [manual, setManual] = useState('');
  const onResultRef = useRef(onResult);
  useEffect(() => { onResultRef.current = onResult; }, [onResult]);
  useEffect(() => {
    if (!active) return;
    if (!('BarcodeDetector' in window)) { setStatus('Automatic scanning is not supported by this browser. Paste the QR pass below.'); setActive(false); return; }
    let alive = true, running = false;
    const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
    (async () => {
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        if (!alive) { stream.getTracks().forEach(t => t.stop()); return; }
        streamRef.current = stream;
        if (videoRef.current) { videoRef.current.srcObject = stream; await videoRef.current.play(); }
        const loop = async () => {
          if (!alive || !videoRef.current || !streamRef.current) return;
          if (!running && videoRef.current.readyState >= 2) {
            running = true;
            try { const found = await detector.detect(videoRef.current); if (found[0]?.rawValue) { onResultRef.current(found[0].rawValue); setActive(false); return; } }
            catch (_) {} finally { running = false; }
          }
          if (alive) requestAnimationFrame(loop);
        };
        requestAnimationFrame(loop);
      } catch (err) { setStatus(`Camera unavailable: ${err.message}`); setActive(false); }
    })();
    return () => { alive = false; streamRef.current?.getTracks().forEach(t => t.stop()); streamRef.current = null; };
  }, [active]);
  return <div className="rounded-xl border border-surface-container p-4">
    <div className="flex flex-wrap gap-2"><button type="button" disabled={disabled} className="rounded-lg bg-primary px-4 py-2 text-on-primary" onClick={() => { setActive(!active); setStatus(''); }}>{active ? 'Stop Camera' : 'Scan Student QR'}</button></div>
    {active && <video ref={videoRef} playsInline muted className="mt-3 w-full max-w-md rounded-xl bg-black" />}
    {status && <p role="status" className="mt-2 text-sm text-amber-700">{status}</p>}
    <div className="mt-4"><label className="text-sm font-semibold">Manual QR token fallback</label><textarea className="mt-2 w-full rounded-lg border p-2 text-sm" value={manual} onChange={e => setManual(e.target.value)} rows={2} placeholder="Paste QR token if automatic scanning is unavailable" /><button className="mt-2 rounded-lg border px-3 py-2" type="button" disabled={!manual.trim() || disabled} onClick={() => { onResult(manual.trim()); setManual(''); }}>Verify Token</button></div>
  </div>;
}
export default function LiveAttendance({ programmes = [], selectedProgramme, rows = [], notice = null }) {
  const [token, setToken] = useState('');
  const [verified, setVerified] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [identity, setIdentity] = useState({ student_email: '', matric_number: '', photo: null });
  const [windowForm, setWindowForm] = useState({ start: '', end: '' });
  const selected = programmes.find(p => Number(p.id) === Number(selectedProgramme));
  useEffect(() => { if (selected) setWindowForm({ start: selected.start || '', end: selected.end || '' }); }, [selectedProgramme, selected?.start, selected?.end]);
  useEffect(() => {
    const interval = setInterval(() => {
      if (!verified && !busy) router.reload({ only: ['rows', 'programmes'], preserveScroll: true, preserveState: true });
    }, 5000);
    return () => clearInterval(interval);
  }, [verified, busy]);
  const scan = async (raw) => {
    setVerified(null); setError(''); setBusy(true);
    try { const { data } = await axios.post('/staff/live-attendance/scan', { token: raw }); setToken(data.confirmation_token); setVerified(data); }
    catch (err) { setError(err.response?.data?.errors?.token?.[0] || err.response?.data?.message || 'QR verification failed.'); }
    finally { setBusy(false); }
  };
  const confirm = async () => {
    setBusy(true); setError('');
    try { const { data } = await axios.post('/staff/live-attendance/confirm', { token }); setVerified(null); setToken(''); router.reload({ only: ['rows','programmes'], preserveScroll:true }); }
    catch (err) { setError(err.response?.data?.errors?.attendance?.[0] || err.response?.data?.errors?.token?.[0] || err.response?.data?.merit?.[0] || err.response?.data?.message || 'Confirmation failed.'); }
    finally { setBusy(false); }
  };
  const uploadIdentity = (e) => {
    e.preventDefault(); if (!identity.photo) return;
    router.post('/staff/live-attendance/identity', { ...identity }, { forceFormData:true, onSuccess:()=>setIdentity({student_email:'',matric_number:'',photo:null}), onError:err=>setError(Object.values(err).join(' ')) });
  };
  const saveWindow = (e) => { e.preventDefault(); if (!selectedProgramme) return;
    router.patch(`/staff/live-attendance/programmes/${selectedProgramme}/window`, {attendance_starts_at: windowForm.start, attendance_ends_at:windowForm.end}, { onError:err=>setError(Object.values(err).join(' ')) });
  };
  return <AppLayout profile={{ name:'KTR Staff', description:'Live Attendance' }}><div className="mx-auto max-w-7xl space-y-6 py-8">
    <header><p className="text-sm font-semibold uppercase text-primary">Felo & Staff Operations</p><h1 className="mt-2 text-3xl font-bold">Live Attendance Tracking</h1><p className="mt-2 text-secondary">Verify each student in person. Merit is awarded automatically only after confirmation.</p></header>
    {notice && <div className="rounded-xl bg-green-50 p-4 text-green-800">{notice}</div>}
    {error && <div role="alert" className="rounded-xl bg-red-50 p-4 text-red-800">{error}</div>}
    <section className="rounded-xl bg-surface-container-lowest p-5"><label className="font-semibold">Programme</label><select className="mt-2 w-full rounded-lg border p-3" value={selectedProgramme || ''} onChange={e => { setVerified(null); router.get('/staff/live-attendance',{programme:e.target.value}); }}><option value="">Select an imported programme</option>{programmes.map(p=><option key={p.id} value={p.id}>{p.name} — {p.confirmed}/{p.registered} confirmed</option>)}</select>
      {selected && <form className="mt-4 flex flex-wrap items-end gap-3" onSubmit={saveWindow}><div><label className="block text-sm">Attendance opens</label><input type="datetime-local" required className="mt-1 rounded-lg border p-2" value={windowForm.start} onChange={e=>setWindowForm(x=>({...x,start:e.target.value}))}/></div><div><label className="block text-sm">Attendance closes</label><input type="datetime-local" required className="mt-1 rounded-lg border p-2" value={windowForm.end} onChange={e=>setWindowForm(x=>({...x,end:e.target.value}))}/></div><button className="rounded-lg bg-primary px-4 py-2 text-on-primary">Save Window</button></form>}
    </section>
    <div className="grid gap-5 lg:grid-cols-2"><section className="rounded-xl bg-surface-container-lowest p-5"><h2 className="mb-3 text-xl font-bold">Scan and verify</h2><Scanner disabled={busy} onResult={scan} />
      {verified && <div className="mt-4 rounded-lg border-2 border-primary p-4"><h3 className="text-lg font-bold">Verify identity before confirming</h3><div className="mt-3 flex gap-4">{verified.photo_url ? <img src={verified.photo_url} alt="Registered student photograph" className="h-36 w-28 rounded-lg border object-cover" /> : <div className="flex h-36 w-28 items-center justify-center rounded-lg bg-red-50 text-center text-xs text-red-700">No registered photograph</div>}<div className="space-y-1"><p><strong>{verified.student_name}</strong></p><p>Matric: {verified.matric_number}</p><p>Programme: {verified.programme}</p><p>Role: {verified.role}</p><p>Status: {verified.attendance}</p></div></div><p className="mt-3 text-sm text-secondary">Compare the person physically present against the registered photograph.</p><div className="mt-3 flex gap-2"><button type="button" disabled={busy || verified.attendance !== 'pending' || !verified.photo_url} className="rounded-lg bg-green-700 px-4 py-2 text-white disabled:opacity-50" onClick={confirm}>Confirm Attendance & Award Merit</button><button type="button" className="rounded-lg border px-4 py-2" onClick={()=>{setVerified(null);setToken('');}}>Reject / Cancel</button></div></div>}
    </section><section className="rounded-xl bg-surface-container-lowest p-5"><h2 className="text-xl font-bold">Register student identity</h2><p className="mt-2 text-sm text-secondary">Staff must verify the student's account, matric number and photo before linking them. Photos stay in private storage.</p><form onSubmit={uploadIdentity} className="mt-4 space-y-3"><label className="block text-sm font-semibold">Student account email<input type="email" required className="mt-1 w-full rounded-lg border p-3" value={identity.student_email} onChange={e=>setIdentity(x=>({...x,student_email:e.target.value}))}/></label><label className="block text-sm font-semibold">Matric number<input required className="mt-1 w-full rounded-lg border p-3" value={identity.matric_number} onChange={e=>setIdentity(x=>({...x,matric_number:e.target.value}))}/></label><label className="block text-sm font-semibold">Registered student photo<input type="file" accept="image/jpeg,image/png,image/webp" required className="mt-1 w-full" onChange={e=>setIdentity(x=>({...x,photo:e.target.files?.[0] || null}))}/></label><button className="rounded-lg bg-primary px-4 py-2 text-on-primary">Link Verified Identity</button></form></section></div>
    <section className="rounded-xl bg-surface-container-lowest p-5"><h2 className="text-xl font-bold">Attendance records ({rows.length})</h2><p className="mt-1 text-sm text-secondary">Assigned Points are potential points; only confirmed attendance earns an allocation.</p><div className="mt-4 overflow-x-auto"><table className="w-full text-left text-sm"><thead className="bg-surface-container-low"><tr>{['Student','Role','Attendance','Merit Type','Assigned Points'].map(h=><th className="p-3" key={h}>{h}</th>)}</tr></thead><tbody>{rows.map(r=><tr key={r.id} className="border-b"><td className="p-3"><strong>{r.student}</strong><div className="text-xs text-secondary">{r.matric}{!r.verified_account?' · Identity not linked':!r.has_photo?' · Photo missing':''}</div></td><td className="p-3">{r.role}</td><td className="p-3">{r.attendance}</td><td className="p-3">{r.merit_type}</td><td className="p-3 font-bold">{r.assigned_points == null?'Not configured':`+${r.assigned_points} pts`}</td></tr>)}</tbody></table>{!rows.length && <p className="p-5 text-center text-secondary">No attendance records for this programme.</p>}</div></section>
  </div></AppLayout>;
}
