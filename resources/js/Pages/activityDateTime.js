const activityDateTimePattern = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/;

export function parseActivityDateTime(value) {
  if (!value) return null;

  const match = String(value).match(activityDateTimePattern);
  if (!match) {
    const parsedDate = new Date(value);
    return Number.isNaN(parsedDate.getTime()) ? null : parsedDate;
  }

  const [, year, month, day, hour, minute] = match;
  return new Date(Date.UTC(
    Number(year),
    Number(month) - 1,
    Number(day),
    Number(hour),
    Number(minute),
  ));
}

export function formatActivityDateTime(
  value,
  fallback = 'Not scheduled',
  options = { dateStyle: 'medium', timeStyle: 'short' },
) {
  const date = parseActivityDateTime(value);
  if (!date) return fallback;

  return new Intl.DateTimeFormat(undefined, {
    ...options,
    timeZone: 'UTC',
  }).format(date);
}

export function formatActivityDateRange(
  start,
  end,
  fallback = 'Not scheduled',
) {
  const formattedStart = start ? formatActivityDateTime(start, '') : '';
  const formattedEnd = end ? formatActivityDateTime(end, '') : '';

  if (formattedStart && formattedEnd) return `${formattedStart} – ${formattedEnd}`;
  return formattedStart || formattedEnd || fallback;
}
