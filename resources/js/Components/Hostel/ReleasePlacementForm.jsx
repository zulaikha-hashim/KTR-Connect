import { useForm } from '@inertiajs/react';

export default function ReleasePlacementForm({ reservation, sessionId, onReleased }) {
  const form = useForm({ session: sessionId, reason: '' });

  function release(event) {
    event.preventDefault();
    if (form.processing || form.data.reason.trim().length < 3) return;

    form.patch(`/admin/hostel/reservations/${reservation.id}/release`, {
      preserveScroll: true,
      onSuccess: onReleased,
    });
  }

  return (
    <details className="mt-3 rounded-lg border border-slate-200 p-3 text-sm">
      <summary className="cursor-pointer font-semibold">Release placement</summary>

      <form className="mt-3 space-y-3" onSubmit={release}>
        <p className="text-slate-600">
          This ends the resident’s placement for the selected semester.
        </p>

        <label className="block space-y-1">
          <span>Reason for release</span>
          <textarea
            className="w-full rounded-lg border border-slate-300 bg-white px-3 py-2"
            value={form.data.reason}
            onChange={(event) => form.setData('reason', event.target.value)}
            minLength={3}
            maxLength={1000}
            disabled={form.processing}
            required
          />
        </label>

        {Object.keys(form.errors).length > 0 && (
          <ul role="alert" className="space-y-1 text-red-700">
            {Object.entries(form.errors).map(([field, message]) => (
              <li key={field}>{message}</li>
            ))}
          </ul>
        )}

        <button
          type="submit"
          className="rounded-lg bg-[#7A1C2D] px-3 py-2 font-semibold text-white disabled:opacity-50"
          disabled={form.processing || form.data.reason.trim().length < 3}
        >
          {form.processing ? 'Releasing…' : 'Confirm release'}
        </button>
      </form>
    </details>
  );
}