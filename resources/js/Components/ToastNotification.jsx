
import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';

const notificationStyles = {
  success: {
    container: 'border-emerald-200 bg-white text-emerald-950',
    icon: '✓',
    iconStyle: 'bg-emerald-100 text-emerald-700',
  },
  error: {
    container: 'border-red-200 bg-white text-red-950',
    icon: '!',
    iconStyle: 'bg-red-100 text-red-700',
  },
  warning: {
    container: 'border-amber-200 bg-white text-amber-950',
    icon: '!',
    iconStyle: 'bg-amber-100 text-amber-700',
  },
  info: {
    container: 'border-blue-200 bg-white text-blue-950',
    icon: 'i',
    iconStyle: 'bg-blue-100 text-blue-700',
  },
};

export default function ToastNotification() {
  const { toast } = usePage().props;

  const [visibleToast, setVisibleToast] = useState(null);
  const timeoutRef = useRef(null);

  useEffect(() => {
    if (!toast?.id || !toast?.message) {
      return;
    }

    if (timeoutRef.current) {
      window.clearTimeout(timeoutRef.current);
    }

    setVisibleToast(toast);

    const notificationId = toast.id;

    timeoutRef.current = window.setTimeout(() => {
      setVisibleToast((current) =>
        current?.id === notificationId ? null : current
      );

      timeoutRef.current = null;
    }, 5000);
  }, [toast?.id]);

  useEffect(() => {
    return () => {
      if (timeoutRef.current) {
        window.clearTimeout(timeoutRef.current);
      }
    };
  }, []);

  function dismissToast() {
    setVisibleToast(null);

    if (timeoutRef.current) {
      window.clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
  }

  if (!visibleToast) {
    return null;
  }

  const type = notificationStyles[visibleToast.type]
    ? visibleToast.type
    : 'info';

  const style = notificationStyles[type];

  return (
    <div className="pointer-events-none fixed left-1/2 top-5 z-[1000] flex w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 justify-center">
      <div
        key={visibleToast.id}
        role={type === 'error' ? 'alert' : 'status'}
        aria-live={type === 'error' ? 'assertive' : 'polite'}
        aria-atomic="true"
        className={`toast-notification-enter pointer-events-auto flex w-full items-start gap-3 rounded-xl border px-4 py-3 shadow-lg ${style.container}`}
      >
        <span
          aria-hidden="true"
          className={`flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold ${style.iconStyle}`}
        >
          {style.icon}
        </span>

        <p className="flex-1 pt-1 text-sm font-medium leading-6">
          {visibleToast.message}
        </p>

        <button
          type="button"
          onClick={dismissToast}
          aria-label="Dismiss notification"
          className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-lg opacity-60 transition hover:bg-black/5 hover:opacity-100"
        >
          ×
        </button>
      </div>
    </div>
  );
}
