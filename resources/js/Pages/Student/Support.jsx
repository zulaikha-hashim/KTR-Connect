import { useState } from 'react';
import { router } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

function Icon({ children }) {
  return (
    <span className="material-symbols-outlined">
      {children}
    </span>
  );
}

export default function StudentSupport({
  personnel = [],
  sessions = [],
  selectedSession = 'all',
  studentName = null,
}) {
  const [search, setSearch] = useState('');

  const currentSession = sessions.find(
    (session) => session.is_current
  );

  const selectedSessionInfo = sessions.find(
    (session) => String(session.id) === String(selectedSession)
  );

  // Search personnel by name, role, email or phone number
  const filteredPersonnel = personnel.filter((person) =>
    `${person.name} ${person.role} ${person.email} ${person.contact_number}`
      .toLowerCase()
      .includes(search.trim().toLowerCase())
  );

  // Filter personnel by academic session
  const changeSession = (event) => {
    setSearch('');

    router.get(
      '/student/support',
      { session: event.target.value },
      {
        preserveScroll: true,
        preserveState: true,
        replace: true,
      }
    );
  };

  return (
    <AppLayout
      profile={{
        name: studentName || 'Student',
        description: 'Student',
      }}
      sessionLabel={`Academic Session: ${
        currentSession?.name ?? 'Not configured'
      }`}
    >
      <div className="mx-auto max-w-7xl space-y-6 py-8">

        {/* Page Header */}
        <header className="rounded-2xl bg-primary p-6 text-on-primary shadow-sm sm:p-8">
          <p className="text-sm text-on-primary/80">
            Kolej Tun Razak · UTM
          </p>

          <h1 className="mt-2 text-3xl font-bold tracking-tight">
            Support
          </h1>

          <p className="mt-2 max-w-2xl text-sm text-on-primary/80">
            Find and contact the appropriate college personnel
            for guidance, inquiries or emergencies.
          </p>
        </header>

        {/* PIC Directory */}
        <section className="rounded-2xl bg-surface-container-lowest p-6 shadow-sm">

          <h2 className="text-xl font-bold text-on-surface">
            PIC Directory
          </h2>

          <p className="mt-1 text-sm text-secondary">
            Contact information for college administration
            staff, fellows and personnel.
          </p>

          {/* Filters */}
          <div className="mt-6 grid gap-4 sm:grid-cols-2">

            {/* Academic Session */}
            <div>
              <label
                htmlFor="support-session"
                className="mb-2 block text-sm font-semibold text-on-surface"
              >
                Academic Session
              </label>

              <select
                id="support-session"
                value={String(selectedSession)}
                onChange={changeSession}
                className="w-full rounded-lg border border-surface-container bg-surface-container-low p-3 text-on-surface"
              >
                <option value="all">All Sessions</option>

                {sessions.map((session) => (
                  <option
                    key={session.id}
                    value={String(session.id)}
                  >
                    {session.name}
                    {session.is_current ? ' (Current)' : ''}
                  </option>
                ))}
              </select>
            </div>

            {/* Search Bar */}
            <div>
              <label
                htmlFor="support-search"
                className="mb-2 block text-sm font-semibold text-on-surface"
              >
                Search Personnel
              </label>

              <input
                id="support-search"
                type="search"
                placeholder="Search by name, role or contact..."
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                className="w-full rounded-lg border border-surface-container bg-surface-container-low p-3 text-on-surface"
              />
            </div>

          </div>

          {/* Personnel Count */}
          <div className="mt-5 border-b border-surface-container pb-4">
            <p className="text-sm text-secondary">
              Showing {filteredPersonnel.length} of {personnel.length}
              {' '}personnel
              {selectedSession === 'all'
                ? ' across all academic sessions'
                : ` for ${selectedSessionInfo?.name ?? 'selected session'}`}
            </p>
          </div>

          {/* Personnel Cards */}
          {filteredPersonnel.length > 0 ? (
            <div className="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-3">

              {filteredPersonnel.map((person) => (
                <article
                  key={person.id}
                  className="flex min-w-0 flex-col rounded-xl border border-surface-container bg-surface-container-lowest p-6 shadow-sm transition-shadow hover:shadow-md"
                >

                  {/* Photograph, Name and Role */}
                  <div className="flex flex-col items-center text-center">

                    {person.photo_url ? (
                      <img
                        src={person.photo_url}
                        alt={person.name}
                        loading="lazy"
                        className="h-28 w-28 rounded-full border-4 border-surface-container object-cover"
                      />
                    ) : (
                      <div className="flex h-28 w-28 items-center justify-center rounded-full bg-surface-container text-secondary">
                        <span className="material-symbols-outlined text-5xl">
                          person
                        </span>
                      </div>
                    )}

                    <h3 className="mt-4 break-words text-lg font-bold text-on-surface">
                      {person.name}
                    </h3>

                    <span className="mt-2 rounded-full bg-surface-container-low px-4 py-1 text-sm font-semibold text-primary">
                      {person.role}
                    </span>

                  </div>

                  {/* Contact Details */}
                  <div className="mt-6 flex-1 space-y-4 border-t border-surface-container pt-5">

                    {/* Phone Number */}
                    <div className="flex items-center gap-3">

                      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                        <Icon>call</Icon>
                      </div>

                      <div className="min-w-0">
                        <p className="text-xs text-secondary">
                          Contact Number
                        </p>

                        <a
                          href={`tel:${(person.contact_number ?? '').replace(/[^\d+]/g, '')}`}
                          className="break-all text-sm font-semibold text-primary hover:underline"
                        >
                          {person.contact_number}
                        </a>
                      </div>

                    </div>

                    {/* Institutional Email */}
                    <div className="flex items-center gap-3">

                      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                        <Icon>mail</Icon>
                      </div>

                      <div className="min-w-0">
                        <p className="text-xs text-secondary">
                          Institutional Email
                        </p>

                        <a
                          href={`mailto:${person.email}`}
                          className="break-all text-sm font-semibold text-primary hover:underline"
                        >
                          {person.email}
                        </a>
                      </div>

                    </div>

                    {/* Academic Sessions */}
                    <div className="flex items-center gap-3">

                      <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-low text-primary">
                        <Icon>calendar_month</Icon>
                      </div>

                      <div className="min-w-0">
                        <p className="text-xs text-secondary">
                          Academic Sessions
                        </p>

                        <p className="text-sm text-on-surface-variant">
                          {(person.academic_sessions ?? []).length
                            ? person.academic_sessions
                                .map((session) => session.name)
                                .join(', ')
                            : 'Not assigned'}
                        </p>
                      </div>

                    </div>

                  </div>
                </article>
              ))}

            </div>
          ) : (

            /* Empty State */
            <div className="mt-6 rounded-xl bg-surface-container-low px-4 py-10 text-center">

              <span className="material-symbols-outlined text-5xl text-secondary">
                person_search
              </span>

              <h3 className="mt-3 font-bold text-on-surface">
                No personnel found
              </h3>

              <p className="mt-2 text-sm text-secondary">
                {search.trim()
                  ? 'Try searching using a different name, role or contact information.'
                  : 'No personnel records are available for the selected academic session.'}
              </p>

            </div>
          )}

        </section>
      </div>
    </AppLayout>
  );
}