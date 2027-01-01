import '../../css/AppLayout.css';
import AppSidebar from './AppSidebar';
import AppTopbar from './AppTopbar';
import FlashMessage from './FlashMessage';
import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import ToastNotification from './ToastNotification';

const sharedNavigation = [
  {
    title: 'Student Resident',
    items: [
      {
        label: 'MyRoom',
        icon: 'bed',
        path: 'student-hostel-my-room',
        href: '/student/hostel/my-room',
      },
      {
        label: 'Merit & Room Eligibility',
        icon: 'verified',
        path: 'student-merit-and-room-eligibility',
        href: '#',
      },
      {
        label: 'View Merit',
        icon: 'verified',
        href: '/student/merit',
      },
      {
        label: 'Activity Directory & Details',
        icon: 'event_available',
        path: 'student-activity-directory',
        href: '#',
      },
    ],
  },
  {
    title: 'Felo & Staff Operations',
    items: [
      {
        label: 'Manage Activities',
        icon: 'post_add',
        path: 'manage-activities-and-proposals',
        href: '/',
      },
      {
        label: 'Record Participation (CSV/Excel)',
        icon: 'upload_file',
        path: 'record-participation-upload',
        href: '#',
      },
      {
        label: 'Merit Status Reports',
        icon: 'summarize',
        path: 'staff-merit-analytics-reports',
        href: '#',
      },
    ],
  },
  {
    title: 'Collegiate Administration',
    items: [
      {
        label: 'Activity Review & Approvals',
        icon: 'fact_check',
        path: 'activity-reviews-and-approvals',
        href: '/admin',
      },
    ],
  },
  {
    title: 'Hostel Management',
    items: [
      {
        label: 'Room Inventory',
        icon: 'meeting_room',
        path: 'admin-hostel-rooms',
        href: '/admin/hostel/rooms',
      },
      {
        label: 'Block Designation',
        icon: 'rule',
        path: 'admin-hostel-block-eligibility',
        href: '/admin/hostel/block-eligibility',
      },
      {
        label: 'Activity History',
        icon: 'history',
        path: 'admin-hostel-activity-history',
        href: '/admin/hostel/activity-history',
      },
      {
        label: 'Hostel Simulation',
        icon: 'science',
        path: 'admin-hostel-simulation',
        href: '/admin/hostel/simulation/students',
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

function mergeNavigation(pageSections) {
  const merged = [];
  const existingItems = new Map();

  for (const section of [...sharedNavigation, ...pageSections]) {
    let group = merged.find(
      (item) => item.title === section.title
    );

    if (!group) {
      group = {
        title: section.title,
        items: [],
      };

      merged.push(group);
    }

    for (const item of section.items) {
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

export default function AppLayout({
  children,
  navigationSections = [],
  profile,
  sessionLabel,
}) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false);
  const { props } = usePage();
  const { url } = usePage();
  const currentPath = url.split(/[?#]/)[0];
  const currentQuery = url.split('?')[1]?.split('#')[0] ?? '';

  const navigation = mergeNavigation(navigationSections);
  const matchingItems = navigation.flatMap((section) =>
    section.items.filter((item) => {
      if (typeof item.href !== 'string' || !item.href.startsWith('/')) {
        return false;
      }

      const [path, query = ''] = item.href.split('?');

      if (item.path === 'admin-hostel-simulation') {
        return currentPath.startsWith('/admin/hostel/simulation/');
      }

      if ((path.startsWith('/admin/hostel/') || item.path === 'student-hostel-my-room') && query === '') {
        return path === currentPath;
      }

      return path === currentPath && query.split('#')[0] === currentQuery;
    })
  );
  const activeItem =
    matchingItems.find((item) => item.active) ?? matchingItems[0];

  const sections = navigation.map(
    (section) => ({
      ...section,
      items: section.items.map((item) => ({
        ...item,
        active: item === activeItem,
      })),
    })
  );

  return (
    <div className="app-layout bg-background font-body-md text-on-surface antialiased">
      <AppSidebar
        mobileOpen={mobileNavOpen}
        onClose={() => setMobileNavOpen(false)}
        pageSections={navigationSections}
      />
      <FlashMessage message={props.authStatus} />

      <ToastNotification />

      <div className="flex min-h-screen flex-col pl-0 lg:pl-72">
        <AppTopbar
          mobileNavOpen={mobileNavOpen}
          onMenuClick={() => setMobileNavOpen((open) => !open)}
          sessionLabel={sessionLabel}
          profile={profile}
        />

        <main className="relative w-full flex-1 bg-background px-gutter pt-16">
          {children}
        </main>

        <footer className="border-t border-surface-container bg-surface-container-lowest px-gutter py-space-md">
          <div className="flex flex-col items-center justify-between gap-space-xs font-body-sm text-body-sm text-secondary sm:flex-row">
            <p>
              © {new Date().getFullYear()} Kolej Tun Razak,
              Universiti Teknologi Malaysia.
            </p>
            <p>UTM Skudai Campus</p>
          </div>
        </footer>
      </div>
    </div>
  );
}
