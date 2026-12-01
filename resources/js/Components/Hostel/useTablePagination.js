import { useEffect, useState } from 'react';

const PAGE_SIZE = 5;

export default function useTablePagination(items) {
  const [page, setPage] = useState(1);
  const total = items.length;
  const lastPage = Math.max(1, Math.ceil(total / PAGE_SIZE));
  const currentPage = Math.min(page, lastPage);
  const start = (currentPage - 1) * PAGE_SIZE;

  useEffect(() => {
    if (page > lastPage) setPage(lastPage);
  }, [page, lastPage]);

  return {
    pageItems: items.slice(start, start + PAGE_SIZE),
    resetPage: () => setPage(1),
    pagination: {
      total,
      currentPage,
      lastPage,
      from: total ? start + 1 : 0,
      to: Math.min(start + PAGE_SIZE, total),
      onPrevious: currentPage > 1 ? () => setPage(currentPage - 1) : undefined,
      onNext: currentPage < lastPage ? () => setPage(currentPage + 1) : undefined,
    },
  };
}
