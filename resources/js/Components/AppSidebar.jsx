import { useState } from 'react';
import { usePage } from '@inertiajs/react';

const navigationByRole = {
  staff: [
    {
      title: 'Staff / Felo features',
      items: [
        { label: 'Staff dashboard', icon: 'dashboard', href: '/staff/dashboard' },
        { label: 'Manage activities', icon: 'post_add', href: '/' },
        { label: 'Upload student data (CSV)', icon: 'upload_file', href: '/admin/students/upload', status: 'archived' },
        { label: 'Record participation', icon: 'table_view', href: '/staff/participation-records' },
        { label: 'Merit status & reports', icon: 'summarize', href: '/staff/dashboard#student-reach-merit' },
      ],
    },
  ],
  admin: [
    {
      title: 'Overview',
      items: [
        { label: 'Admin dashboard', icon: 'dashboard', href: '/admin/dashboard' },
      ],
    },
    {
      title: 'Applications',
      items: [
        { label: 'Approve applications', icon: 'fact_check', href: '/admin' },
      ],
    },
    {
      title: 'Merit management',
      items: [
        { label: 'Merit management', icon: 'military_tech', href: '/admin/master-data/merit' },
      ],
    },
    {
      title: 'College services',
      items: [
        { label: 'Bus schedule', icon: 'directions_bus', href: '/admin/bus-schedule' },
        { label: 'PIC directory management', icon: 'contacts', href: '/admin/pic-directory' },
        { label: 'Update chatbot information', icon: 'smart_toy', href: '/admin?modal=chatbot' },
        { label: 'Support & external links', icon: 'link', href: '/admin/support' },
      ],
    },
    {
      title: 'Hostel management',
      items: [
        { label: 'Room inventory', icon: 'meeting_room', href: '/admin/hostel/rooms' },
        { label: 'Activity history', icon: 'history', href: '/admin/hostel/activity-history' },
      ],
    },
  ],
  student: [
    {
      title: 'Student',
      items: [
        { label: 'Upcoming activities', icon: 'event_available', href: '/student/dashboard' },
        { label: 'View my merit', icon: 'workspace_premium', href: '/student/merit' },
        { label: 'PIC directory', icon: 'contacts', href: '/pic-directory' },
      ],
    },
  ],
};

function isActiveLink(href, url) {
  const [hrefPathAndQuery, hrefHash] = href.split('#');
  const [hrefPath, hrefQuery = ''] = hrefPathAndQuery.split('?');
  const currentPath = url.split(/[?#]/)[0];
  const currentQuery = url.split('?')[1]?.split('#')[0] ?? '';
  const currentHash = url.split('#')[1] ?? '';

  return hrefPath === currentPath
    && hrefQuery === currentQuery
    && (!hrefHash || hrefHash === currentHash);
}

export default function AppSidebar() {
  const { url, props } = usePage();
  const [collapsedSections, setCollapsedSections] = useState({});
  const sections = (navigationByRole[props.auth?.user?.role] ?? [])
    .map((section) => ({
      ...section,
      items: section.items.filter((item) => item.status !== 'archived'),
    }))
    .filter((section) => section.items.length > 0);
  const activeHref = sections
    .flatMap((section) => section.items)
    .find((item) => isActiveLink(item.href, url))?.href;

  const toggleSection = (title) => {
    setCollapsedSections((collapsed) => ({
      ...collapsed,
      [title]: !collapsed[title],
    }));
  };

  return (
    <aside className="fixed left-0 top-0 z-50 flex h-full w-72 flex-col bg-surface-container-lowest shadow-[0_1px_8px_rgba(0,0,0,0.04)]">
      <div className="flex h-16 items-center gap-3 bg-surface-container-lowest px-space-lg">
        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-container text-on-primary shadow-sm">
          <span className="material-symbols-outlined text-[24px]" aria-hidden="true">school</span>
        </div>
        <div className="flex flex-col">
          <span className="font-headline-sm text-headline-sm leading-tight text-primary">
            Kolej Tun Razak
          </span>
          <span className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">
            UTM Residensi &amp; Merit
          </span>
        </div>
      </div>

      <div className="flex-1 space-y-space-md overflow-y-auto px-space-md py-space-md">
        {sections.map((section) => (
          <div className="space-y-space-xs pt-space-xs" key={section.title}>
            {section.collapsible ? (
              <button
                aria-expanded={!collapsedSections[section.title]}
                className="flex w-full items-center justify-between px-space-sm font-label-sm text-label-sm uppercase tracking-wider text-secondary"
                onClick={() => toggleSection(section.title)}
                type="button"
              >
                <span>{section.title}</span>
                <span className="material-symbols-outlined text-[18px]" aria-hidden="true">
                  {collapsedSections[section.title] ? 'expand_more' : 'expand_less'}
                </span>
              </button>
            ) : (
              <p className="px-space-sm font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                {section.title}
              </p>
            )}
            {(!section.collapsible || !collapsedSections[section.title]) && (
              <nav aria-label={section.title} className="space-y-1">
                {section.items.map((item) => {
                  const active = item.href === activeHref;

                  return (
                    <a
                      aria-current={active ? 'page' : undefined}
                      className={`flex items-center gap-3 rounded-lg px-space-sm py-2.5 transition-all ${
                        active
                          ? 'bg-primary-container font-label-lg text-on-primary shadow-sm'
                          : 'font-body-md text-body-md text-on-surface-variant hover:bg-surface-container-high hover:text-on-surface'
                      }`}
                      href={item.href}
                      key={item.href}
                    >
                      <span className="material-symbols-outlined text-[20px]" aria-hidden="true">{item.icon}</span>
                      <span>{item.label}</span>
                    </a>
                  );
                })}
              </nav>
            )}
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
  );
}
