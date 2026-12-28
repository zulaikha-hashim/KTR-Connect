import { usePage } from '@inertiajs/react';

const sharedNavigation = [
  {
    title: 'Student Resident',
    items: [
      { label: 'Dashboard', icon: 'verified', path: 'student-dashboard', href: '/student/dashboard' },
      { label: 'College Org Chart', icon: 'account_tree', path: 'student-org-chart', href: '/student/organization-chart' },
      { label: 'Fellow Duty Roster', icon: 'event_available', path: 'student-duty-roster', href: '/student/duty-roster' },
      { label: 'View Merit', icon: 'workspace_premium', path: 'student-merit', href: '/student/merit' },
      { label: 'PIC directory', icon: 'contacts', path: 'student-pic-directory', href: '/student/support' },
      { label: 'MyRoom', icon: 'bed', path: 'student-hostel-my-room', href: '/student/hostel/my-room' },
    ],
  },
  {
    title: 'Felo & Staff Operations',
    items: [
      { label: 'Dashboard', icon: 'space_dashboard', path: 'staff-dashboard', href: '/staff/dashboard' },
      { label: 'Manage Activities & Approval Letters', icon: 'post_add', path: 'manage-activities-and-proposals', href: '/' },
      { label: 'Record Participation (Excel)', icon: 'table_view', path: 'participation-records', href: '/staff/participation-records' },
      { label: 'Live Attendance Tracking', icon: 'fact_check', path: 'live-attendance', href: '/staff/live-attendance' },
      { label: 'Generate Merit Report', icon: 'assessment', path: 'merit-report', href: '/staff/merit-report' },
      { label: 'Add Students to Approved Activities', icon: 'group_add', path: 'upload-student-data', href: '/staff/students/upload' },
    ],
  },
  {
    title: 'Collegiate Administration',
    items: [
      { label: 'Dashboard', icon: 'dashboard', path: 'collegiate-admin-dashboard', href: '/admin/dashboard' },
      { label: 'Account Management', icon: 'manage_accounts', path: 'account-management', href: '/admin/accounts' },
      { label: 'Activity Review & Approvals', icon: 'fact_check', path: 'activity-reviews-and-approvals', href: '/admin' },
      { label: 'Support & External Links', icon: 'link', path: 'admin-support', href: '/admin/support' },
      { label: 'Upload / Update Bus Schedule', icon: 'directions_bus', path: 'bus-schedule', href: '/admin/bus-schedule' },
    ],
  },
  {
    title: 'Master Data Management',
    items: [
      { label: 'Roles Management', icon: 'badge', path: 'roles-management', href: '/admin/master-data/roles' },
      { label: 'Merit Management', icon: 'military_tech', path: 'merit-management', href: '/admin/master-data/merit' },
      { label: 'Status Management', icon: 'toggle_on', path: 'status-management', href: '#' },
      { label: 'Fellow Duty Management', icon: 'event_available', path: 'fellow-duty-management', href: '/admin/fellow-duty' },
      { label: 'PIC Directory Management', icon: 'contacts', path: 'pic-directory-management', href: '/admin/pic-directory' },
      { label: 'Update Chatbot Information', icon: 'smart_toy', path: 'update-chatbot-information', href: '/admin?modal=chatbot' },
    ],
  },
  {
    title: 'Hostel Management',
    items: [
      { label: 'Room Inventory', icon: 'meeting_room', path: 'admin-hostel-rooms', href: '/admin/hostel/rooms' },
      { label: 'Activity History', icon: 'history', path: 'admin-hostel-activity-history', href: '/admin/hostel/activity-history' },
      { label: 'Block Designation', icon: 'rule', path: 'admin-hostel-block-eligibility', href: '/admin/hostel/block-eligibility' },
      { label: 'Hostel Simulation', icon: 'science', path: 'admin-hostel-simulation', href: '/admin/hostel/simulation/students' },
    ],
  },
];

const sectionsByRole = {
  staff: ['Felo & Staff Operations'],
  admin: ['Collegiate Administration', 'Hostel Management', 'Master Data Management'],
  student: ['Student Resident'],
};

const restrictedPathsByRole = {
  staff: ['/admin', '/student'],
  admin: ['/staff', '/student'],
  student: ['/admin', '/staff'],
};

function itemIsAllowedForRole(item, role) {
  if (typeof item.href !== 'string' || !item.href.startsWith('/')) return true;

  return !(restrictedPathsByRole[role] || []).some((prefix) =>
    item.href === prefix ||
    item.href.startsWith(`${prefix}/`) ||
    item.href.startsWith(`${prefix}?`)
  );
}

