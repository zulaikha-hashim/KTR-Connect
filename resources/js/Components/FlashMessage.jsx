import { useEffect, useState } from 'react';

export default function FlashMessage({ message }) {
  const [visible, setVisible] = useState(Boolean(message));

  useEffect(() => {
    if (!message) {
      setVisible(false);
      return undefined;
    }

    setVisible(true);
    const timeout = window.setTimeout(() => setVisible(false), 5000);

    return () => window.clearTimeout(timeout);
  }, [message]);

  if (!message || !visible) return null;

  return (
    <div
      aria-live="polite"
      className="fixed left-1/2 top-4 z-[70] flex w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 items-center gap-3 rounded-xl bg-tertiary px-4 py-3 text-on-tertiary shadow-lg"
      role="status"
    >
      <span className="material-symbols-outlined" aria-hidden="true">check_circle</span>
      <p className="flex-1 font-label-md text-label-md">{message}</p>
      <button
        aria-label="Dismiss notification"
        className="rounded-lg p-1 transition hover:bg-white/10"
        onClick={() => setVisible(false)}
        type="button"
      >
        <span className="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
      </button>
    </div>
  );
}
