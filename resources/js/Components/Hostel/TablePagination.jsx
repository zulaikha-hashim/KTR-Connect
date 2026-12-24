import { Link } from '@inertiajs/react';

const controlClass =
  'rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium ' +
  'text-[#7A1C2D] hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40';

function PageControl({ href, onClick, children }) {
  if (href) {
    return (
      <Link href={href} preserveScroll className={controlClass}>
        {children}
      </Link>
    );
  }

  return (
    <button type="button" onClick={onClick} disabled={!onClick} className={controlClass}>
      {children}
    </button>
  );
}

export default function TablePagination({
  label,
  itemName,
  from,
  to,
  total,
  currentPage,
  lastPage,
  previousHref,
  nextHref,
  onPrevious,
  onNext,
}) {
  return (
    <footer className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-4 py-3">
      <p aria-live="polite" className="text-sm text-slate-600">
        {total === 0
          ? `No ${itemName} to show`
          : `Showing ${from}–${to} of ${total} ${itemName} · Page ${currentPage} of ${lastPage}`}
      </p>

      <nav aria-label={label} className="flex gap-2">
        <PageControl href={previousHref} onClick={onPrevious}>
          Previous
        </PageControl>
        <PageControl href={nextHref} onClick={onNext}>
          Next
        </PageControl>
      </nav>
    </footer>
  );
}
