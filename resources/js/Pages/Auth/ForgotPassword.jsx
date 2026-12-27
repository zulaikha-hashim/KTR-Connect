import { Link, useForm, usePage } from '@inertiajs/react';
import FlashMessage from '../../Components/FlashMessage';

export default function ForgotPassword() {
  const { props } = usePage();
  const form = useForm({ email: '' });

  const submit = (event) => {
    event.preventDefault();
    form.post('/forgot-password', {
      onSuccess: () => form.reset('email'),
    });
  };

  return (
    <main className="flex min-h-screen items-center justify-center bg-surface-container-low px-4 py-10">
      <FlashMessage message={props.authStatus} />
      <section className="w-full max-w-md rounded-2xl bg-surface-container-lowest p-6 shadow-xl sm:p-8">
        <p className="text-xs font-semibold uppercase tracking-[0.18em] text-secondary">Kolej Tun Razak · UTM</p>
        <h1 className="mt-3 text-2xl font-bold text-on-surface">Set up or reset your password</h1>
        <p className="mt-2 text-sm text-secondary">
          Enter your student account email. If an account exists, we’ll send a secure password link.
        </p>
        <form className="mt-6 space-y-4" onSubmit={submit}>
          <div>
            <label className="mb-1.5 block text-sm font-semibold text-on-surface" htmlFor="reset-email">Email address</label>
            <input
              autoComplete="email"
              className="w-full rounded-lg border border-surface-container bg-surface-container-low px-3 py-2.5 text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              id="reset-email"
              onChange={(event) => form.setData('email', event.target.value)}
              required
              type="email"
              value={form.data.email}
            />
            {form.errors.email && <p className="mt-1 text-sm text-error" role="alert">{form.errors.email}</p>}
          </div>
          <button
            className="w-full rounded-lg bg-primary px-4 py-3 font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-60"
            disabled={form.processing}
            type="submit"
          >
            {form.processing ? 'Sending…' : 'Send password link'}
          </button>
        </form>
        <Link className="mt-5 inline-block text-sm font-semibold text-primary hover:underline" href="/login">
          Back to sign in
        </Link>
      </section>
    </main>
  );
}
