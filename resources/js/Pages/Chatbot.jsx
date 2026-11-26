import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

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

export default function Chatbot({ chatbot, chatbotLogs = [], chatbotVersions = [], lastDeployedAt = null, successMessage = null }) {
  const [view, setView] = useState('list');
  const [activeFilter, setActiveFilter] = useState('all');
  const [search, setSearch] = useState('');
  const [editorVersion, setEditorVersion] = useState(null);
  const [isRestoringVersion, setIsRestoringVersion] = useState(false);
  const [deployingVersionId, setDeployingVersionId] = useState(null);
  const form = useForm({
    category: chatbot?.category ?? 'Registration Guidelines',
    target_audience: chatbot?.target_audience ?? 'All Undergraduate Residents',
    title: chatbot?.title ?? 'Room Registration Procedures & Guidelines',
    keywords: chatbot?.keywords ?? defaultKeywords,
    content: chatbot?.content ?? defaultContent,
    faqs: chatbot?.faqs?.length ? chatbot.faqs : defaultFaqs,
  });

  const saveChatbot = (event, status) => {
    event?.preventDefault();
    form.transform((data) => ({ ...data, status }));
    form.put(`/chatbot-info/${chatbot?.id ?? 1}`, {
      preserveScroll: true,
    });
  };

  const openCurrentEditor = () => {
    setEditorVersion(null);
    setIsRestoringVersion(false);
    form.setData({
      category: chatbot?.category ?? 'Registration Guidelines',
      target_audience: chatbot?.target_audience ?? 'All Undergraduate Residents',
      title: chatbot?.title ?? 'Room Registration Procedures & Guidelines',
      keywords: chatbot?.keywords ?? defaultKeywords,
      content: chatbot?.content ?? defaultContent,
      faqs: chatbot?.faqs?.length ? chatbot.faqs : defaultFaqs,
    });
    setView('editor');
  };

  const loadVersionIntoEditor = (version, restore = false) => {
    setEditorVersion(version);
    setIsRestoringVersion(restore);
    form.setData({
      category: version.category,
      target_audience: version.target_audience,
      title: version.title,
      keywords: version.keywords ?? '',
      content: version.content,
      faqs: version.faqs?.length ? version.faqs : defaultFaqs,
    });
    setView('editor');
  };

  const deleteVersion = (version) => {
    if (version.is_current && version.status === 'deployed') {
      return;
    }

    if (window.confirm(`Delete version "${version.title}"? This cannot be undone.`)) {
      router.delete(`/chatbot-info/${chatbot.id}/versions/${version.id}`, {
        preserveScroll: true,
      });
    }
  };

  const deployVersion = (version) => {
    if (version.status !== 'draft' || !window.confirm(`Deploy "${version.title}"?`)) {
      return;
    }

    setDeployingVersionId(version.id);
    router.post(`/chatbot-info/${chatbot.id}/versions/${version.id}/deploy`, {}, {
      preserveScroll: true,
      onFinish: () => setDeployingVersionId(null),
    });
  };

  const fieldClass = 'w-full rounded-lg bg-surface-container-low px-3 py-2 font-body-md text-body-md text-on-surface focus:bg-surface-container focus:outline-none focus:ring-2 focus:ring-primary/20';
  const labelClass = 'mb-1.5 block font-label-sm text-label-sm font-semibold uppercase tracking-wide text-secondary';
  const currentEditorStatus = isRestoringVersion
    ? 'draft'
    : editorVersion?.status ?? (chatbot?.status === 'deployed' ? 'deployed' : 'draft');
  const editorStatusClass = currentEditorStatus === 'deployed'
    ? 'bg-tertiary-fixed text-tertiary'
    : currentEditorStatus === 'archived'
      ? 'bg-surface-container text-secondary'
      : 'bg-amber-100 text-amber-900';
  const versionCounts = {
    all: chatbotVersions.length,
    draft: chatbotVersions.filter((version) => version.status === 'draft').length,
    deployed: chatbotVersions.filter((version) => version.status === 'deployed').length,
    archived: chatbotVersions.filter((version) => version.status === 'archived').length,
  };
  const filteredVersions = chatbotVersions.filter((version) => {
    const matchesStatus = activeFilter === 'all' || version.status === activeFilter;
    const searchText = `${version.title} ${version.category} ${version.admin_id ?? ''}`.toLowerCase();
    return matchesStatus && searchText.includes(search.trim().toLowerCase());
  });
  const lastDeployed = lastDeployedAt ? formatLogDate(lastDeployedAt) : 'Never';

  return (
    <div className="mx-auto w-full max-w-[1800px] pb-space-xl">
      {successMessage && (
        <div className="mb-space-md rounded-xl bg-tertiary p-space-md font-label-md text-label-md text-on-tertiary shadow-sm" role="status" aria-live="polite">
          {successMessage}
        </div>
      )}

      {view === 'editor' ? (
        <>
          <header className="mb-space-lg flex flex-col justify-between gap-space-md border-b border-surface-container pb-space-md sm:flex-row sm:items-end">
            <div>
              <button type="button" onClick={() => setView('list')} className="mb-space-md inline-flex items-center gap-1 font-label-md text-label-md font-semibold text-primary hover:underline">
                <span aria-hidden="true">←</span> Back
              </button>
              <div className="mb-1 flex flex-wrap items-center gap-2">
                <span className="font-label-sm text-label-sm font-semibold uppercase tracking-wider text-primary">Collegiate Administration</span>
                <span className="h-1 w-1 rounded-full bg-secondary" />
                <span className="font-code text-code text-secondary">{chatbot?.content_id ?? 'INFO-KTR-001'}</span>
              </div>
              <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Edit Chatbot Info</h1>
              <p className="mt-1 font-body-md text-body-md text-secondary">Edit the chatbot response and FAQ information.</p>
            </div>
            <div className="flex flex-col items-start gap-2 sm:items-end">
              <span className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-label-md text-label-md font-semibold ${editorStatusClass}`}>
                <span className="h-1.5 w-1.5 rounded-full bg-current" />
                {currentEditorStatus === 'archived' ? 'Archived' : currentEditorStatus === 'deployed' ? 'Deployed' : 'Draft'}
              </span>
              <p className="font-body-sm text-body-sm text-secondary">
                Last saved: <strong className="text-on-surface">{formatLogDate(editorVersion?.updated_at || chatbot?.updated_at)}</strong>
              </p>
            </div>
          </header>
          <section className="overflow-hidden rounded-xl bg-surface-container-lowest shadow-sm">
        <form onSubmit={(event) => saveChatbot(event, 'pending')} className="space-y-space-lg p-space-lg">
          <section className="space-y-space-md border-b border-surface-container pb-space-lg">
            <h2 className="font-headline-sm text-headline-sm font-bold text-on-surface">Response Details</h2>
          <div className="grid grid-cols-1 gap-space-md md:grid-cols-2">
            <div>
              <label htmlFor="category" className={labelClass}>Information Category *</label>
              <select id="category" value={form.data.category} onChange={(event) => form.setData('category', event.target.value)} className={fieldClass}>
                <option>Registration Guidelines</option>
                <option>Registration Period</option>
                <option>General Assistance</option>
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

          <div className="flex flex-col items-start justify-between gap-space-md border-t border-surface-container pt-space-md sm:flex-row sm:items-center">
            <p className="font-body-sm text-body-sm text-secondary">
              Last Updated: <strong className="text-on-surface">{chatbot?.updated_at ? new Date(chatbot.updated_at).toLocaleString() : 'Not updated yet'}</strong> by <strong className="text-on-surface">{chatbot?.admin_id ?? 'En. Razak'}</strong>
            </p>
            <div className="flex w-full flex-wrap justify-end gap-2 sm:w-auto">
              <button type="button" onClick={() => form.reset()} className="rounded-lg px-4 py-2 font-label-md text-label-md text-secondary hover:bg-surface-container">Reset</button>
              <button type="button" onClick={() => saveChatbot(null, 'draft')} disabled={form.processing} className="rounded-lg bg-surface-container-high px-4 py-2 font-label-md text-label-md font-semibold text-on-surface transition-colors hover:bg-surface-variant disabled:cursor-not-allowed disabled:opacity-60">
                {form.processing ? 'Saving...' : 'Save as Draft'}
              </button>
              <button type="submit" disabled={form.processing} className="rounded-lg bg-primary px-5 py-2 font-label-md text-label-md font-semibold text-on-primary shadow-sm transition-colors hover:bg-primary-container disabled:cursor-not-allowed disabled:opacity-60">
                {form.processing ? 'Saving...' : 'Save Changes'}
              </button>
            </div>
          </div>
        </form>
          </section>
        </>
      ) : (
        <>
          <header className="mb-space-xl flex flex-col justify-between gap-space-lg lg:flex-row lg:items-end">
            <div>
              <div className="mb-1 flex items-center gap-2">
                <span className="font-label-sm text-label-sm uppercase tracking-wider text-secondary">Collegiate Administration</span>
                <span className="h-1 w-1 rounded-full bg-secondary" />
                <span className="font-code text-code font-semibold text-primary">{chatbot?.content_id ?? 'INFO-KTR-001'}</span>
              </div>
              <h1 className="font-headline-lg text-headline-lg font-bold tracking-tight text-on-surface">Update Chatbot Information</h1>
              <p className="mt-1 font-body-md text-body-md text-secondary">Manage saved chatbot versions and deployments.</p>
            </div>
            <button
              type="button"
              onClick={openCurrentEditor}
              className="flex h-10 items-center gap-2 rounded-lg bg-primary px-5 font-label-lg text-label-lg text-on-primary shadow-md transition-all hover:bg-primary-container"
            >
              <span className="material-symbols-outlined text-[20px]">edit</span>
              Edit Chatbot Info
            </button>
          </header>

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
            <div className="relative w-full md:w-72">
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
                              onClick={() => loadVersionIntoEditor(version)}
                              className="rounded-lg px-2 py-1.5 font-label-sm text-label-sm font-semibold text-primary hover:bg-primary-fixed"
                            >
                              Edit
                            </button>
                            <button
                              type="button"
                              onClick={() => loadVersionIntoEditor(version, true)}
                              className="rounded-lg px-2 py-1.5 font-label-sm text-label-sm font-semibold text-on-surface hover:bg-surface-container"
                            >
                              Restore
                            </button>
                            {version.status === 'draft' && (
                              <button
                                type="button"
                                onClick={() => deployVersion(version)}
                                disabled={deployingVersionId === version.id}
                                className="rounded-lg px-2 py-1.5 font-label-sm text-label-sm font-semibold text-tertiary hover:bg-tertiary-fixed disabled:opacity-60"
                              >
                                {deployingVersionId === version.id ? 'Deploying...' : 'Deploy'}
                              </button>
                            )}
                            <button
                              type="button"
                              onClick={() => deleteVersion(version)}
                              disabled={isCurrentDeployment}
                              title={isCurrentDeployment ? 'The currently deployed version cannot be deleted.' : 'Delete version'}
                              className="rounded-lg px-2 py-1.5 font-label-sm text-label-sm font-semibold text-error hover:bg-error-container disabled:cursor-not-allowed disabled:opacity-40"
                            >
                              Delete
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
                        {entry.admin_id || 'Unknown admin'} · {entry.status === 'draft' ? 'Draft' : 'Deployed'}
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