function mergeNavigation(pageSections = [], role) {
  const merged = [];
  const existingItems = new Map();
  const allowedSections = sectionsByRole[role] ?? [];

  for (const section of [...sharedNavigation, ...pageSections]) {
    if (!allowedSections.includes(section.title)) continue;

    let group = merged.find((item) => item.title === section.title);
    if (!group) {
      group = { title: section.title, items: [] };
      merged.push(group);
    }

    for (const item of section.items.filter((entry) =>
      entry.status !== 'archived' && itemIsAllowedForRole(entry, role)
    )) {
      const key = item.path || item.label;

      if (existingItems.has(key)) {
        Object.assign(existingItems.get(key), item);
      } else {
        const copy = { ...item };
        group.items.push(copy);
        existingItems.set(key, copy);
      }
    }
  }

  return merged.filter((section) => section.items.length > 0);
}

export default function AppSidebar({ pageSections = [], mobileOpen = false, onClose }) {
  const { url, component, props } = usePage();
  const currentPath = url.split(/[?#]/)[0];
  const currentQuery = url.split('?')[1]?.split('#')[0] ?? '';
  const routeRole = currentPath.startsWith('/admin') || component.startsWith('Admin')
    ? 'admin'
    : currentPath.startsWith('/student') || component.startsWith('Student')
      ? 'student'
      : 'staff';
  const role = props.auth?.user?.role ?? routeRole;
  const navigation = mergeNavigation(pageSections, role);

  const matchingItems = navigation.flatMap((section) =>
    section.items.filter((item) => {
      if (typeof item.href !== 'string' || !item.href.startsWith('/')) return false;

      const [path, query = ''] = item.href.split('?');
      return (
        path === currentPath &&
        (
          path === '/staff/merit-report' ||
          query.split('#')[0] === currentQuery
        )
      );
    })
  );
  const activeItem = matchingItems.find((item) => item.active) ?? matchingItems[0];
  const sections = navigation.map((section) => ({
    ...section,
    items: section.items.map((item) => ({ ...item, active: item === activeItem })),
  }));

  return (
    <>
      {mobileOpen && (
        <button
          aria-label="Close navigation menu"
          className="fixed inset-0 z-40 bg-black/40 lg:hidden"
          onClick={onClose}
          type="button"
        />
      )}
      <aside className={`fixed left-0 top-0 z-50 h-full w-72 flex-col bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)] ${mobileOpen ? 'flex' : 'hidden'} lg:flex`}>
        <div className="flex h-16 items-center gap-3 bg-surface-container-lowest px-space-lg">
          <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-container text-on-primary shadow-sm">
            <span className="material-symbols-outlined text-[24px]">school</span>
          </div>
          <div className="flex flex-col">
            <span className="font-headline-sm text-headline-sm leading-tight text-primary">
              Kolej Tun Razak
            </span>
            <span className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">
              UTM Residensi &amp; Merit
            </span>
          </div>
          <button
            aria-label="Close navigation menu"
            className="ml-auto inline-flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition hover:bg-surface-container hover:text-on-surface lg:hidden"
            onClick={onClose}
            type="button"
          >
            <span aria-hidden="true" className="material-symbols-outlined">close</span>
          </button>
        </div>

        <div className="flex-1 space-y-space-md overflow-y-auto px-space-md py-space-md">
          {sections.map((section) => (
            <div className="space-y-space-xs pt-space-xs" key={section.title}>
              <p className="px-space-sm font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                {section.title}
              </p>
              <nav className="space-y-1">
                {section.items.map((item) => (
                  <a
                    aria-current={item.active ? 'page' : undefined}
                    className={`flex items-center gap-3 rounded-lg px-space-sm py-2.5 transition-all ${
                      item.active
                        ? 'bg-primary-container font-label-lg text-on-primary shadow-sm'
                        : 'font-body-md text-body-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'
                    }`}
                    data-path={item.path}
                    href={item.href}
                    key={item.label}
                    onClick={onClose}
                  >
                    <span className="material-symbols-outlined text-[20px]">{item.icon}</span>
                    <span>{item.label}</span>
                  </a>
                ))}
              </nav>
            </div>
          ))}
        </div>

        <div className="bg-surface-container-low p-space-md">
          <div className="flex items-center justify-between text-on-surface-variant">
            <span className="font-label-sm text-label-sm">UTM Skudai Campus</span>
            <span className="font-code text-code text-secondary">v2.6.4</span>
          </div>
        </div>
      </aside>
    </>
  );
}
