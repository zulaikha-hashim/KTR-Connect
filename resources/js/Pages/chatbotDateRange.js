export function toLocalDateKey(value) {
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) {
    return '';
  }

  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${date.getFullYear()}-${month}-${day}`;
}

export function formatDateKey(dateKey) {
  const [year, month, day] = dateKey.split('-').map(Number);
  return new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(year, month - 1, day));
}

export function formatDateRangeLabel(range) {
  if (!range?.start || !range?.end) {
    return 'Filter by date';
  }

  if (range.start === range.end) {
    return `On ${formatDateKey(range.start)}`;
  }

  return `From ${formatDateKey(range.start)} to ${formatDateKey(range.end)}`;
}

export function isDateWithinRange(value, range) {
  if (!range?.start || !range?.end) {
    return true;
  }

  const dateKey = toLocalDateKey(value);
  return dateKey !== '' && dateKey >= range.start && dateKey <= range.end;
}

export function filterChatbotVersions(versions, search, dateRange) {
  const query = search.trim().toLowerCase();

  return versions.filter((version) => {
    const searchText = `${version.title ?? ''} ${version.category ?? ''} ${version.admin_id ?? ''}`.toLowerCase();
    return searchText.includes(query)
      && isDateWithinRange(version.updated_at || version.created_at, dateRange);
  });
}

export function countChatbotVersions(versions) {
  return {
    all: versions.length,
    draft: versions.filter((version) => version.status === 'draft').length,
    deployed: versions.filter((version) => version.status === 'deployed').length,
    archived: versions.filter((version) => version.status === 'archived').length,
  };
}

export function isFutureDate(dateKey, todayKey) {
  return dateKey > todayKey;
}

export function selectRangeDate(pendingStart, selectedDate) {
  if (!pendingStart) {
    return {
      pendingStart: selectedDate,
      completedRange: null,
    };
  }

  return {
    pendingStart: null,
    completedRange: pendingStart <= selectedDate
      ? { start: pendingStart, end: selectedDate }
      : { start: selectedDate, end: pendingStart },
  };
}

export function buildCalendarDays(year, month) {
  const dayCount = new Date(year, month + 1, 0).getDate();
  const firstDayOffset = (new Date(year, month, 1).getDay() + 6) % 7;
  const cellCount = Math.ceil((firstDayOffset + dayCount) / 7) * 7;

  return Array.from({ length: cellCount }, (_, index) => {
    const day = index - firstDayOffset + 1;
    if (day < 1 || day > dayCount) {
      return null;
    }

    return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
  });
}
