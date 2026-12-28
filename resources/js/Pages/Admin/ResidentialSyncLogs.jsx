import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';

function formatDateTime(value) {
  if (!value) return 'Date unavailable';

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return 'Date unavailable';

  return new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
  }).format(date);
}

export default function ResidentialSyncLogs({ logs }) {
  return (
    <AppLayout sessionLabel="Residential record sync history">
      <div className="mx-auto w-full max-w-7xl space-y-space-lg pb-space-xl pt-space-lg">
        <header className="flex flex-col justify-between gap-space-md rounded-2xl bg-primary p-space-xl text-on-primary shadow-sm sm:flex-row sm:items-center">
          <div>
            <p className="font-label-sm text-label-sm uppercase tracking-wider text-on-primary/75">Account management</p>
            <h1 className="mt-2 font-display-lg text-display-lg">Residential record sync history</h1>
            <p className="mt-2 font-body-md text-body-md text-on-primary/80">
              All recorded admin residential imports, newest first.
            </p>
          </div>
          <Link
            href="/admin/dashboard"
            className="inline-flex min-h-11 items-center gap-2 self-start rounded-xl bg-surface-container-lowest px-space-lg font-label-md text-label-md text-primary hover:bg-primary-container"
          >
            <span className="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
            Admin dashboard
          </Link>
        </header>

        <section className="overflow-hidden rounded-2xl border border-surface-container bg-surface-container-lowest shadow-sm">
          {logs.data.length ? (
            <div className="divide-y divide-surface-container">
              {logs.data.map((log) => (
                <article className="space-y-2 p-space-lg" key={log.id}>
                  <div className="flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                    <p className="font-label-lg text-label-lg text-on-surface">
                      {log.status === 'completed' ? 'Completed' : log.status}
                      {' · '}{Number(log.result_counts.received || 0).toLocaleString()} received
                    </p>
                    <p className="font-body-sm text-body-sm text-secondary">
                      Created {formatDateTime(log.created_at)}
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-x-space-lg gap-y-1 font-body-sm text-body-sm text-secondary">
                    <span>Started: {formatDateTime(log.started_at)}</span>
                    <span>Completed: {formatDateTime(log.completed_at)}</span>
                    <span>Created: {Number(log.result_counts.created || 0).toLocaleString()}</span>
                    <span>Updated: {Number(log.result_counts.updated || 0).toLocaleString()}</span>
                  </div>
                </article>
              ))}
            </div>
          ) : (
            <p className="px-space-lg py-space-xl text-center font-body-sm text-body-sm text-secondary">
              No residential record imports have been logged yet.
            </p>
          )}

          {logs.links.length > 3 && (
            <nav aria-label="Residential sync log pages" className="flex flex-wrap justify-center gap-2 border-t border-surface-container p-space-md">
              {logs.links.map((link, index) => {
                const label = link.label.replace(/<[^>]*>/g, '').replace(/&laquo;/g, '«').replace(/&raquo;/g, '»');
                const className = `rounded-lg border px-3 py-2 text-sm ${link.active ? 'border-primary bg-primary text-on-primary' : 'border-surface-container text-primary'} ${!link.url ? 'pointer-events-none opacity-40' : ''}`;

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
