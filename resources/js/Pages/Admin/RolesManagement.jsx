import React, { useState, useMemo } from 'react';
import { Head } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

const adminNavigation = [
    {
        title: 'COLLEGIATE ADMINISTRATION',
        items: [
            {
                label: 'Admin Analytics Dashboard',
                icon: 'dashboard',
                href: '/admin',
            },
            {
                label: 'Activity Review & Approvals',
                icon: 'task_alt',
                href: '/admin',
            },
            {
                label: 'Support & External Links',
                icon: 'link',
                href: '/admin/support',
            },
        ],
    },
    {
        title: 'MASTER DATA MANAGEMENT',
        items: [
            {
                label: 'Roles Management',
                icon: 'badge',
                href: '/admin/master-data/roles',
                active: true,
            },
            {
                label: 'Status Management',
                icon: 'toggle_on',
                href: '#',
            },
            {
                label: 'Merit Management',
                icon: 'military_tech',
                href: '/admin/master-data/merit',
            },
        ],
    },
];

const adminProfile = {
    name: 'Dr. Faridah Hanim',
    description: 'Senior Fellow • KTR',
};

const initialRoles = [
    {
        id: 1,
        name: 'Program Director (Pengarah)',
        type: 'biru',
        points: 2,
        status: 'Active',
        desc: 'Leads overall collegiate program planning, committee coordination, and post-event reporting with Felo & KTR administration.',
    },
    {
        id: 2,
        name: 'Secretary (Setiausaha)',
        type: 'biru',
        points: 2,
        status: 'Active',
        desc: 'Manages official correspondence, meeting minutes, and merit attendance documentation.',
    },
    {
        id: 3,
        name: 'Head of Logistics',
        type: 'biru',
        points: 2,
        status: 'Active',
        desc: 'Coordinates venue booking, equipment setup, and safety compliance for KTR residential events.',
    },
    {
        id: 4,
        name: 'Committee Member (AJK)',
        type: 'biru',
        points: 2,
        status: 'Active',
        desc: 'Executes assigned operational tasks as an active organizing committee member.',
    },
    {
        id: 5,
        name: 'General Participant (Peserta)',
        type: 'merah',
        points: 1,
        status: 'Active',
        desc: 'Registered student resident attending and completing a recognized collegiate program.',
    },
    {
        id: 6,
        name: 'Townhall Attendee',
        type: 'merah',
        points: 1,
        status: 'Active',
        desc: 'Verified attendance at official Kolej Tun Razak semester townhall or assembly.',
    },
];

