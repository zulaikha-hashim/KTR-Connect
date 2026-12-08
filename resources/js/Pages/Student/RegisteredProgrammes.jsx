import { useEffect, useState } from 'react';
import QRCode from 'qrcode';
import AppLayout from '../../Components/AppLayout';

const badge = (status) => status === 'confirmed' ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-900';
function Pass({ registration }) {
  const [image, setImage] = useState('');
  const [message, setMessage] = useState('');
  const [expires, setExpires] = useState('');
  useEffect(() => {
    let cancelled = false;
    if (!registration.qr_available || registration.status !== 'pending') return;
    async function refresh() {
      try {
        const res = await fetch(`/student/registered-programmes/${registration.id}/qr`, { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (!res.ok) throw new Error('The pass is unavailable. Check the attendance window or refresh.');
        const data = await res.json();
        const url = await QRCode.toDataURL(data.token, { width: 290, margin: 2, errorCorrectionLevel: 'L' });
        if (!cancelled) { setImage(url); setExpires(data.expires_at); setMessage(''); }
      } catch (err) { if (!cancelled) { setImage(''); setMessage(err.message); } }
    }
    refresh(); const interval = setInterval(refresh, 20000);
    return () => { cancelled = true; clearInterval(interval); };
  }, [registration.id, registration.qr_available, registration.status]);
  return <article className="rounded-xl border border-surface-container bg-surface-container-lowest p-5">
    <h2 className="text-lg font-bold text-on-surface">{registration.name}</h2>
    <p className="mt-2 text-sm">Role: <strong>{registration.role}</strong></p>
    <span className={`mt-2 inline-block rounded-full px-3 py-1 text-xs font-semibold ${badge(registration.status)}`}>{registration.status}</span>
    <p className="mt-3 text-sm text-secondary">Attendance window: {registration.attendance_start ? new Date(registration.attendance_start).toLocaleString() : 'Not configured'} — {registration.attendance_end ? new Date(registration.attendance_end).toLocaleString() : 'Not configured'}</p>
    {registration.qr_available && image ? <div className="mt-4 flex flex-col items-center rounded-xl bg-white p-3 text-gray-900"><img src={image} alt={`Time-limited QR attendance pass for ${registration.name}`} className="w-[290px] max-w-full" /><p className="text-sm">Show this code to staff. Refreshes automatically.</p><p className="text-xs">Expires: {new Date(expires).toLocaleTimeString()}</p></div> : <p className="mt-4 rounded-lg bg-surface-container-low p-3 text-sm">{message || (registration.status === 'confirmed' ? 'Attendance confirmed. Your merit has been awarded.' : 'Your QR will appear during the designated attendance window.')}</p>}
  </article>;
}
export default function RegisteredProgrammes({ matricNumber, registrations = [] }) {
  return <AppLayout profile={{ name: 'Student', description: 'Registered Programmes' }}>
    <div className="mx-auto max-w-6xl py-8"><header><h1 className="text-3xl font-bold">Registered Programmes</h1><p className="mt-2 text-secondary">Your personal QR pass becomes available only during the attendance window. Staff will check your photograph before confirming attendance.</p></header>
    {!matricNumber ? <p className="mt-6 rounded-xl bg-amber-50 p-5 text-amber-900">Your student account is not linked to a verified matric number. Ask KTR staff to link your student email, matric number and registered photograph.</p> : <p className="mt-3 text-sm text-secondary">Verified matric: {matricNumber}</p>}
    <section className="mt-6 grid gap-4 md:grid-cols-2">{registrations.map(a => <Pass key={a.id} registration={a} />)}</section>
    {!registrations.length && <p className="mt-6 rounded-xl bg-surface-container-low p-6">No matched programme registrations. Check that staff imported your matric number and linked it to your account.</p>}
    </div>
  </AppLayout>;
}
