import { Link, useForm, usePage } from '@inertiajs/react';
import FlashMessage from '../../Components/FlashMessage';

export default function ResetPassword() {
  const { props } = usePage();
  const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
  });

  const submit = (event) => {
    event.preventDefault();
    form.post('/reset-password', {
      onFinish: () => form.reset('password', 'password_confirmation'),
    });
  };

  return (
    <main className="flex min-h-screen items-center justify-center bg-surface-container-low px-4 py-10">
      <FlashMessage message={props.authStatus} />
      <section className="w-full max-w-md rounded-2xl bg-surface-container-lowest p-6 shadow-xl sm:p-8">
        <p className="text-xs font-semibold uppercase tracking-[0.18em] text-secondary">Kolej Tun Razak · UTM</p>
        <h1 className="mt-3 text-2xl font-bold text-on-surface">Choose a new password</h1>
        <p className="mt-2 text-sm text-secondary">Use at least eight characters and keep your password private.</p>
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
          <div>
            <label className="mb-1.5 block text-sm font-semibold text-on-surface" htmlFor="reset-password">New password</label>
            <input
              autoComplete="new-password"
              className="w-full rounded-lg border border-surface-container bg-surface-container-low px-3 py-2.5 text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              id="reset-password"
              onChange={(event) => form.setData('password', event.target.value)}
              required
              type="password"
              value={form.data.password}
            />
            {form.errors.password && <p className="mt-1 text-sm text-error" role="alert">{form.errors.password}</p>}
          </div>
          <div>
            <label className="mb-1.5 block text-sm font-semibold text-on-surface" htmlFor="reset-password-confirmation">Confirm new password</label>
            <input
              autoComplete="new-password"
              className="w-full rounded-lg border border-surface-container bg-surface-container-low px-3 py-2.5 text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              id="reset-password-confirmation"
              onChange={(event) => form.setData('password_confirmation', event.target.value)}
              required
              type="password"
              value={form.data.password_confirmation}
            />
          </div>
          <button
            className="w-full rounded-lg bg-primary px-4 py-3 font-semibold text-on-primary transition hover:opacity-90 disabled:opacity-60"
            disabled={form.processing}
            type="submit"
          >
            {form.processing ? 'Updating…' : 'Update password'}
          </button>
        </form>
        <Link className="mt-5 inline-block text-sm font-semibold text-primary hover:underline" href="/login">
          Back to sign in
        </Link>
      </section>
    </main>
  );
}
