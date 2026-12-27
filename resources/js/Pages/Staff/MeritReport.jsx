import { useState } from 'react';
import { router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

const base = '/staff/merit-report';

const input =
    'w-full rounded-lg border border-surface-container bg-surface-container-low p-3';

const button =
    'inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 font-semibold text-on-primary disabled:opacity-50';

const secondaryButton =
    'inline-flex items-center justify-center gap-2 rounded-lg border border-surface-container px-4 py-2 font-semibold text-primary hover:bg-surface-container-low';

export default function MeritReport({
    sessions = [],
    activities = [],
    students = [],
    selectedSession,
    selectedActivity,
    sessionName,
    activityName,
    search = '',
    sort = 'highest',
    summary = {},
}) {
    const [searchTerm, setSearchTerm] = useState(search);
    const [expandedStudent, setExpandedStudent] = useState(null);

    const number = (value) =>
        Number(value || 0).toLocaleString('en-MY');

    const currentFilters = {
        session: selectedSession || '',
        activity: selectedActivity || '',
        search,
        sort,
    };

    const updateFilters = (changes = {}) => {
        setExpandedStudent(null);

        router.get(
            base,
            { ...currentFilters, ...changes },
            {
                preserveScroll: true,
                preserveState: true,
                replace: true,
            }
        );
    };

    const exportUrl = (matric = null) => {
        const params = new URLSearchParams();

        Object.entries(currentFilters).forEach(([key, value]) => {
            if (value !== '' && value !== null) {
                params.set(key, value);
            }
        });

        if (matric) {
            params.set('matric', matric);
        }

        return `${base}/pdf?${params.toString()}`;
    };

    const cards = [
        {
            label: 'Total Students',
            value: summary.total_students,
            icon: 'groups',
            color: 'text-primary',
        },
        {
            label: 'Total Activities',
            value: summary.total_activities,
            icon: 'event',
            color: 'text-primary',
        },
        {
            label: 'Attendance Points',
            value: summary.total_assigned,
            icon: 'fact_check',
            color: 'text-green-700',
        },
        {
            label: 'Total Merit Points',
            value: summary.total_points,
            icon: 'workspace_premium',
            color: 'text-primary',
        },
    ];

    return (
        <AppLayout
            profile={{
                name: 'KTR Staff',
                description: 'Generate Merit Report',
            }}
            sessionLabel={sessionName || 'Academic Session'}
        >
            <div className="mx-auto max-w-[1500px] space-y-6 pb-10">

                {/* Page heading */}
                <header className="border-b border-surface-container py-6">
                    <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">
                        Generate Merit Report
                    </h1>

                    <p className="mt-1 font-body-md text-body-md text-secondary">
                        Monitor student participation and accumulated
                        merit points across college activities.
                    </p>
                </header>

                {/* Summary cards */}
                <div className="grid grid-cols-2 gap-4 xl:grid-cols-4">
                    {cards.map((card) => (
                        <div
                            key={card.label}
                            className="rounded-xl border border-surface-container bg-surface-container-lowest p-5"
                        >
                            <div className="mb-3 flex items-center justify-between">
                                <p className="text-sm text-secondary">
                                    {card.label}
                                </p>

                                <span className={`material-symbols-outlined ${card.color}`}>
                                    {card.icon}
                                </span>
                            </div>

                            <p className={`text-3xl font-bold ${card.color}`}>
                                {number(card.value)}
                            </p>
                        </div>
                    ))}
                </div>

                {/* Merit category summary */}
                <div className="grid gap-4 md:grid-cols-2">
                    <div className="rounded-xl border border-surface-container p-5">
                        <div className="flex items-center gap-3">
                            <span className="material-symbols-outlined text-blue-700">
                                military_tech
                            </span>

                            <div>
                                <p className="text-sm text-secondary">
                                    Total Awarded Merit Biru
                                </p>

                                <p className="text-2xl font-bold text-blue-700">
                                    {number(summary.total_biru)}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className="rounded-xl border border-surface-container p-5">
                        <div className="flex items-center gap-3">
                            <span className="material-symbols-outlined text-red-700">
                                military_tech
                            </span>

                            <div>
                                <p className="text-sm text-secondary">
                                    Total Awarded Merit Merah
                                </p>

                                <p className="text-2xl font-bold text-red-700">
                                    {number(summary.total_merah)}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                {/* Filters */}
                <section className="space-y-4 rounded-xl border border-surface-container p-5">
                    <h2 className="text-lg font-bold text-on-surface">
                        Report Filters
                    </h2>

                    <div className="grid gap-4 md:grid-cols-2">

                        <label className="space-y-2">
                            <span className="text-sm font-medium">
                                Academic Session
                            </span>

                            <select
                                className={input}
                                value={selectedSession || ''}
                                onChange={(e) =>
                                    updateFilters({
                                        session: e.target.value,
                                        activity: '',
                                    })
                                }
                            >
                                <option value="" disabled>
                                    Choose academic session
                                </option>

                                {sessions.map((session) => (
                                    <option
                                        key={session.id}
                                        value={session.id}
                                    >
                                        {session.name}
                                        {session.is_current
                                            ? ' (Current)'
                                            : ''}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="space-y-2">
                            <span className="text-sm font-medium">
                                Approved Activity
                            </span>

                            <select
                                className={input}
                                value={selectedActivity || ''}
                                disabled={!selectedSession}
                                onChange={(e) =>
                                    updateFilters({
                                        activity: e.target.value,
                                    })
                                }
                            >
                                <option value="">All Activities</option>

                                {activities.map((activity) => (
                                    <option
                                        key={activity.id}
                                        value={activity.id}
                                    >
                                        {activity.activity_name}
                                    </option>
                                ))}
                            </select>
                        </label>
                    </div>

                    <form
                        className="flex flex-wrap items-end gap-3"
                        onSubmit={(e) => {
                            e.preventDefault();
                            updateFilters({ search: searchTerm });
                        }}
                    >
                        <label className="min-w-[220px] flex-1 space-y-2">
                            <span className="text-sm font-medium">
                                Search Student
                            </span>

                            <input
                                className={input}
                                value={searchTerm}
                                maxLength={255}
                                onChange={(e) =>
                                    setSearchTerm(e.target.value)
                                }
                                placeholder="Search name or matric number"
                            />
                        </label>

                        <button type="submit" className={button}>
                            <span className="material-symbols-outlined text-xl">
                                search
                            </span>
                            Search
                        </button>

                        <button
                            type="button"
                            className={secondaryButton}
                            onClick={() => {
                                setSearchTerm('');
                                updateFilters({
                                    search: '',
                                    activity: '',
                                    sort: 'highest',
                                });
                            }}
                        >
                            Reset
                        </button>
                    </form>
                </section>

                {/* Student merit records */}
                <section className="space-y-4">

                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-xl font-bold text-on-surface">
                                Student Merit Records
                            </h2>

                            <p className="mt-1 text-sm text-secondary">
                                {number(students.length)} students
                                {' · '}
                                {activityName || 'All Activities'}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <select
                                aria-label="Sort merit records"
                                className="rounded-lg border border-surface-container bg-surface-container-low p-2"
                                value={sort}
                                onChange={(e) =>
                                    updateFilters({ sort: e.target.value })
                                }
                            >
                                <option value="highest">
                                    Highest Merit Points
                                </option>
                                <option value="lowest">
                                    Lowest Merit Points
                                </option>
                                <option value="name">
                                    Student Name (A-Z)
                                </option>
                            </select>

                            {students.length > 0 ? (
                                <a
                                    href={exportUrl()}
                                    className={button}
                                >
                                    <span className="material-symbols-outlined text-xl">
                                        picture_as_pdf
                                    </span>
                                    Export PDF
                                </a>
                            ) : (
                                <button className={button} disabled>
                                    Export PDF
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="overflow-x-auto rounded-xl border border-surface-container">
                        <table className="w-full text-left">
                            <thead className="bg-surface-container-low">
                                <tr>
                                    {[
                                        'Student',
                                        'Activities',
                                        'Attendance',
                                        'Merit Biru',
                                        'Merit Merah',
                                        'Awarded Points',
                                        'Total Points',
                                        'Actions',
                                    ].map((heading) => (
                                        <th
                                            key={heading}
                                            className="whitespace-nowrap p-3 text-sm font-semibold"
                                        >
                                            {heading}
                                        </th>
                                    ))}
                                </tr>
                            </thead>

                            <tbody>
                                {students.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={8}
                                            className="p-12 text-center text-secondary"
                                        >
                                            <span className="material-symbols-outlined mb-2 text-4xl">
                                                description
                                            </span>

                                            <p className="font-semibold">
                                                No merit records found
                                            </p>

                                            <p className="mt-1 text-sm">
                                                Select another session or
                                                adjust the report filters.
                                            </p>
                                        </td>
                                    </tr>
                                )}

                                {students.map((student) => (
                                    <StudentRow
                                        key={student.matric_number}
                                        student={student}
                                        expanded={
                                            expandedStudent ===
                                            student.matric_number
                                        }
                                        onToggle={() =>
                                            setExpandedStudent(
                                                expandedStudent ===
                                                student.matric_number
                                                    ? null
                                                    : student.matric_number
                                            )
                                        }
                                        pdfUrl={exportUrl(
                                            student.matric_number
                                        )}
                                        number={number}
                                    />
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>

                {/* Calculation explanation */}
                <section className="rounded-xl border border-surface-container bg-surface-container-low p-4">
                    <div className="flex items-start gap-3">
                        <span className="material-symbols-outlined text-primary">
                            info
                        </span>

                        <div className="space-y-1 text-sm text-secondary">
                            <p className="font-semibold text-on-surface">
                                Understanding Merit Points
                            </p>

                            <p>
                                Total merit points consist of assigned
                                attendance points and recorded awarded
                                merit points.
                            </p>

                            <p>
                                Merit Biru is worth 1 point and Merit
                                Merah is worth 3 points under the
                                existing merit calculation rules.
                            </p>

                            <p>
                                Attendance points are assigned after
                                attendance windows are finalized.
                                Reports use the awarded points
                                currently stored in the database.
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}

function StudentRow({
    student,
    expanded,
    onToggle,
    pdfUrl,
    number,
}) {
    return (
        <>
            <tr className="border-t border-surface-container hover:bg-surface-container-low">
                <td className="p-3">
                    <p className="font-semibold text-on-surface">
                        {student.student_name}
                    </p>

                    <p className="text-sm text-secondary">
                        {student.matric_number}
                    </p>

                    <p className="text-xs text-secondary">
                        {student.faculty || 'Not specified'}
                    </p>
                </td>

                <td className="p-3">
                    {number(student.activity_count)}
                </td>

                <td className="p-3">
                    {number(student.assigned_points)}
                </td>

                <td className="p-3 font-semibold text-blue-700">
                    {number(student.merit_biru)}
                </td>

                <td className="p-3 font-semibold text-red-700">
                    {number(student.merit_merah)}
                </td>

                <td className="p-3">
                    {number(student.awarded_points)}
                </td>

                <td className="p-3">
                    <span className="rounded-full bg-surface-container-low px-3 py-1 font-bold text-primary">
                        {number(student.total_points)}
                    </span>
                </td>

                <td className="p-3">
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={onToggle}
                            aria-expanded={expanded}
                            title="View merit breakdown"
                            className="rounded-lg p-2 text-primary hover:bg-surface-container"
                        >
                            <span className="material-symbols-outlined">
                                {expanded
                                    ? 'expand_less'
                                    : 'expand_more'}
                            </span>
                        </button>

                        <a
                            href={pdfUrl}
                            title="Download individual merit report"
                            aria-label={`Download report for ${student.student_name}`}
                            className="rounded-lg p-2 text-primary hover:bg-surface-container"
                        >
                            <span className="material-symbols-outlined">
                                picture_as_pdf
                            </span>
                        </a>
                    </div>
                </td>
            </tr>

            {expanded && (
                <tr className="border-t border-surface-container">
                    <td colSpan={8} className="bg-surface-container-low p-5">
                        <div className="space-y-4">
                            <div>
                                <h3 className="font-bold text-on-surface">
                                    Individual Merit Breakdown
                                </h3>

                                <p className="text-sm text-secondary">
                                    {student.student_name}
                                    {' · '}
                                    {student.matric_number}
                                </p>
                            </div>

                            <div className="overflow-x-auto rounded-lg border border-surface-container bg-surface-container-lowest">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-surface-container-low">
                                        <tr>
                                            {[
                                                'Activity',
                                                'Date',
                                                'Role',
                                                'Attendance',
                                                'Biru',
                                                'Merah',
                                                'Awarded',
                                                'Total',
                                            ].map((heading) => (
                                                <th
                                                    key={heading}
                                                    className="whitespace-nowrap p-3"
                                                >
                                                    {heading}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>

                                    <tbody>
                                        {student.activities.map((activity, index) => (
                                            <tr
                                                key={`${activity.activity_id}-${index}`}
                                                className="border-t border-surface-container"
                                            >
                                                <td className="p-3 font-medium">
                                                    {activity.activity_name}
                                                </td>

                                                <td className="whitespace-nowrap p-3">
                                                    {activity.activity_date}
                                                </td>

                                                <td className="p-3">
                                                    {activity.role}
                                                </td>

                                                <td className="p-3">
                                                    {number(activity.assigned_points)}
                                                </td>

                                                <td className="p-3 text-blue-700">
                                                    {number(activity.merit_biru)}
                                                </td>

                                                <td className="p-3 text-red-700">
                                                    {number(activity.merit_merah)}
                                                </td>

                                                <td className="p-3">
                                                    {number(activity.awarded_points)}
                                                </td>

                                                <td className="p-3 font-bold text-primary">
                                                    {number(
                                                        Number(activity.assigned_points || 0) +
                                                        Number(activity.awarded_points || 0)
                                                    )}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p className="font-bold text-primary">
                                    Accumulated Merit Points:{' '}
                                    {number(student.total_points)}
                                </p>

                                <a href={pdfUrl} className={button}>
                                    <span className="material-symbols-outlined text-xl">
                                        download
                                    </span>
                                    Download Student Report
                                </a>
                            </div>
                        </div>
                    </td>
                </tr>
            )}
        </>
    );
}