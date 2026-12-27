import assert from 'node:assert/strict';
import test from 'node:test';
import {
  formatActivityDateRange,
  formatActivityDateTime,
  parseActivityDateTime,
} from '../../resources/js/Pages/activityDateTime.js';

test('preserves application wall-clock time from Laravel UTC-serialized datetime values', () => {
  const parsed = parseActivityDateTime('2026-12-25T09:45:00.000000Z');

  assert.equal(parsed.toISOString(), '2026-12-25T09:45:00.000Z');
});

test('preserves application wall-clock time from database datetime strings', () => {
  const parsed = parseActivityDateTime('2026-12-25 09:45:00');

  assert.equal(parsed.toISOString(), '2026-12-25T09:45:00.000Z');
});

test('returns null for missing or invalid values', () => {
  assert.equal(parseActivityDateTime(null), null);
  assert.equal(parseActivityDateTime('not-a-date'), null);
});

test('formats activity wall-clock values without applying a local timezone shift', () => {
  const expected = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'UTC',
  }).format(new Date('2026-12-25T09:45:00.000Z'));

  assert.equal(formatActivityDateTime('2026-12-25T09:45:00.000000Z'), expected);
  assert.equal(formatActivityDateTime(null, 'Not provided'), 'Not provided');
});

test('formats an activity start and end as one date range', () => {
  const start = formatActivityDateTime('2026-12-25T09:45:00.000000Z');
  const end = formatActivityDateTime('2026-12-27T17:00:00.000000Z');

  assert.equal(
    formatActivityDateRange('2026-12-25T09:45:00.000000Z', '2026-12-27T17:00:00.000000Z'),
    `${start} – ${end}`,
  );
});

test('formats a single available activity date and falls back when both are missing', () => {
  const start = formatActivityDateTime('2026-12-25T09:45:00.000000Z');

  assert.equal(formatActivityDateRange('2026-12-25T09:45:00.000000Z', null), start);
  assert.equal(formatActivityDateRange(null, null, 'Not provided'), 'Not provided');
});
