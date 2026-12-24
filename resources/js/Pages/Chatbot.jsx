import { router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { ChevronLeft, ChevronRight, Eye, Filter, Pencil, Rocket, Trash2 } from 'lucide-react';
import {
  buildCalendarDays,
  countChatbotVersions,
  filterChatbotVersions,
  formatDateKey,
  formatDateRangeLabel,
  isFutureDate,
  selectRangeDate,
  toLocalDateKey,
} from './chatbotDateRange';

const defaultContent = "1. Check Registration Period: Ensure your cohort's window is active in the KTR Portal.\n2. Browse Available Blocks: Review room configurations for Block TR01 - TR06.\n3. Review Eligibility & Merit Cutoff: Verify minimum collegiate merit requirement (≥ 65 merit points).\n4. Select Desired Room & Bed: Choose your vacant bed slot (Bed A or Bed B).\n5. Confirm & Submit Reservation: Finalize acknowledgment of UTM Residential Regulations.\n6. Need Assistance? Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.";

const defaultKeywords = 'registration, guidelines, room booking, step by step';
const defaultFaqs = [
  { question: 'When can I register for a room?', answer: 'Check the active registration period in the KTR Portal.' },
  { question: 'What is the minimum merit requirement?', answer: 'A minimum of 65 merit points is required.' },
  { question: 'Who can help me with registration?', answer: 'Contact your assigned Felo Penasihat Blok or visit the KTR Administration Office.' },
];

function FieldError({ message }) {
  return message ? <p className="mt-1 font-body-sm text-body-sm text-error" role="alert">{message}</p> : null;
}

function formatLogDate(value) {
  return value ? new Date(value).toLocaleString() : 'Date unavailable';
}

function daysUntilPurge(deletedAt) {
  const retentionEndsAt = new Date(deletedAt).getTime() + 30 * 24 * 60 * 60 * 1000;
  return Math.max(0, Math.ceil((retentionEndsAt - Date.now()) / (24 * 60 * 60 * 1000)));
}

export default function Chatbot({
  chatbot,
  chatbotLogs = [],
  chatbotVersions = [],
  chatbotEntries = [],
  recentlyDeletedVersions = [],
  recentlyDeletedCount = 0,
  successMessage = null,
}) {
  const [view, setView] = useState('list');
  const [activeFilter, setActiveFilter] = useState('all');
  const [activeEntryId, setActiveEntryId] = useState('all');
  const [search, setSearch] = useState('');
  const [dateRange, setDateRange] = useState(null);
  const [pendingRangeStart, setPendingRangeStart] = useState(null);
  const [isDatePopoverOpen, setIsDatePopoverOpen] = useState(false);
  const [visibleMonth, setVisibleMonth] = useState(() => {
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth(), 1);
  });
  const [viewingVersion, setViewingVersion] = useState(null);
  const [editorVersion, setEditorVersion] = useState(null);
  const [editorChatbotId, setEditorChatbotId] = useState(null);
  const [editorContentId, setEditorContentId] = useState(null);
  const [editorStatus, setEditorStatus] = useState('draft');
  const [isNewEntry, setIsNewEntry] = useState(false);
  const [isRestoringVersion, setIsRestoringVersion] = useState(false);
  const [deployingVersionId, setDeployingVersionId] = useState(null);
  const [isDeploying, setIsDeploying] = useState(false);
  const [lastSavedAt, setLastSavedAt] = useState(chatbot?.updated_at ?? null);
  const [toastMessage, setToastMessage] = useState(successMessage ?? '');
  const dateFilterButtonRef = useRef(null);
  const calendarPopoverRef = useRef(null);
  const form = useForm({
    category: chatbot?.category ?? 'Registration Guidelines',
    target_audience: chatbot?.target_audience ?? 'All Undergraduate Residents',
    title: chatbot?.title ?? 'Room Registration Procedures & Guidelines',
    keywords: chatbot?.keywords ?? defaultKeywords,
    content: chatbot?.content ?? defaultContent,
    faqs: chatbot?.faqs?.length ? chatbot.faqs : defaultFaqs,
  });

  useEffect(() => {
    if (successMessage) {
      setToastMessage(successMessage);
    }
  }, [successMessage]);

  useEffect(() => {
    if (!toastMessage) {
      return undefined;
    }

    const timeoutId = window.setTimeout(() => setToastMessage(''), 4000);
    return () => window.clearTimeout(timeoutId);
  }, [toastMessage]);

  const resetVersionFilters = () => {
    setActiveFilter('all');
    setActiveEntryId('all');
    setSearch('');
    setDateRange(null);
    setPendingRangeStart(null);
    setIsDatePopoverOpen(false);
  };

  useEffect(() => {
    if (!isDatePopoverOpen) {
      return undefined;
    }

    calendarPopoverRef.current?.focus();
    const handleKeyDown = (event) => {
      if (event.key === 'Escape') {
        setIsDatePopoverOpen(false);
        setPendingRangeStart(null);
        dateFilterButtonRef.current?.focus();
      }
    };

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [isDatePopoverOpen]);

  const saveChatbot = (event) => {
    event?.preventDefault();
    form.transform((data) => ({ ...data, status: 'draft' }));
    const saveOptions = {
      preserveScroll: true,
      onSuccess: (page) => {
        form.setDefaults();
        setEditorVersion(null);
        setEditorChatbotId(null);
        setIsNewEntry(false);
        setIsRestoringVersion(false);
        setLastSavedAt(page.props.chatbot?.updated_at ?? new Date().toISOString());
        resetVersionFilters();
        setView('list');
        setToastMessage(page.props.successMessage ?? 'Draft saved');
      },
    };

    if (isNewEntry) {
      form.post('/chatbot-info', saveOptions);
      return;
    }

    form.put(`/chatbot-info/${editorChatbotId}`, saveOptions);
  };

  const addChatbotInfo = () => {
    const blankEntry = {
      category: 'Registration Guidelines',
      target_audience: 'All Undergraduate Residents',
      title: '',
      keywords: '',
      content: '',
      faqs: [],
    };

    setIsNewEntry(true);
    setEditorVersion(null);
    setEditorChatbotId(null);
    setEditorContentId(null);
    setEditorStatus('draft');
    setIsRestoringVersion(false);
    setLastSavedAt(null);
    setActiveEntryId('all');
    form.setData(blankEntry);
    form.setDefaults(blankEntry);
    setView('editor');
    setToastMessage('');
  };

  const loadVersionIntoEditor = (version, restore = false) => {
    const versionData = {
      category: version.category,
      target_audience: version.target_audience,
      title: version.title,
      keywords: version.keywords ?? '',
      content: version.content,
      faqs: version.faqs?.length ? version.faqs : defaultFaqs,
    };

    setEditorVersion(version);
    setEditorChatbotId(version.chatbot_info_id);
    setEditorContentId(version.chatbot_info?.content_id ?? null);
    setEditorStatus(version.status);
    setIsNewEntry(false);
    setIsRestoringVersion(restore);
    setLastSavedAt(version.updated_at || version.created_at || null);
    form.setData(versionData);
    form.setDefaults(versionData);
    setView('editor');
  };

  const loadEntryIntoEditor = (entry) => {
    const entryVersions = chatbotVersions.filter((version) => String(version.chatbot_info_id) === String(entry.id));
    const versionToEdit = entry.status === 'deployed'
      ? entryVersions.find((version) => version.is_current) ?? entryVersions[0]
      : entryVersions[0];

    if (versionToEdit) {
      loadVersionIntoEditor(versionToEdit);
      return;
    }

    const entryData = {
      category: entry.category ?? 'Registration Guidelines',
      target_audience: entry.target_audience ?? 'All Undergraduate Residents',
      title: entry.title ?? '',
      keywords: entry.keywords ?? '',
      content: entry.content ?? '',
      faqs: entry.faqs ?? [],
    };

    setEditorVersion(null);
    setEditorChatbotId(entry.id);
    setEditorContentId(entry.content_id);
    setEditorStatus(entry.status === 'deployed' || entry.status === 'archived' ? entry.status : 'draft');
    setIsNewEntry(false);
    setIsRestoringVersion(false);
    setLastSavedAt(entry.updated_at ?? null);
    form.setData(entryData);
    form.setDefaults(entryData);
    setView('editor');
  };

  const leaveEditor = () => {
    setView('list');
    setActiveEntryId('all');
    setEditorVersion(null);
    setEditorChatbotId(null);
    setEditorContentId(null);
    setEditorStatus('draft');
    setIsNewEntry(false);
    setIsRestoringVersion(false);
    form.clearErrors();
  };

  const discardChanges = () => {
    form.reset();
    form.clearErrors();
    leaveEditor();
  };

  const deployBot = () => {
    if (isNewEntry) {
      if (!window.confirm('Deploy this chatbot information? This will publish it immediately.')) {
        return;
      }

      setIsDeploying(true);
      form.transform((data) => ({ ...data, status: 'deployed' }));
      form.post('/chatbot-info', {
        preserveScroll: true,
        onSuccess: (page) => {
          form.setDefaults();
          setEditorVersion(null);
          setEditorChatbotId(null);
          setIsNewEntry(false);
          setIsRestoringVersion(false);
          resetVersionFilters();
          setView('list');
          setLastSavedAt(page.props.chatbot?.updated_at ?? new Date().toISOString());
          setToastMessage(page.props.successMessage ?? 'Chatbot deployed successfully.');
        },
        onFinish: () => setIsDeploying(false),
      });
      return;
    }

    if (form.isDirty || isRestoringVersion) {
      setToastMessage('Save this version as a draft before deploying it.');
      return;
    }

    if (!editorVersion || editorVersion.status !== 'draft' || !editorChatbotId) {
      setToastMessage('Only saved drafts can be deployed.');
      return;
    }

    if (!window.confirm('Deploy the saved draft? This will publish it and archive the previous deployed version.')) {
      return;
    }

    setIsDeploying(true);
    router.post(`/chatbot-info/${editorChatbotId}/versions/${editorVersion.id}/deploy`, {}, {
      preserveScroll: true,
      onSuccess: (page) => {
        form.setDefaults();
        setEditorVersion(null);
        setEditorChatbotId(null);
        setIsRestoringVersion(false);
        resetVersionFilters();
        setView('list');
        setLastSavedAt(page.props.chatbot?.updated_at ?? new Date().toISOString());
        setToastMessage(page.props.successMessage ?? 'Chatbot deployed successfully.');
      },
      onFinish: () => setIsDeploying(false),
    });
  };

  const deleteVersion = (version) => {
    if (window.confirm('Move to Recently Deleted? You can restore it within 30 days.')) {
      router.delete(`/chatbot-info/${version.chatbot_info_id}/versions/${version.id}`, {
        preserveScroll: true,
      });
    }
  };

  const deleteEditorEntry = () => {
    if (!editorChatbotId) {
      return;
    }

    const deleteUrl = editorVersion
      ? `/chatbot-info/${editorVersion.chatbot_info_id}/versions/${editorVersion.id}`
      : `/chatbot-info/${editorChatbotId}`;
    const confirmationMessage = editorVersion
      ? 'Move to Recently Deleted? You can restore it within 30 days.'
      : 'Delete this chatbot entry? It has no saved versions and cannot be restored.';

    if (!window.confirm(confirmationMessage)) {
      return;
    }

    router.delete(deleteUrl, {
      preserveScroll: true,
      onSuccess: () => {
        setView('list');
        setActiveEntryId('all');
        setEditorVersion(null);
        setEditorChatbotId(null);
        setEditorContentId(null);
        setEditorStatus('draft');
        setIsNewEntry(false);
        setIsRestoringVersion(false);
      },
    });
  };

  const restoreDeletedVersion = (version) => {
    router.post(`/chatbot-info/${version.chatbot_info_id}/versions/${version.id}/restore`, {}, {
      preserveScroll: true,
    });
  };

  const permanentlyDeleteVersion = (version) => {
    if (!window.confirm(`Permanently delete "${version.title}"? This cannot be undone.`)) {
      return;
    }

    router.delete(`/chatbot-info/${version.chatbot_info_id}/versions/${version.id}/permanently`, {
      preserveScroll: true,
    });
  };

  const toggleDatePopover = () => {
    if (isDatePopoverOpen) {
      setIsDatePopoverOpen(false);
      setPendingRangeStart(null);
      return;
    }

    const rangeStart = dateRange?.start;
    const [year, month] = rangeStart ? rangeStart.split('-').map(Number) : [];
    const now = new Date();
    setVisibleMonth(rangeStart ? new Date(year, month - 1, 1) : new Date(now.getFullYear(), now.getMonth(), 1));
    setPendingRangeStart(null);
    setIsDatePopoverOpen(true);
  };

  const chooseCalendarDate = (dateKey) => {
    const selection = selectRangeDate(pendingRangeStart, dateKey);
    if (selection.completedRange) {
      setDateRange(selection.completedRange);
      setIsDatePopoverOpen(false);
      dateFilterButtonRef.current?.focus();
    }
    setPendingRangeStart(selection.pendingStart);
  };

  const clearDateRange = () => {
    setDateRange(null);
    setPendingRangeStart(null);
    setIsDatePopoverOpen(false);
    dateFilterButtonRef.current?.focus();
  };

  const deployVersion = (version) => {
    if (version.status !== 'draft' || !window.confirm(`Deploy "${version.title}"?`)) {
      return;
    }

    setDeployingVersionId(version.id);
    router.post(`/chatbot-info/${version.chatbot_info_id}/versions/${version.id}/deploy`, {}, {
      preserveScroll: true,
      onSuccess: () => resetVersionFilters(),
      onFinish: () => setDeployingVersionId(null),
    });
  };

  const fieldClass = 'w-full rounded-lg bg-surface-container-low px-3 py-2 font-body-md text-body-md text-on-surface focus:bg-surface-container focus:outline-none focus:ring-2 focus:ring-primary/20';
  const labelClass = 'mb-1.5 block font-label-sm text-label-sm font-semibold uppercase tracking-wide text-secondary';
  const hasUnsavedChanges = form.isDirty || isRestoringVersion;
  const currentEditorStatus = hasUnsavedChanges
    ? 'unsaved'
    : editorStatus;
  const editorStatusClass = currentEditorStatus === 'deployed'
    ? 'bg-tertiary-fixed text-tertiary'
    : currentEditorStatus === 'archived'
      ? 'bg-surface-container text-secondary'
      : currentEditorStatus === 'unsaved'
        ? 'bg-primary-fixed text-primary'
        : 'bg-amber-100 text-amber-900';
  const entryVersions = activeEntryId === 'all'
    ? chatbotVersions
    : chatbotVersions.filter((version) => String(version.chatbot_info_id) === String(activeEntryId));
  const matchingVersions = filterChatbotVersions(entryVersions, search, dateRange);
  const versionCounts = countChatbotVersions(matchingVersions);
  const filteredVersions = matchingVersions.filter((version) => activeFilter === 'all' || version.status === activeFilter);
  const lastDeployedVersion = matchingVersions.find((version) => version.status === 'deployed');
  const lastDeployed = lastDeployedVersion
    ? formatLogDate(lastDeployedVersion.updated_at || lastDeployedVersion.created_at)
    : 'Never';
  const todayKey = toLocalDateKey(new Date());
  const calendarDays = buildCalendarDays(visibleMonth.getFullYear(), visibleMonth.getMonth());
  const currentMonth = new Date().getFullYear() * 12 + new Date().getMonth();
  const displayedMonth = visibleMonth.getFullYear() * 12 + visibleMonth.getMonth();
  const disableNextMonth = displayedMonth >= currentMonth;
  const activeRange = pendingRangeStart
    ? { start: pendingRangeStart, end: pendingRangeStart }
    : dateRange;
  const dateFilterLabel = formatDateRangeLabel(dateRange);

  return (
    <div className="mx-auto w-full max-w-[1800px] pb-space-xl">
      {toastMessage && (
        <div className="fixed right-4 top-20 z-50 flex max-w-md items-center justify-between gap-space-md rounded-xl bg-tertiary p-space-md font-label-md text-label-md text-on-tertiary shadow-lg" role="status" aria-live="polite">
          <span>{toastMessage}</span>
          <button type="button" onClick={() => setToastMessage('')} className="rounded-lg p-1 hover:bg-tertiary-container" aria-label="Dismiss notification">
            <span className="material-symbols-outlined text-[18px]">close</span>
          </button>
        </div>
      )}

      {view === 'editor' ? (
        <>
          <header className="mb-space-lg flex flex-col justify-between gap-space-md border-b border-surface-container pb-space-md sm:flex-row sm:items-end">
            <div>
              <button type="button" onClick={leaveEditor} className="mb-space-md inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">
                <span aria-hidden="true">←</span> Back
              </button>
              <div className="mb-1 flex flex-wrap items-center gap-2">
                <span className="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">Collegiate Administration</span>
                <span className="h-1 w-1 rounded-full bg-secondary" />
                <span className="font-code text-code text-secondary">{isNewEntry ? 'New entry' : editorContentId}</span>
              </div>
              <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">
                {isNewEntry ? 'Add Chatbot Information' : 'Edit Chatbot Information'}
              </h1>
              <p className="mt-1 font-body-md text-body-md text-secondary">Edit the chatbot response and FAQ information.</p>
            </div>
            <div className="flex flex-col items-start gap-2 sm:items-end">
              <span className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-label-md text-label-md font-semibold ${editorStatusClass}`}>
                <span className="h-1.5 w-1.5 rounded-full bg-current" />
                {currentEditorStatus === 'unsaved' ? 'Unsaved changes' : currentEditorStatus === 'archived' ? 'Archived' : currentEditorStatus === 'deployed' ? 'Deployed' : 'Draft'}
              </span>
              <p className="font-body-sm text-body-sm text-secondary">
                Last saved: <strong className="text-on-surface">{formatLogDate(lastSavedAt)}</strong>
              </p>
            </div>
          </header>
          <section className="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <form onSubmit={saveChatbot} className="space-y-space-lg p-space-lg">
          <section className="space-y-space-md border-b border-surface-container pb-space-lg">
            <h2 className="font-headline-sm text-headline-sm font-bold text-on-surface">Response Details</h2>
          <div className="grid grid-cols-1 gap-space-md md:grid-cols-2">
            <div>
              <label htmlFor="category" className={labelClass}>Information Category *</label>
              <select id="category" value={form.data.category} onChange={(event) => form.setData('category', event.target.value)} className={fieldClass}>
                <option>Registration Guidelines</option>
                <option>Registration Period</option>
                <option>General Assistance</option>
                <option>Merit</option>
                <option>Activities</option>
              </select>
              <FieldError message={form.errors.category} />
            </div>
            <div>
              <label className={labelClass}>Target Audience / Cohort</label>
              <div className="flex items-center justify-between gap-2 rounded-lg bg-surface-container-low px-3 py-2 font-body-md text-body-md">
                <span className="font-medium text-on-surface">All Undergraduate Residents</span>
                <span className="rounded-full bg-tertiary-fixed px-2 py-0.5 font-label-sm text-label-sm font-bold text-tertiary">Default</span>
              </div>
              <input type="hidden" value={form.data.target_audience} />
              <FieldError message={form.errors.target_audience} />
            </div>
          </div>

          <div>
            <label htmlFor="title" className={labelClass}>Information Title *</label>
            <input id="title" type="text" value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} className={fieldClass} maxLength={255} />
            <FieldError message={form.errors.title} />
          </div>

          <div>
            <label htmlFor="keywords" className={labelClass}>Quick Trigger Keywords / Match Tags</label>
            <input id="keywords" type="text" value={form.data.keywords} onChange={(event) => form.setData('keywords', event.target.value)} placeholder="registration, guidelines, ..." className={fieldClass} />
            <p className="mt-1 font-body-sm text-body-sm text-secondary">Comma-separated terms that trigger this response in chat.</p>
            <FieldError message={form.errors.keywords} />
          </div>
          </section>

          <section className="space-y-space-md border-b border-surface-container pb-space-lg">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <label htmlFor="content" className={labelClass + ' mb-0'}>Information Content (Returned by Chatbot) *</label>
              <span className="font-label-sm text-label-sm font-medium text-tertiary">Supports Markdown formatting</span>
            </div>
            <textarea id="content" rows={8} value={form.data.content} onChange={(event) => form.setData('content', event.target.value)} className={fieldClass + ' min-h-48 resize-y font-mono text-sm'} />
            <FieldError message={form.errors.content} />
          </section>

          <section className="space-y-space-md border-b border-surface-container pb-space-lg">
            <div className="flex items-center justify-between gap-3">
              <div>
                <h2 className="font-headline-sm text-headline-sm font-bold text-on-surface">Frequently Asked Questions</h2>
                <p className="mt-1 font-body-sm text-body-sm text-secondary">Add question-and-answer pairs the chatbot can use.</p>
              </div>
              <button
                type="button"
                onClick={() => form.setData('faqs', [...form.data.faqs, { question: '', answer: '' }])}
                disabled={form.data.faqs.length >= 20}
                className="rounded-lg bg-surface-container-high px-3 py-2 font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-variant disabled:opacity-50"
              >
                Add FAQ
              </button>
            </div>
            {form.data.faqs.map((faq, index) => (
              <div key={index} className="space-y-space-sm rounded-lg bg-surface-container-low p-space-md">
                <div className="flex items-center justify-between">
                  <p className="font-label-sm text-label-sm font-bold text-secondary">FAQ {index + 1}</p>
                  <button
                    type="button"
                    onClick={() => form.setData('faqs', form.data.faqs.filter((_, faqIndex) => faqIndex !== index))}
                    className="rounded-lg px-2 py-1 font-label-sm text-label-sm font-semibold text-error hover:bg-error-container"
                    aria-label={`Remove FAQ ${index + 1}`}
                  >
                    Remove
                  </button>
                </div>
                <div>
                  <label htmlFor={`faq-question-${index}`} className={labelClass}>Question</label>
                  <input
                    id={`faq-question-${index}`}
                    value={faq.question}
                    onChange={(event) => form.setData('faqs', form.data.faqs.map((item, faqIndex) => faqIndex === index ? { ...item, question: event.target.value } : item))}
                    className={fieldClass}
                    maxLength={255}
                  />
                  <FieldError message={form.errors[`faqs.${index}.question`]} />
                </div>
                <div>
                  <label htmlFor={`faq-answer-${index}`} className={labelClass}>Answer</label>
                  <textarea
                    id={`faq-answer-${index}`}
                    rows={2}
                    value={faq.answer}
                    onChange={(event) => form.setData('faqs', form.data.faqs.map((item, faqIndex) => faqIndex === index ? { ...item, answer: event.target.value } : item))}
                    className={fieldClass + ' resize-y'}
                    maxLength={2000}
                  />
                  <FieldError message={form.errors[`faqs.${index}.answer`]} />
                </div>
              </div>
            ))}
            <FieldError message={form.errors.faqs} />
          </section>

        </form>
          </section>
          <div className="sticky bottom-0 z-30 mt-space-md flex flex-col gap-space-sm rounded-xl border border-surface-container bg-surface-container-lowest/95 p-space-md shadow-lg backdrop-blur sm:flex-row sm:items-center sm:justify-between">
            <button
              type="button"
              onClick={discardChanges}
              className="self-start rounded-lg px-2 py-2 font-label-md text-label-md font-semibold text-secondary hover:bg-surface-container sm:self-auto"
            >
              Discard changes
            </button>
            {!isNewEntry && editorChatbotId && (
              <button
                type="button"
                onClick={deleteEditorEntry}
                className="self-start rounded-lg border border-error px-3 py-2 font-label-md text-label-md font-semibold text-error hover:bg-error-container sm:self-auto"
              >
                Delete
              </button>
            )}
            <div className="flex flex-wrap justify-end gap-2">
              <button
                type="button"
                onClick={() => saveChatbot(null)}
                disabled={form.processing}
                className="rounded-lg bg-surface-container-high px-4 py-2 font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-variant disabled:cursor-not-allowed disabled:opacity-60"
              >
                {form.processing ? 'Saving...' : 'Save Draft'}
              </button>
              <button
                type="button"
                onClick={deployBot}
                disabled={isDeploying}
                className="rounded-lg bg-primary px-5 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary-container disabled:cursor-not-allowed disabled:opacity-60"
              >
                {isDeploying ? 'Deploying...' : 'Deploy Chatbot'}
              </button>
            </div>
          </div>
        </>
      ) : view === 'recentlyDeleted' ? (
        <>
          <header className="mb-space-xl flex flex-col justify-between gap-space-lg sm:flex-row sm:items-end">
            <div>
              <button type="button" onClick={() => setView('list')} className="mb-space-md inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">
                <span aria-hidden="true">←</span> Back to chatbot versions
              </button>
              <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Recently Deleted</h1>
              <p className="mt-1 font-body-md text-body-md text-secondary">Deleted versions are retained for 30 days before permanent removal.</p>
            </div>
            <span className="rounded-full bg-surface-container px-3 py-1 font-label-md text-label-md font-semibold text-secondary">
              {recentlyDeletedCount} deleted
            </span>
          </header>

          <section className="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
            <div className="overflow-x-auto">
              <table className="w-full text-left">
                <thead className="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                  <tr>
                    <th className="px-space-lg py-3">Title</th>
                    <th className="px-space-md py-3">Topic</th>
                    <th className="px-space-md py-3">Date deleted</th>
                    <th className="px-space-md py-3">Retention</th>
                    <th className="px-space-lg py-3 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-surface-container text-body-md">
                  {recentlyDeletedVersions.map((version) => (
                    <tr key={version.id}>
                      <td className="px-space-lg py-4">
                        <div className="font-label-lg text-label-lg text-on-surface">{version.title || 'Untitled version'}</div>
                        <div className="font-body-sm text-body-sm text-secondary">{version.chatbot_info?.content_id}</div>
                      </td>
                      <td className="px-space-md py-4 font-body-sm text-body-sm text-on-surface">{version.chatbot_info?.category || version.category}</td>
                      <td className="px-space-md py-4 font-body-sm text-body-sm text-secondary">{formatLogDate(version.deleted_at)}</td>
                      <td className="px-space-md py-4 font-body-sm text-body-sm text-secondary">{daysUntilPurge(version.deleted_at)} days left</td>
                      <td className="px-space-lg py-4">
                        <div className="flex justify-end gap-2 whitespace-nowrap">
                          <button
                            type="button"
                            onClick={() => restoreDeletedVersion(version)}
                            className="rounded-lg bg-surface-container-high px-3 py-2 font-label-sm text-label-sm font-semibold text-on-surface hover:bg-surface-variant"
                          >
                            Restore
                          </button>
                          <button
                            type="button"
                            onClick={() => permanentlyDeleteVersion(version)}
                            className="rounded-lg px-3 py-2 font-label-sm text-label-sm font-semibold text-error hover:bg-error-container"
                          >
                            Delete Permanently
                          </button>
                        </div>
                      </td>
                    </tr>
                  ))}
                  {recentlyDeletedVersions.length === 0 && (
                    <tr>
                      <td className="px-space-lg py-12 text-center font-body-md text-body-md text-secondary" colSpan="5">
                        There are no recently deleted chatbot versions.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>
        </>
      ) : (
        <>
          <header className="mb-space-xl flex flex-col justify-between gap-space-lg lg:flex-row lg:items-end">
            <div>
              <div className="mb-1 flex items-center gap-2">
                <span className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Collegiate Administration</span>
                <span className="h-1 w-1 rounded-full bg-secondary" />
                <span className="font-code text-code font-semibold text-primary">All chatbot entries</span>
              </div>
              <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Update Chatbot Information</h1>
              <p className="mt-1 font-body-md text-body-md text-secondary">Manage saved chatbot versions and deployments.</p>
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <button
                type="button"
                onClick={addChatbotInfo}
                className="flex h-10 items-center gap-2 rounded-lg bg-primary px-5 font-label-lg text-label-lg text-on-primary shadow-md transition-all hover:bg-primary-container"
              >
                <span className="material-symbols-outlined text-[20px]">add</span>
                Add Chatbot Info
              </button>
              <button
                type="button"
                onClick={() => setView('recentlyDeleted')}
                className="flex h-10 items-center gap-2 rounded-lg bg-surface-container-high px-4 font-label-md text-label-md font-semibold text-on-surface hover:bg-surface-variant"
              >
                Recently Deleted
                <span className="rounded-full bg-surface-container px-2 py-0.5 font-code text-code text-secondary">{recentlyDeletedCount}</span>
              </button>
            </div>
          </header>

          <section className="mb-space-xl rounded-xl bg-surface-container-lowest p-space-md shadow-sm" aria-label="Chatbot entries">
            <div className="mb-space-sm flex items-center justify-between gap-space-sm">
              <h2 className="font-headline-sm text-headline-sm font-semibold text-on-surface">Chatbot entries</h2>
              <span className="font-code text-code text-secondary">{chatbotEntries.length} topics</span>
            </div>
            <div className="grid grid-cols-1 gap-space-sm sm:grid-cols-2 lg:grid-cols-4">
              <button
                type="button"
                onClick={() => setActiveEntryId('all')}
                aria-pressed={activeEntryId === 'all'}
                className={`rounded-lg border p-space-md text-left transition-colors ${activeEntryId === 'all' ? 'border-primary bg-primary-fixed' : 'border-surface-container hover:bg-surface-container-low'}`}
              >
                <span className="block font-label-md text-label-md font-semibold text-on-surface">All entries</span>
                <span className="mt-1 block font-body-sm text-body-sm text-secondary">{chatbotVersions.length} saved versions</span>
              </button>
              {chatbotEntries.map((entry) => {
                const entryVersionCount = chatbotVersions.filter((version) => String(version.chatbot_info_id) === String(entry.id)).length;

                return (
                  <div
                    key={entry.id}
                    className={`flex items-stretch gap-2 rounded-lg border p-space-sm ${String(activeEntryId) === String(entry.id) ? 'border-primary bg-primary-fixed' : 'border-surface-container'}`}
                  >
                    <button
                      type="button"
                      onClick={() => setActiveEntryId(String(entry.id))}
                      aria-pressed={String(activeEntryId) === String(entry.id)}
                      aria-label={`Filter versions for ${entry.content_id}: ${entry.title}`}
                      className="min-w-0 flex-1 rounded-md p-space-sm text-left transition-colors hover:bg-surface-container-low"
                    >
                      <span className="block font-code text-code font-semibold text-primary">{entry.content_id}</span>
                      <span className="mt-1 block truncate font-label-md text-label-md font-semibold text-on-surface">{entry.title}</span>
                      <span className="mt-1 block font-body-sm text-body-sm text-secondary">
                        {entry.category} · {entryVersionCount} {entryVersionCount === 1 ? 'version' : 'versions'}
                      </span>
                    </button>
                    <button
                      type="button"
                      onClick={() => loadEntryIntoEditor(entry)}
                      aria-label={`Edit ${entry.content_id}`}
                      title={`Edit ${entry.content_id}`}
                      className="inline-flex h-9 w-9 shrink-0 items-center justify-center self-center rounded-lg text-secondary hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                    >
                      <Pencil className="h-4 w-4" aria-hidden="true" />
                    </button>
                  </div>
                );
              })}
            </div>
          </section>

          <div className="mb-space-xl grid w-full grid-cols-1 gap-space-md sm:grid-cols-2 lg:grid-cols-4">
            {[
              { label: 'Total Versions', value: versionCounts.all, icon: 'history', tone: 'text-primary' },
              { label: 'Drafts', value: versionCounts.draft, icon: 'edit_note', tone: 'text-secondary' },
              { label: 'Deployed', value: versionCounts.deployed, icon: 'verified', tone: 'text-tertiary' },
              { label: 'Last Deployed', value: lastDeployed, icon: 'schedule', tone: 'text-primary' },
            ].map((metric) => (
              <div key={metric.label} className="flex min-w-0 items-center justify-between rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
                <div className="min-w-0">
                  <p className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">{metric.label}</p>
                  <span className={`mt-1 block truncate ${metric.label === 'Last Deployed' ? 'font-label-md text-label-md' : 'font-headline-lg text-headline-lg'} font-bold ${metric.tone}`}>
                    {metric.value}
                  </span>
                </div>
                <div className="ml-space-sm flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-surface-container">
                  <span className={`material-symbols-outlined text-[24px] ${metric.tone}`}>{metric.icon}</span>
                </div>
              </div>
            ))}
          </div>

          <section className="mb-space-md flex w-full flex-col justify-between gap-space-md rounded-xl bg-surface-container-lowest p-space-md shadow-sm md:flex-row md:items-center">
            <div className="flex items-center gap-1 overflow-x-auto pb-1 md:pb-0">
              {[
                { label: 'All', value: 'all' },
                { label: 'Draft', value: 'draft' },
                { label: 'Deployed', value: 'deployed' },
                { label: 'Archived', value: 'archived' },
              ].map((filter) => (
                <button
                  key={filter.value}
                  type="button"
                  aria-pressed={activeFilter === filter.value}
                  onClick={() => setActiveFilter(filter.value)}
                  className={`whitespace-nowrap rounded-lg px-3 py-2 font-label-md text-label-md font-semibold transition-colors ${
                    activeFilter === filter.value ? 'bg-primary text-on-primary' : 'text-secondary hover:bg-surface-container'
                  }`}
                >
                  {filter.label} <span className="ml-1 opacity-80">({versionCounts[filter.value]})</span>
                </button>
              ))}
            </div>
            <div className="flex flex-wrap items-center gap-2">
              <div className="relative w-full md:w-56">
                <span className="material-symbols-outlined absolute left-2.5 top-2.5 text-[18px] text-secondary">search</span>
                <input
                  className="h-9 w-full rounded-lg bg-surface-container-low pl-9 pr-3 font-body-sm text-body-sm text-on-surface placeholder:text-secondary focus:bg-surface-container focus:outline-none"
                  placeholder="Search versions..."
                  type="search"
                  value={search}
                  onChange={(event) => setSearch(event.target.value)}
                  aria-label="Search chatbot versions"
                />
              </div>
              <div className="relative inline-flex shrink-0">
                <button
                  ref={dateFilterButtonRef}
                  type="button"
                  onClick={toggleDatePopover}
                  aria-label={dateFilterLabel}
                  aria-haspopup="dialog"
                  aria-expanded={isDatePopoverOpen}
                  aria-controls="chatbot-date-range-popover"
                  className={`inline-flex h-9 max-w-[calc(100vw-3rem)] items-center gap-2 bg-surface-container-low px-3 font-label-sm text-label-sm font-semibold text-on-surface hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary ${dateRange ? 'rounded-l-lg' : 'rounded-lg'}`}
                >
                  <Filter className="h-4 w-4 shrink-0" aria-hidden="true" />
                  <span className="min-w-0 truncate">{dateFilterLabel}</span>
                </button>
                {dateRange && (
                  <button
                    type="button"
                    onClick={clearDateRange}
                    aria-label="Clear date range"
                    title="Clear date range"
                    className="inline-flex h-9 w-9 items-center justify-center rounded-r-lg bg-surface-container-low text-secondary hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                  >
                    <span aria-hidden="true">×</span>
                  </button>
                )}
                {isDatePopoverOpen && (
                  <div
                    id="chatbot-date-range-popover"
                    ref={calendarPopoverRef}
                    role="dialog"
                    aria-label="Filter by last edited date range"
                    tabIndex={-1}
                    className="absolute right-0 top-full z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] rounded-xl border border-surface-container bg-surface-container-lowest p-space-md shadow-xl focus:outline-none"
                  >
                    <div className="mb-space-sm flex items-center justify-between">
                      <button
                        type="button"
                        onClick={() => setVisibleMonth(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() - 1, 1))}
                        aria-label="Previous month"
                        className="rounded-lg p-2 text-secondary hover:bg-surface-container"
                      >
                        <ChevronLeft className="h-4 w-4" aria-hidden="true" />
                      </button>
                      <h2 className="font-label-md text-label-md font-semibold text-on-surface">
                        {new Intl.DateTimeFormat('en-GB', { month: 'long', year: 'numeric' }).format(visibleMonth)}
                      </h2>
                      <button
                        type="button"
                        onClick={() => setVisibleMonth(new Date(visibleMonth.getFullYear(), visibleMonth.getMonth() + 1, 1))}
                        disabled={disableNextMonth}
                        aria-label="Next month"
                        className="rounded-lg p-2 text-secondary hover:bg-surface-container disabled:cursor-not-allowed disabled:opacity-40"
                      >
                        <ChevronRight className="h-4 w-4" aria-hidden="true" />
                      </button>
                    </div>
                    {pendingRangeStart && (
                      <p className="mb-space-sm text-center font-body-sm text-secondary">Choose an end date</p>
                    )}
                    <div className="mb-1 grid grid-cols-7 text-center font-label-sm text-label-sm text-secondary" aria-hidden="true">
                      {['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'].map((day) => (
                        <span key={day} className="py-2">{day}</span>
                      ))}
                    </div>
                    <div className="grid grid-cols-7 text-center" role="group" aria-label="Calendar dates">
                      {calendarDays.map((dateKey, index) => {
                        if (!dateKey) {
                          return <span key={`empty-${index}`} aria-hidden="true" />;
                        }

                        const isFuture = isFutureDate(dateKey, todayKey);
                        const isSelectedStart = dateKey === activeRange?.start;
                        const isSelectedEnd = dateKey === activeRange?.end;
                        const isInRange = activeRange?.start
                          && activeRange?.end
                          && dateKey >= activeRange.start
                          && dateKey <= activeRange.end;

                        return (
                          <button
                            key={dateKey}
                            type="button"
                            onClick={() => chooseCalendarDate(dateKey)}
                            disabled={isFuture}
                            aria-label={formatDateKey(dateKey)}
                            aria-pressed={Boolean(isSelectedStart || isSelectedEnd)}
                            className={`mx-auto my-0.5 flex h-9 w-9 items-center justify-center rounded-full font-body-sm text-body-sm ${
                              isSelectedStart || isSelectedEnd
                                ? 'bg-on-surface text-surface'
                                : isInRange
                                  ? 'rounded-none bg-primary-fixed text-on-surface'
                                  : 'text-on-surface hover:bg-surface-container'
                            } ${isFuture ? 'cursor-not-allowed text-secondary/40' : ''}`}
                          >
                            {Number(dateKey.slice(-2))}
                          </button>
                        );
                      })}
                    </div>
                  </div>
                )}
              </div>
            </div>
          </section>

          <section className="flex w-full flex-col overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
            <div className="flex items-center justify-between p-space-lg">
              <div>
                <h2 className="font-headline-sm text-headline-sm text-on-surface">Chatbot Versions</h2>
                <p className="font-body-sm text-body-sm text-secondary">Drafts, deployments, and archived chatbot information.</p>
              </div>
              <span className="font-code text-code text-secondary">{filteredVersions.length} records</span>
            </div>
            <div className="overflow-x-auto">
              <table className="w-full text-left">
                <thead className="bg-surface-container-low font-label-sm text-label-sm uppercase tracking-wider text-secondary">
                  <tr>
                    <th className="px-space-lg py-3">Title</th>
                    <th className="px-space-md py-3">Category</th>
                    <th className="px-space-md py-3">Status</th>
                    <th className="px-space-md py-3">Last edited</th>
                    <th className="px-space-md py-3">Edited by</th>
                    <th className="px-space-lg py-3 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-surface-container text-body-md">
                  {filteredVersions.map((version) => {
                    const isCurrentDeployment = version.is_current && version.status === 'deployed';
                    const versionStatusClass = version.status === 'deployed'
                      ? 'bg-tertiary-fixed text-tertiary'
                      : version.status === 'draft'
                        ? 'bg-amber-100 text-amber-900'
                        : 'bg-surface-container text-secondary';

                    return (
                      <tr key={version.id} className="transition-colors hover:bg-surface-container-low/50">
                        <td className="px-space-lg py-4">
                          <div className="font-label-lg text-label-lg text-on-surface">{version.title || 'Untitled version'}</div>
                          <div className="font-body-sm text-body-sm text-secondary">{version.chatbot_info?.content_id}</div>
                        </td>
                        <td className="px-space-md py-4 font-body-sm text-body-sm text-on-surface">{version.category}</td>
                        <td className="px-space-md py-4">
                          <span className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-label-sm text-label-sm font-semibold ${versionStatusClass}`}>
                            <span className="h-1.5 w-1.5 rounded-full bg-current" />
                            {version.status === 'deployed' ? 'Deployed' : version.status === 'archived' ? 'Archived' : 'Draft'}
                            {isCurrentDeployment ? ' · Current' : ''}
                          </span>
                        </td>
                        <td className="px-space-md py-4 font-body-sm text-body-sm text-secondary">{formatLogDate(version.updated_at || version.created_at)}</td>
                        <td className="px-space-md py-4 font-body-sm text-body-sm text-secondary">{version.admin_id || 'Unknown admin'}</td>
                        <td className="px-space-lg py-4">
                          <div className="flex justify-end gap-1 whitespace-nowrap">
                            <button
                              type="button"
                              onClick={() => setViewingVersion(version)}
                              title={`View ${version.title}`}
                              aria-label={`View ${version.title}`}
                              className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-secondary hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                            >
                              <Eye className="h-5 w-5" aria-hidden="true" />
                            </button>
                            <button
                              type="button"
                              onClick={() => loadVersionIntoEditor(version)}
                              title={`Edit ${version.title}`}
                              aria-label={`Edit ${version.title}`}
                              className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-secondary hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                            >
                              <Pencil className="h-5 w-5" aria-hidden="true" />
                            </button>
                            {version.status === 'draft' && (
                              <button
                                type="button"
                                onClick={() => deployVersion(version)}
                                disabled={deployingVersionId === version.id}
                                title={`Deploy ${version.title}`}
                                aria-label={`Deploy ${version.title}`}
                                className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-secondary hover:bg-surface-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary disabled:cursor-not-allowed disabled:opacity-60"
                              >
                                <Rocket className="h-5 w-5" aria-hidden="true" />
                              </button>
                            )}
                            <button
                              type="button"
                              onClick={() => deleteVersion(version)}
                              title="Move to Recently Deleted"
                              aria-label={`Delete ${version.title}`}
                              className="inline-flex h-9 w-9 items-center justify-center rounded-lg text-error hover:bg-error-container focus-visible:outline focus-visible:outline-2 focus-visible:outline-error"
                            >
                              <Trash2 className="h-5 w-5" aria-hidden="true" />
                            </button>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                  {filteredVersions.length === 0 && (
                    <tr>
                      <td className="px-space-lg py-12 text-center font-body-md text-body-md text-secondary" colSpan="6">
                        {chatbotVersions.length === 0
                          ? 'No saved chatbot versions yet. Save a draft to start the history.'
                          : 'No versions match this filter or search.'}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </section>

          {viewingVersion && (
            <div className="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-on-surface/60 p-4" role="presentation">
              <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="chatbot-version-preview-title"
                className="my-auto max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-xl bg-surface-container-lowest p-space-lg shadow-xl"
              >
                <div className="mb-space-lg flex items-start justify-between gap-space-md">
                  <div>
                    <p className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Read-only version</p>
                    <h2 id="chatbot-version-preview-title" className="mt-1 font-headline-md text-headline-md font-bold text-on-surface">{viewingVersion.title || 'Untitled version'}</h2>
                  </div>
                  <button
                    type="button"
                    onClick={() => setViewingVersion(null)}
                    title="Close version preview"
                    aria-label="Close version preview"
                    className="rounded-lg p-2 text-secondary hover:bg-surface-container"
                  >
                    <span aria-hidden="true">×</span>
                  </button>
                </div>
                <dl className="mb-space-lg grid grid-cols-1 gap-space-md sm:grid-cols-2">
                  <div>
                    <dt className="font-label-sm text-label-sm text-secondary">Category</dt>
                    <dd className="font-body-md text-body-md text-on-surface">{viewingVersion.category}</dd>
                  </div>
                  <div>
                    <dt className="font-label-sm text-label-sm text-secondary">Target audience</dt>
                    <dd className="font-body-md text-body-md text-on-surface">{viewingVersion.target_audience}</dd>
                  </div>
                  <div>
                    <dt className="font-label-sm text-label-sm text-secondary">Keywords</dt>
                    <dd className="font-body-md text-body-md text-on-surface">{viewingVersion.keywords || 'None'}</dd>
                  </div>
                  <div>
                    <dt className="font-label-sm text-label-sm text-secondary">Last edited</dt>
                    <dd className="font-body-md text-body-md text-on-surface">{formatLogDate(viewingVersion.updated_at || viewingVersion.created_at)}</dd>
                  </div>
                </dl>
                <section className="mb-space-lg">
                  <h3 className="mb-2 font-label-lg text-label-lg font-semibold text-on-surface">Information content</h3>
                  <p className="whitespace-pre-wrap rounded-lg bg-surface-container-low p-space-md font-body-md text-body-md text-on-surface">{viewingVersion.content}</p>
                </section>
                <section>
                  <h3 className="mb-2 font-label-lg text-label-lg font-semibold text-on-surface">Frequently asked questions</h3>
                  {viewingVersion.faqs?.length ? (
                    <dl className="space-y-space-sm">
                      {viewingVersion.faqs.map((faq, index) => (
                        <div key={`${viewingVersion.id}-faq-${index}`} className="rounded-lg bg-surface-container-low p-space-md">
                          <dt className="font-label-md text-label-md font-semibold text-on-surface">{faq.question}</dt>
                          <dd className="mt-1 whitespace-pre-wrap font-body-sm text-body-sm text-secondary">{faq.answer}</dd>
                        </div>
                      ))}
                    </dl>
                  ) : (
                    <p className="font-body-sm text-body-sm text-secondary">No FAQs saved for this version.</p>
                  )}
                </section>
              </section>
            </div>
          )}

          <section className="mt-space-md rounded-xl bg-surface-container-lowest p-space-lg shadow-sm">
            <div className="mb-space-md">
              <h2 className="font-headline-sm text-headline-sm font-bold text-on-surface">Recent activity</h2>
              <p className="mt-1 font-body-sm text-body-sm text-secondary">The latest draft saves and deployments.</p>
            </div>
            {chatbotLogs.length > 0 ? (
              <ol className="space-y-space-sm">
                {chatbotLogs.map((entry) => (
                  <li key={entry.id} className="flex items-start gap-space-sm border-l-2 border-surface-container pl-space-md">
                    <span className={`mt-1 h-2 w-2 shrink-0 rounded-full ${entry.status === 'deployed' ? 'bg-tertiary' : 'bg-amber-500'}`} />
                    <div className="min-w-0 flex-1">
                      <p className="font-label-md text-label-md font-semibold text-on-surface">{entry.action}</p>
                      <p className="mt-0.5 font-body-sm text-body-sm text-secondary">
                        {entry.admin_id || 'Unknown admin'} · {entry.status === 'draft' ? 'Draft' : entry.status === 'deployed' ? 'Deployed' : 'Archived'}
                      </p>
                      <time className="mt-1 block font-body-sm text-body-sm text-secondary">{formatLogDate(entry.created_at)}</time>
                    </div>
                  </li>
                ))}
              </ol>
            ) : (
              <p className="rounded-lg bg-surface-container-low p-space-md font-body-sm text-body-sm text-secondary">No recent chatbot activity.</p>
            )}
          </section>
        </>
      )}
    </div>
  );
}