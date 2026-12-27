import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

export default function MeritLeaderboard({ students = { data: [], links: [] } }) {
  const firstRank = ((students.current_page || 1) - 1) * (students.per_page || 30);

  return (
    <AppLayout sessionLabel="Resident student merit">
      <div className="mx-auto w-full max-w-7xl space-y-space-lg pb-space-xl">
        <header className="flex flex-col justify-between gap-space-md rounded-2xl bg-primary p-space-xl text-on-primary shadow-sm sm:flex-row sm:items-center">
          <div>
            <p className="font-label-sm text-label-sm uppercase tracking-wider text-on-primary/75">
              Kolej Tun Razak · Felo operations
            </p>
            <h1 className="mt-2 font-display-lg text-display-lg">Resident student merit</h1>
            <p className="mt-2 font-body-md text-body-md text-on-primary/80">
              All current resident students ranked by total assigned and awarded merit points.
            </p>
          </div>
          <Link
            href="/staff/dashboard"
            className="inline-flex min-h-11 items-center justify-center gap-2 self-start rounded-xl bg-surface-container-lowest px-space-lg font-label-lg text-label-lg text-primary transition hover:bg-primary-container sm:self-center"
          >
            <span className="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
            Staff dashboard
          </Link>
        </header>

        <section className="overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest shadow-sm">
          <div className="border-b border-surface-container p-space-lg">
            <h2 className="font-headline-md text-headline-md text-on-surface">All resident students</h2>
            <p className="mt-1 font-body-sm text-body-sm text-secondary">
              {Number(students.total || 0).toLocaleString()} students
            </p>
          </div>

          {students.data.length ? (
            <div className="overflow-x-auto">
              <table className="w-full text-left">
                <thead className="bg-surface-container-low">
                  <tr>
                    <th className="px-space-lg py-space-md font-label-md text-label-md text-on-surface">Rank</th>
                    <th className="px-space-lg py-space-md font-label-md text-label-md text-on-surface">Student</th>
                    <th className="px-space-lg py-space-md font-label-md text-label-md text-on-surface">Student ID</th>
                    <th className="px-space-lg py-space-md text-right font-label-md text-label-md text-on-surface">Total merit</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-surface-container">
                  {students.data.map((student, index) => (
                    <tr key={student.student_id}>
                      <td className="px-space-lg py-space-md font-body-md text-secondary">
                        {firstRank + index + 1}
                      </td>
                      <td className="px-space-lg py-space-md font-label-md text-label-md text-on-surface">
                        {student.student_name}
                      </td>
                      <td className="px-space-lg py-space-md font-body-md text-secondary">
                        {student.student_id}
                      </td>
                      <td className="px-space-lg py-space-md text-right font-label-md text-label-md text-primary">
                        {Number(student.total_merit || 0).toLocaleString()} pts
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          ) : (
            <p className="px-space-lg py-space-xl text-center font-body-sm text-body-sm text-secondary">
              No current resident students are available.
            </p>
          )}

          {students.links?.length > 3 && (
            <nav aria-label="Resident student merit pages" className="flex flex-wrap justify-center gap-2 border-t border-surface-container p-space-md">
              {students.links.map((link, index) => {
                const label = link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»');
                const className = `rounded-lg border px-3 py-2 text-sm ${
                  link.active
                    ? 'border-primary bg-primary text-on-primary'
                    : 'border-surface-container text-primary'
                } ${!link.url ? 'pointer-events-none opacity-40' : ''}`;

                return link.url ? (
                  <Link
                    aria-current={link.active ? 'page' : undefined}
                    className={className}
                    href={link.url}
                    key={`${label}-${index}`}
                    preserveScroll
                  >
                    {label}
                  </Link>
                ) : (
                  <span className={className} key={`${label}-${index}`}>
                    {label}
                  </span>
                );
              })}
            </nav>
          )}
        </section>
      </div>
    </AppLayout>
  );
}
