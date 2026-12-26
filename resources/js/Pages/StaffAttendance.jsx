import {useEffect,useState} from 'react';
import {router,useForm} from '@inertiajs/react';
import AppLayout from '../Components/AppLayout';

const base='/staff/live-attendance';
const input='w-full rounded-lg border border-surface-container bg-surface-container-low p-3';
const button='rounded-lg bg-primary px-4 py-2 font-semibold text-on-primary disabled:opacity-50';

export default function StaffAttendance({sessions,activities,sessionId,activityId,attendanceWindow,entries,status}) {
    const [matric,setMatric]=useState('');
    const [busy,setBusy]=useState(false);
    const form=useForm({session:sessionId,activity:activityId,starts_at:'',ends_at:''});
    const confirm=useForm({matric_number:''});
    const [sort,setSort]=useState('all');

    useEffect(()=>{form.setData(
        {session:sessionId,activity:activityId,starts_at:'',ends_at:''});
        setMatric('');confirm.clearErrors();},[sessionId,activityId]);

    useEffect(()=>{if(!attendanceWindow || status==='closed')
        return;
        
    const timer=setInterval(()=>router.reload({only:['attendanceWindow','entries','status']}),5000);
        return()=>clearInterval(timer);},[attendanceWindow?.id,status]);
    
    const found=entries.find(e=>e.matric_number===matric.trim().toUpperCase());
    const present=entries.filter(e=>e.present_at).length;
    const state=e=>e.present_at?'Present':status==='closed'?'Absent':'Pending';

    return <AppLayout profile={{name:'KTR Staff',description:'Live Attendance Tracking'}} sessionLabel="Academic Session">

    <div className="mx-auto max-w-[1500px] space-y-6 pb-10"><header className="border-b border-surface-container py-6">
        <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">
            Live Attendance Tracking
        </h1>
        <p className="mt-1 font-body-md text-body-md text-secondary">
            Confirm attendance using registered matric numbers.
        </p></header>
    <div className="grid gap-4 md:grid-cols-2"><label>Academic Session<select className={input} value={sessionId||''} onChange={e=>router.get(base,{session:e.target.value})}>
        <option value="">Choose session</option>{sessions.map(s=><option key={s.id} value={s.id}>{s.name}</option>)}
        </select></label>
            <label>Approved Activity
                <select 
                    className={input} 
                    disabled={!sessionId} 
                    value={activityId||''} 
                    onChange={e=>router.get(base,{session:sessionId,activity:e.target.value})}>
                        <option value="">Choose activity</option>
                            {activities.map(a=><option key={a.id} value={a.id}>{a.activity_name}</option>)}
        </select></label>
    </div>
    
    {activityId&&!attendanceWindow&&<form className="space-y-4 rounded-xl border border-surface-container p-5" onSubmit={e=>{e.preventDefault();form.post(base,{preserveScroll:true});}}><h2 className="text-xl font-bold">Set Attendance Window</h2><p>Malaysia time (MYT). Import the final registration list before creating the window.</p><div className="grid gap-4 md:grid-cols-2">
        <label>Start<input className={input} required type="datetime-local" value={form.data.starts_at} onChange={e=>form.setData('starts_at',e.target.value)}/></label><label>End<input className={input} required type="datetime-local" value={form.data.ends_at} onChange={e=>form.setData('ends_at',e.target.value)}/></label></div>{Object.values(form.errors).map((v,i)=><p key={i} className="text-red-700">{v}</p>)}
    <button className={button} disabled={form.processing}>Create Window</button></form>}
    {attendanceWindow&&<><section className="rounded-xl border border-surface-container p-5">
        <h2 className="text-xl font-bold capitalize">Attendance window: {status}</h2>
        <p>{attendanceWindow.starts_at} – {attendanceWindow.ends_at} MYT</p>

    </section>

        <div className="grid grid-cols-3 gap-3">{[['Total Registered',entries.length,''],['Present',present,'text-green-700'],[status==='closed'?'Absent':'Not Checked In',entries.length-present,status==='closed'?'text-red-700':'text-orange-700']].map(([label,n,color])=><div key={label} className="rounded-xl border border-surface-container p-4"><p>{label}</p><p className={'text-3xl font-bold '+color}>{n}</p></div>)}</div>
    {status==='open'&&<section className="space-y-3 rounded-xl border border-surface-container p-5">
        <h2 className="text-xl font-bold">Take Attendance</h2>
    
    <label>Matric Number<input 
        className={input} 
        value={matric} 
        onChange={e=>{setMatric(e.target.value);confirm.clearErrors();}} 
        placeholder="Enter matric number" autoComplete="off"/></label>{matric.trim()&&!found&&<p 
        className="text-orange-700">No matching registered student.</p>}{found&&<div className="space-y-2">
        
        <p className="text-xl font-bold">{found.student_name}</p>
        <p>{found.matric_number} · {found.faculty||'—'} · {found.role}</p>
        <p>{state(found)}</p>
            <button className={button} disabled={!!found.present_at||busy} onClick={()=>router.post(`${base}/${attendanceWindow.id}/confirm`,{matric_number:found.matric_number},{preserveScroll:true,onStart:()=>setBusy(true),onFinish:()=>setBusy(false),onSuccess:()=>setMatric(''),onError:errors=>confirm.setError(errors)})}>Confirm Attendance</button></div>}{Object.values(confirm.errors).map((v,i)=><p key={i} className="text-red-700">{v}</p>)}</section>}
    
    <section className="space-y-3"><div className="flex items-center justify-between"><h2 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Student Attendance</h2><select className="rounded-lg border p-2" value={sort} onChange={e=>setSort(e.target.value)}>{['all','Present','Pending','Absent'].map(s=><option key={s} value={s}>{s==='all'?'All statuses':s}</option>)}</select></div>
    <div className="overflow-x-auto rounded-xl border border-surface-container"><table className="w-full text-left"><thead className="bg-surface-container-low"><tr>{['Name','Matric Num.','Faculty','Role','Status'].map(h=><th className="p-3" key={h}>{h}</th>)}</tr></thead><tbody>{entries.filter(e=>sort==='all'||state(e)===sort).map(e=><tr className="border-t border-surface-container" key={e.matric_number}><td className="p-3">{e.student_name}</td><td className="p-3">{e.matric_number}</td><td className="p-3">{e.faculty||'—'}</td><td className="p-3">{e.role}</td><td className="p-3"><span className={'rounded-full px-3 py-1 '+(e.present_at?'bg-tertiary-fixed text-tertiary':status==='closed'?'bg-error-container text-error':'bg-amber-50 text-amber-800')}>{state(e)}</span></td></tr>)}</tbody></table></div></section></>}
    </div></AppLayout>;
}
