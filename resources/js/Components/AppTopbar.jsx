import { router, usePage } from '@inertiajs/react';

const profiles = {
  'Admin/ActivityReview': {
    name: 'Admin Name',
    description: 'Administrator',
  },
  'Admin/Support': {
    name: 'En. Razak',
    description: 'Collegiate Administrator',
  },
  'Admin/MeritManagement': {
    name: 'En. Razak',
    description: 'Collegiate Administrator / Staff',
  },
  'Admin/BusSchedule': {
    name: 'En. Razak',
    description: 'Collegiate Administrator',
  },
  'Admin/PicDirectoryManagement': {
    name: 'En. Razak',
    description: 'Collegiate Administrator',
  },
  'Admin/UploadStudentName': {
    name: 'En. Razak',
    description: 'Collegiate Administrator',
  },
  'Hostel/AdminActivityHistory': {
    name: 'Admin Interface Preview',
    description: 'Local development',
  },
  'Hostel/AdminInventory': {
    name: 'Admin Interface Preview',
    description: 'Local development',
  },
  'Staff/ActivityApplication': {
    name: 'Staff Name',
    description: 'S250002',
  },
  'Staff/ActivityApplicationStudents': {
    name: 'Muhammad Afiq',
    description: 'A23CS0120 • Block TR-B04',
  },
  'Staff/Staff': {
    name: 'Muhammad Afiq',
    description: 'A23CS0120 • Block TR-B04',
  },
  'Staff/StudentParticipation': {
    name: 'KTR Staff',
    description: 'Participation Records',
  },
  'Student/Dashboard': {
    name: 'Student',
    description: 'Kolej Tun Razak',
  },
};

const roleLabels = {
  student: 'Student',
  staff: 'Staff / Felo',
  admin: 'Administrator',
};

function getSessionLabel(component, props) {
  if (component === 'Admin/BusSchedule') {
    const selectedSession = props.sessions?.find(
      (session) => String(session.id) === String(props.selectedSession),
    );

    return `Academic Session: ${selectedSession?.name ?? 'Not selected'}`;
  }

  if (component === 'Admin/PicDirectoryManagement') {
    const currentSession = props.sessions?.find((session) => session.is_current);
    return `Academic Session: ${currentSession?.name ?? 'Not configured'}`;
  }

  if (component === 'Staff/StudentParticipation') {
    const selectedSession = props.sessions?.find(
      (session) => Number(session.id) === Number(props.selectedSession),
    );

    return `Academic Session: ${selectedSession?.name || 'Select session'}`;
  }

  if (component === 'Hostel/AdminActivityHistory') {
    const selectedSession = props.academicSessions?.find(
      (session) => String(session.id) === props.filters?.session,
    );

    return selectedSession
      ? `History scope: ${selectedSession.name}`
      : 'History scope: All academic sessions';
  }

  if (component === 'Hostel/AdminInventory') {
    const selectedSession = props.academicSessions?.find(
      (session) => String(session.id) === String(props.selectedSessionId),
    );

    return selectedSession
      ? `Academic Session: ${selectedSession.name}`
      : 'No academic session configured';
  }

  return 'Academic Session: Sem 1, 2026/2027';
}

export default function AppTopbar() {
  const { component, props } = usePage();
  const profile = props.auth?.user
    ? {
      name: props.auth.user.name,
      description: roleLabels[props.auth.user.role] || props.auth.user.email,
    }
    : profiles[component] || {
    name: 'KTR User',
    description: 'Kolej Tun Razak',
  };
  const sessionLabel = getSessionLabel(component, props);

  return (
    <header className="fixed top-0 left-72 right-0 h-16 bg-surface-container-lowest/90 backdrop-blur-xl shadow-[0_1px_8px_rgba(0,0,0,0.04)] z-40 px-space-lg flex items-center justify-between">
      <div className="flex items-center gap-space-md">
        <div className="inline-flex items-center gap-2 px-space-sm py-1 rounded-full bg-surface-container font-label-sm text-label-sm text-on-surface-variant">
          <span className="w-2 h-2 rounded-full bg-tertiary-container"></span>
          <span>{sessionLabel}</span>
        </div>
      </div>

      <div className="flex items-center gap-space-md">
        <button
          aria-label="Notifications"
          className="relative w-9 h-9 rounded-lg flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors"
          type="button"
        >
          <span className="material-symbols-outlined text-[20px]">notifications</span>
          <span className="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-error"></span>
        </button>
        <div className="flex items-center gap-space-sm pl-space-xs">
          <div className="text-right hidden sm:block">
            <div className="font-label-lg text-label-lg text-on-surface leading-none">
              {profile.name}
            </div>
            <div className="font-body-sm text-body-sm text-secondary">{profile.description}</div>
          </div>
          <div className="w-8 h-8 rounded-full bg-primary flex items-center justify-center">
            <span className="material-symbols-outlined text-on-primary text-[18px]">person</span>
          </div>
          <button
            aria-label="Sign out"
            className="ml-1 inline-flex items-center gap-1 rounded-lg px-2 py-2 text-sm font-semibold text-on-surface-variant transition hover:bg-surface-container hover:text-on-surface"
            onClick={() => router.post('/logout')}
            type="button"
          >
            <span className="material-symbols-outlined text-[20px]" aria-hidden="true">logout</span>
            <span className="hidden md:inline">Sign out</span>
          </button>
        </div>
      </div>
    </header>
  );
}