export default function RolesManagement() {
    const [roles, setRoles] = useState(initialRoles);
    const [activeFilter, setActiveFilter] = useState('all');
    const [searchQuery, setSearchQuery] = useState('');

    // Form State (Default: Create Mode or Edit Mode)
    const [editingId, setEditingId] = useState(null);
    const [viewingRole, setViewingRole] = useState(null);
    const [roleName, setRoleName] = useState('');
    const [meritType, setMeritType] = useState('biru');
    const [meritPoints, setMeritPoints] = useState(2);
    const [roleDesc, setRoleDesc] = useState('');
    const [toast, setToast] = useState('');

    const showToast = (msg) => {
        setToast(msg);
        setTimeout(() => setToast(''), 3000);
    };

    const filteredRoles = useMemo(() => {
        const q = searchQuery.toLowerCase().trim();
        return roles.filter((r) => {
            const matchesFilter = activeFilter === 'all' || r.type === activeFilter;
            const matchesSearch = !q || r.name.toLowerCase().includes(q);
            return matchesFilter && matchesSearch;
        });
    }, [roles, activeFilter, searchQuery]);

    const biruCount = roles.filter((r) => r.type === 'biru').length;
    const merahCount = roles.filter((r) => r.type === 'merah').length;

    // Validation checks
    const trimmedName = roleName.trim();
    const parsedPoints = Number(meritPoints);
    const isUnique =
        trimmedName.length > 0 &&
        !roles.some(
            (r) => r.name.toLowerCase() === trimmedName.toLowerCase() && r.id !== editingId
        );
    const isValidType = meritType === 'biru' || meritType === 'merah';
    const isValidPoints = Number.isInteger(parsedPoints) && parsedPoints > 0;

    const handleTypeChange = (newType) => {
        setMeritType(newType);
        setMeritPoints(newType === 'biru' ? 2 : 1);
    };

    const resetForm = () => {
        setEditingId(null);
        setRoleName('');
        setMeritType('biru');
        setMeritPoints(2);
        setRoleDesc('');
    };

    const handleEditRole = (role) => {
        setEditingId(role.id);
        setRoleName(role.name);
        setMeritType(role.type);
        setMeritPoints(role.points);
        setRoleDesc(role.desc || '');
    };

    const handleDeleteRole = (role) => {
        setRoles((prev) => prev.filter((r) => r.id !== role.id));
        if (editingId === role.id) {
            resetForm();
        }
        showToast(`Role "${role.name}" deleted.`);
    };

    const handleSaveRole = (e) => {
        e.preventDefault();
        if (!isUnique || !isValidType || !isValidPoints) return;

        if (editingId !== null) {
            setRoles((prev) =>
                prev.map((r) =>
                    r.id === editingId
                        ? {
                              ...r,
                              name: trimmedName,
                              type: meritType,
                              points: parsedPoints,
                              desc: roleDesc.trim(),
                          }
                        : r
                )
            );
            showToast(`Role "${trimmedName}" updated successfully.`);
        } else {
            const nextId = roles.length ? Math.max(...roles.map((r) => r.id)) + 1 : 1;
            setRoles((prev) => [
                ...prev,
                {
                    id: nextId,
                    name: trimmedName,
                    type: meritType,
                    points: parsedPoints,
                    status: 'Active',
                    desc: roleDesc.trim(),
                },
            ]);
            showToast(`Role "${trimmedName}" created successfully.`);
        }

        resetForm();
    };

    return (
        <AppLayout
            navigationSections={adminNavigation}
            profile={adminProfile}
            sessionLabel="Academic Session: Sem 1, 2026/2027"
        >
            <Head title="Roles Management — Master Data" />

            <div className="p-8 max-w-[1440px] w-full mx-auto space-y-6">
                {/* 1. Page Header */}
                <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">
                            <span>Master Data Management</span>
                            <span>/</span>
                            <span className="text-[#8a1538]">Roles Management</span>
                        </div>
                        <h1 className="text-2xl font-bold text-slate-900">Roles Management</h1>
                        <p className="text-sm text-slate-600 mt-1">
                            Create, update, and manage student participation roles and their assigned
                            merit points.
                        </p>
                    </div>

                    <button
                        type="button"
                        onClick={resetForm}
                        className="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-lg bg-[#8a1538] text-white text-sm font-semibold shadow-sm hover:bg-[#670024] transition-colors shrink-0 cursor-pointer"
                    >
                        <span>+ Create New Role</span>
                    </button>
                </div>

                {/* Toast Notification */}
                {toast && (
                    <div className="flex items-center justify-between rounded-xl bg-emerald-700 px-4 py-3 text-white shadow-sm">
                        <div className="flex items-center gap-2 text-sm font-medium">
                            <span className="material-symbols-outlined text-lg">check_circle</span>
                            <span>{toast}</span>
                        </div>
                        <button
                            type="button"
                            onClick={() => setToast('')}
                            className="text-white/80 hover:text-white cursor-pointer"
                        >
                            <span className="material-symbols-outlined text-base">close</span>
                        </button>
                    </div>
                )}

                {/* 2. Summary Strip (3 clean cards) */}
                <section aria-label="Roles Summary" className="grid grid-cols-1 md:grid-cols-3 gap-6">
                    {/* Card 1: Total Active Roles */}
                    <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                        <div>
                            <p className="text-xs font-semibold text-slate-500">Total Active Roles</p>
                            <p className="text-3xl font-extrabold text-slate-900 mt-1">
                                {roles.length}
                            </p>
                            <p className="text-xs text-slate-500 mt-1">
                                Configured for Sem 1, 2026/2027
                            </p>
                        </div>
                        <div className="w-12 h-12 rounded-xl bg-slate-100 flex items-center justify-center text-[#8a1538]">
                            <span className="material-symbols-outlined text-2xl">
                                workspace_premium
                            </span>
                        </div>
                    </div>

                    {/* Card 2: Committee Roles — Merit Biru */}
                    <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                                <p className="text-xs font-semibold text-slate-500">
                                    Committee Roles &mdash; Merit Biru
                                </p>
                            </div>
                            <p className="text-3xl font-extrabold text-slate-900 mt-1">
                                {biruCount}
                            </p>
                            <p className="text-xs text-blue-700 font-medium mt-1">
                                Blue, 2 pts minimum allocation
                            </p>
                        </div>
                        <div className="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-700">
                            <span className="material-symbols-outlined text-2xl">
                                military_tech
                            </span>
                        </div>
                    </div>

                    {/* Card 3: Participant Roles — Merit Merah */}
                    <div className="bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex items-center justify-between">
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="w-2.5 h-2.5 rounded-full bg-[#8a1538]"></span>
                                <p className="text-xs font-semibold text-slate-500">
                                    Participant Roles &mdash; Merit Merah
                                </p>
                            </div>
                            <p className="text-3xl font-extrabold text-slate-900 mt-1">
                                {merahCount}
                            </p>
                            <p className="text-xs text-[#8a1538] font-medium mt-1">
                                Red, 1 pt minimum allocation
                            </p>
                        </div>
                        <div className="w-12 h-12 rounded-xl bg-[#ffd9dd] flex items-center justify-center text-[#8a1538]">
                            <span className="material-symbols-outlined text-2xl">groups</span>
                        </div>
                    </div>
                </section>

                {/* 3. Main Two-Column Workspace */}
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    {/* Left/Main Column (Role Directory Table) - 8 columns */}
                    <section className="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                        {/* Table Toolbar: Search & Filter Tabs */}
                        <div className="p-5 border-b border-slate-100 space-y-4">
                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                <h2 className="text-base font-bold text-slate-900">
                                    Role Directory
                                </h2>
                                <div className="relative w-full sm:w-64">
                                    <span className="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg">
                                        search
                                    </span>
                                    <input
                                        type="text"
                                        value={searchQuery}
                                        onChange={(e) => setSearchQuery(e.target.value)}
                                        placeholder="Search role name..."
                                        className="w-full h-10 pl-10 pr-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#8a1538]"
                                    />
                                </div>
                            </div>

                            {/* Filter Tabs */}
                            <div
                                aria-label="Filter roles by merit type"
                                className="flex flex-wrap items-center gap-2"
                                role="tablist"
                            >
                                {[
                                    { key: 'all', label: 'All Roles' },
                                    { key: 'biru', label: 'Committee (Merit Biru)' },
                                    { key: 'merah', label: 'Participant (Merit Merah)' },
                                ].map((tab) => (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setActiveFilter(tab.key)}
                                        className={`px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer ${
                                            activeFilter === tab.key
                                                ? 'bg-[#8a1538] text-white'
                                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200 hover:text-slate-900'
                                        }`}
                                    >
                                        {tab.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {/* Role Directory Table */}
                        <div className="overflow-x-auto">
                            <table className="w-full text-left border-collapse">
                                <thead>
                                    <tr className="bg-slate-50 border-b border-slate-200 h-10">
                                        <th className="px-5 text-[11px] font-bold text-slate-500 uppercase">
                                            Role Name
                                        </th>
                                        <th className="px-4 text-[11px] font-bold text-slate-500 uppercase">
                                            Merit Type
                                        </th>
                                        <th className="px-4 text-[11px] font-bold text-slate-500 uppercase">
                                            Assigned Points
                                        </th>
                                        <th className="px-4 text-[11px] font-bold text-slate-500 uppercase">
                                            Status
                                        </th>
                                        <th className="px-5 text-[11px] font-bold text-slate-500 uppercase text-right">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-slate-100 text-sm">
                                    {filteredRoles.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan="5"
                                                className="px-5 py-8 text-center text-xs text-slate-500"
                                            >
                                                No roles match your current filter or search.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredRoles.map((role) => {
                                            const isBiru = role.type === 'biru';
                                            return (
                                                <tr
                                                    key={role.id}
                                                    className="h-[52px] hover:bg-slate-50/80 transition-colors"
                                                >
                                                    <td className="px-5 py-3 font-semibold text-slate-900">
                                                        {role.name}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <span
                                                            className={`inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border ${
                                                                isBiru
                                                                    ? 'bg-blue-100 text-blue-800 border-blue-200'
                                                                    : 'bg-[#ffd9dd] text-[#8a1538] border-red-200'
                                                            }`}
                                                        >
                                                            {isBiru
                                                                ? 'Committee • Merit Biru'
                                                                : 'Participant • Merit Merah'}
                                                        </span>
                                                    </td>
                                                    <td className="px-4 py-3 font-bold text-slate-900">
                                                        +{role.points}{' '}
                                                        {role.points === 1 ? 'pt' : 'pts'}
                                                    </td>
                                                    <td className="px-4 py-3">
                                                        <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                            <span className="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                                            {role.status}
                                                        </span>
                                                    </td>
                                                    <td className="px-5 py-3 text-right">
                                                        <div className="inline-flex items-center gap-1">
                                                            <button
                                                                type="button"
                                                                onClick={() => setViewingRole(role)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-blue-50 hover:text-blue-700 transition-colors cursor-pointer"
                                                                title="View Role Details"
                                                                aria-label={`View ${role.name}`}
                                                            >
                                                                <span className="material-symbols-outlined text-lg">
                                                                    visibility
                                                                </span>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => handleEditRole(role)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-[#8a1538] transition-colors cursor-pointer"
                                                                title="Edit Role"
                                                                aria-label={`Edit ${role.name}`}
                                                            >
                                                                <span className="material-symbols-outlined text-lg">
                                                                    edit
                                                                </span>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                onClick={() => handleDeleteRole(role)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:bg-red-50 hover:text-red-700 transition-colors cursor-pointer"
                                                                title="Delete Role"
                                                                aria-label={`Delete ${role.name}`}
                                                            >
                                                                <span className="material-symbols-outlined text-lg">
                                                                    delete
                                                                </span>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {/* Right Column (Create / Edit Role & Validation Panel) - 4 columns */}
                    <aside className="lg:col-span-4 space-y-4">
                        <div className="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
                            <div className="pb-3 border-b border-slate-100 flex items-center justify-between">
                                <h2 className="text-base font-bold text-slate-900">
                                    Role Configuration &amp; Validation
                                </h2>
                                <span
                                    className={`px-2.5 py-0.5 rounded-full text-[11px] font-bold ${
                                        editingId !== null
                                            ? 'bg-amber-100 text-amber-800'
                                            : 'bg-slate-100 text-slate-700'
                                    }`}
                                >
                                    {editingId !== null ? 'Edit Mode' : 'Create Mode'}
                                </span>
                            </div>

                            <form onSubmit={handleSaveRole} className="space-y-4">
                                {/* Role Name */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Role Name
                                    </label>
                                    <input
                                        type="text"
                                        value={roleName}
                                        onChange={(e) => setRoleName(e.target.value)}
                                        placeholder="e.g., Program Director (Pengarah)"
                                        className="w-full h-[42px] px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#8a1538]"
                                    />
                                </div>

                                {/* Merit Type Selector */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Merit Type
                                    </label>
                                    <select
                                        value={meritType}
                                        onChange={(e) => handleTypeChange(e.target.value)}
                                        className="w-full h-[42px] px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-900 focus:outline-none focus:bg-white focus:border-[#8a1538]"
                                    >
                                        <option value="biru">
                                            Committee &mdash; Merit Biru (Blue Merits)
                                        </option>
                                        <option value="merah">
                                            Participant &mdash; Merit Merah (Red Merits)
                                        </option>
                                    </select>
                                </div>

                                {/* Assigned Merit Points */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Assigned Merit Points
                                    </label>
                                    <input
                                        type="number"
                                        min="1"
                                        step="1"
                                        value={meritPoints}
                                        onChange={(e) => setMeritPoints(e.target.value)}
                                        className="w-full h-[42px] px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-900 focus:outline-none focus:bg-white focus:border-[#8a1538]"
                                    />
                                </div>

                                {/* Role Description / Criteria */}
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                                        Role Description / Criteria
                                    </label>
                                    <textarea
                                        rows="3"
                                        value={roleDesc}
                                        onChange={(e) => setRoleDesc(e.target.value)}
                                        placeholder="Describe responsibilities and merit eligibility criteria..."
                                        className="w-full p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:bg-white focus:border-[#8a1538]"
                                    />
                                </div>

                                {/* Validation Status Box */}
                                <div className="rounded-lg bg-emerald-50 border border-emerald-200 p-3.5 space-y-1.5">
                                    <div className="text-[11px] font-bold text-emerald-900 uppercase tracking-wider">
                                        Validation Status
                                    </div>
                                    <ul className="space-y-1 text-xs">
                                        <li
                                            className={`flex items-center gap-2 ${
                                                isUnique ? 'text-emerald-800' : 'text-red-600'
                                            }`}
                                        >
                                            <span>{isUnique ? '✓' : '✕'}</span>
                                            <span>
                                                {isUnique
                                                    ? 'Role name is unique'
                                                    : 'Role name must be non-empty and unique'}
                                            </span>
                                        </li>
                                        <li className="flex items-center gap-2 text-emerald-800">
                                            <span>✓</span>
                                            <span>Valid merit type selected</span>
                                        </li>
                                        <li
                                            className={`flex items-center gap-2 ${
                                                isValidPoints ? 'text-emerald-800' : 'text-red-600'
                                            }`}
                                        >
                                            <span>{isValidPoints ? '✓' : '✕'}</span>
                                            <span>
                                                {isValidPoints
                                                    ? 'Positive integer points assigned'
                                                    : 'Enter a positive whole number'}
                                            </span>
                                        </li>
                                    </ul>
                                </div>

                                {/* Action Buttons */}
                                <div className="flex items-center gap-3 pt-2">
                                    <button
                                        type="submit"
                                        disabled={!isUnique || !isValidPoints}
                                        className="flex-1 h-11 px-4 rounded-lg bg-[#8a1538] text-white text-xs font-semibold hover:bg-[#670024] transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    >
                                        Validate &amp; Save Role
                                    </button>
                                    <button
                                        type="button"
                                        onClick={resetForm}
                                        className="h-11 px-4 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition-colors cursor-pointer"
                                    >
                                        Cancel
                                    </button>
                                </div>
                            </form>
                        </div>

                        {/* Info Banner Below */}
                        <div className="rounded-xl bg-slate-100 border border-slate-200 p-4 flex items-start gap-3">
                            <span className="material-symbols-outlined text-[#8a1538] shrink-0 mt-0.5 text-lg">
                                info
                            </span>
                            <p className="text-xs text-slate-600 leading-relaxed">
                                Updates to role points automatically recalculate students' total
                                accumulated merit points.
                            </p>
                        </div>
                    </aside>
                </div>
            </div>
            {/* View Role Details Modal */}
            {viewingRole && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
                    onClick={() => setViewingRole(null)}
                >
                    <div
                        className="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-lg w-full overflow-hidden"
                        onClick={(e) => e.stopPropagation()}
                    >
                        {/* Modal Header */}
                        <div className="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                            <div className="flex items-center gap-2.5">
                                <div className="w-9 h-9 rounded-xl bg-[#ffd9dd] text-[#8a1538] flex items-center justify-center">
                                    <span className="material-symbols-outlined text-xl">badge</span>
                                </div>
                                <div>
                                    <p className="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                        Role Details &bull; US011
                                    </p>
                                    <h3 className="text-base font-bold text-slate-900">
                                        {viewingRole.name}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setViewingRole(null)}
                                className="p-1.5 rounded-lg text-slate-400 hover:bg-slate-200/70 hover:text-slate-700 transition-colors cursor-pointer"
                                aria-label="Close modal"
                            >
                                <span className="material-symbols-outlined text-lg">close</span>
                            </button>
                        </div>

                        {/* Modal Body */}
                        <div className="p-6 space-y-4">
                            <div className="grid grid-cols-2 gap-3">
                                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                        Merit Category
                                    </p>
                                    <div className="mt-1.5">
                                        <span
                                            className={`inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border ${
                                                viewingRole.type === 'biru'
                                                    ? 'bg-blue-100 text-blue-800 border-blue-200'
                                                    : 'bg-[#ffd9dd] text-[#8a1538] border-red-200'
                                            }`}
                                        >
                                            {viewingRole.type === 'biru'
                                                ? 'Committee • Merit Biru'
                                                : 'Participant • Merit Merah'}
                                        </span>
                                    </div>
                                </div>

                                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80">
                                    <p className="text-[11px] font-semibold text-slate-500 uppercase">
                                        Assigned Points
                                    </p>
                                    <p className="text-lg font-extrabold text-slate-900 mt-1">
                                        +{viewingRole.points}{' '}
                                        {viewingRole.points === 1 ? 'Point' : 'Points'}
                                    </p>
                                </div>
                            </div>

                            <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between">
                                <span className="text-xs font-semibold text-slate-600">
                                    Allocation Status
                                </span>
                                <span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                    <span className="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
                                    {viewingRole.status}
                                </span>
                            </div>

                            <div>
                                <p className="text-xs font-bold text-slate-700 mb-1.5">
                                    Role Description &amp; Merit Criteria
                                </p>
                                <div className="p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 leading-relaxed">
                                    {viewingRole.desc ||
                                        'No additional description or criteria provided for this role.'}
                                </div>
                            </div>
                        </div>

                        {/* Modal Footer */}
                        <div className="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                onClick={() => {
                                    const roleToEdit = viewingRole;
                                    setViewingRole(null);
                                    handleEditRole(roleToEdit);
                                }}
                                className="inline-flex items-center gap-1.5 h-9 px-4 rounded-lg bg-[#8a1538] text-white text-xs font-semibold hover:bg-[#670024] transition-colors cursor-pointer"
                            >
                                <span className="material-symbols-outlined text-sm">edit</span>
                                <span>Edit Role</span>
                            </button>
                            <button
                                type="button"
                                onClick={() => setViewingRole(null)}
                                className="h-9 px-4 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-100 transition-colors cursor-pointer"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}