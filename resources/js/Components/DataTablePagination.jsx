import { useEffect, useState } from 'react';

export const DATA_TABLE_PAGE_SIZE = 10;

export function useDataTablePagination(rows, resetKey = '') {
  const [currentPage, setCurrentPage] = useState(1);
  const pageCount = Math.max(1, Math.ceil(rows.length / DATA_TABLE_PAGE_SIZE));
  const safePage = Math.min(currentPage, pageCount);
  const startIndex = (safePage - 1) * DATA_TABLE_PAGE_SIZE;

  useEffect(() => {
    setCurrentPage(1);
  }, [resetKey]);

  useEffect(() => {
    setCurrentPage((page) => Math.min(page, pageCount));
  }, [pageCount]);

  return {
    pageItems: rows.slice(startIndex, startIndex + DATA_TABLE_PAGE_SIZE),
    currentPage: safePage,
    pageCount,
    totalItems: rows.length,
    startItem: rows.length ? startIndex + 1 : 0,
    endItem: Math.min(startIndex + DATA_TABLE_PAGE_SIZE, rows.length),
    onPageChange: setCurrentPage,
  };
}

export default function DataTablePagination({
  currentPage,
  pageCount,
  totalItems,
  startItem,
  endItem,
  onPageChange,
}) {
  const visiblePageStart = Math.max(1, Math.min(currentPage - 2, pageCount - 4));
  const visiblePages = Array.from(
    { length: Math.min(5, pageCount) },
    (_, index) => visiblePageStart + index,
  );

  return (
    <div className="flex flex-col gap-space-sm border-t border-surface-container p-space-md sm:flex-row sm:items-center sm:justify-between">
      <p className="font-body-sm text-body-sm text-secondary" aria-live="polite">
        Showing {startItem}-{endItem} of {totalItems} records
      </p>
      <nav className="flex items-center justify-end gap-1" aria-label="Table pages">
        <button
          className="rounded-lg px-3 py-1.5 font-label-sm text-label-sm text-secondary hover:bg-surface-container disabled:cursor-not-allowed disabled:opacity-50"
          disabled={currentPage === 1}
          onClick={() => onPageChange(Math.max(1, currentPage - 1))}
          type="button"
        >
          Previous
        </button>
        {visiblePages.map((page) => (
          <button
            aria-current={page === currentPage ? 'page' : undefined}
            className={`min-w-9 rounded-lg px-3 py-1.5 font-label-sm text-label-sm ${
              page === currentPage
                ? 'bg-primary text-on-primary'
                : 'text-secondary hover:bg-surface-container'
            }`}
            key={page}
            onClick={() => onPageChange(page)}
            type="button"
          >
            {page}
          </button>
        ))}
        <button
          className="rounded-lg px-3 py-1.5 font-label-sm text-label-sm text-secondary hover:bg-surface-container disabled:cursor-not-allowed disabled:opacity-50"
          disabled={currentPage === pageCount}
          onClick={() => onPageChange(Math.min(pageCount, currentPage + 1))}
          type="button"
        >
          Next
        </button>
      </nav>
    </div>
  );
}
