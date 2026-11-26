import assert from 'node:assert/strict';
import test from 'node:test';
import {
  buildCalendarDays,
  countChatbotVersions,
  filterChatbotVersions,
  formatDateRangeLabel,
  isDateWithinRange,
  isFutureDate,
  selectRangeDate,
  toLocalDateKey,
} from '../../resources/js/Pages/chatbotDateRange.js';

test('date range selection takes a start first and completes on the second date', () => {
  const firstSelection = selectRangeDate(null, '2026-11-27');
  assert.deepEqual(firstSelection, {
    pendingStart: '2026-11-27',
    completedRange: null,
  });

  const completedSelection = selectRangeDate(firstSelection.pendingStart, '2026-11-29');
  assert.deepEqual(completedSelection, {
    pendingStart: null,
    completedRange: { start: '2026-11-27', end: '2026-11-29' },
  });
});

test('date range selection normalizes an end date selected before the start', () => {
  assert.deepEqual(selectRangeDate('2026-11-29', '2026-11-27').completedRange, {
    start: '2026-11-27',
    end: '2026-11-29',
  });
});

test('range labels use the requested day-month-year format', () => {
  assert.equal(formatDateRangeLabel({ start: '2026-11-27', end: '2026-11-29' }), 'From 27 Nov 2026 to 29 Nov 2026');
  assert.equal(formatDateRangeLabel({ start: '2026-11-27', end: '2026-11-27' }), 'On 27 Nov 2026');
});

test('date filtering includes both local calendar days in the selected range', () => {
  const range = { start: '2026-11-27', end: '2026-11-29' };
  assert.equal(isDateWithinRange(new Date(2026, 10, 27, 0, 0, 0), range), true);
  assert.equal(isDateWithinRange(new Date(2026, 10, 29, 23, 59, 59), range), true);
  assert.equal(isDateWithinRange(new Date(2026, 10, 30, 0, 0, 0), range), false);
});

test('search and date filters update the visible list and status counts together', () => {
  const versions = [
    { title: 'Registration draft', status: 'draft', updated_at: new Date(2026, 10, 27, 12) },
    { title: 'Registration deployed', status: 'deployed', updated_at: new Date(2026, 10, 29, 12) },
    { title: 'Registration archive', status: 'archived', updated_at: new Date(2026, 10, 30, 12) },
  ];
  const filteredVersions = filterChatbotVersions(versions, ' registration ', {
    start: '2026-11-27',
    end: '2026-11-29',
  });

  assert.deepEqual(countChatbotVersions(filteredVersions), {
    all: 2,
    draft: 1,
    deployed: 1,
    archived: 0,
  });
});

test('date keys use local calendar dates and only future days are disabled', () => {
  assert.equal(toLocalDateKey(new Date(2026, 10, 27, 23, 59, 59)), '2026-11-27');
  assert.equal(isFutureDate('2026-11-26', '2026-11-26'), false);
  assert.equal(isFutureDate('2026-11-27', '2026-11-26'), true);
});

test('calendar grid starts on Monday and has complete weeks', () => {
  const days = buildCalendarDays(2026, 10);
  assert.equal(days.length % 7, 0);
  assert.equal(days[0], null);
  assert.equal(days[6], '2026-11-01');
});
