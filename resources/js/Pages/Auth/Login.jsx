import { useState } from 'react';
import { Link, useForm, usePage } from '@inertiajs/react';
import FlashMessage from '../../Components/FlashMessage';

const roles = [
  { value: 'student', label: 'Student', icon: 'school' },
  { value: 'staff', label: 'Staff / Felo', icon: 'support_agent' },
  { value: 'admin', label: 'Admin', icon: 'admin_panel_settings' },
];

export default function Login() {
  const [showPassword, setShowPassword] = useState(false);
  const { props } = usePage();
  const form = useForm({
    role: 'student',
    email: '',
    password: '',
    remember: false,
  });

  const submit = (event) => {
    event.preventDefault();
    form.post('/login', {
      onFinish: () => form.reset('password'),
    });
  };

  return (
    <main className="flex min-h-screen items-center justify-center bg-surface-container-low px-4 py-10">
      <FlashMessage message={props.authStatus} />
      <section className="w-full max-w-md rounded-2xl bg-surface-container-lowest p-6 shadow-xl sm:p-8">
        <div className="mb-7 text-center">
          <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-primary text-on-primary">
            <span className="material-symbols-outlined text-3xl" aria-hidden="true">school</span>
          </div>
          <p className="mt-4 text-xs font-semibold uppercase tracking-[0.18em] text-secondary">Kolej Tun Razak · UTM</p>
          <h1 className="mt-2 text-2xl font-bold text-on-surface">Sign in to KTR Connect</h1>
          <p className="mt-2 text-sm text-secondary">Choose your account type and enter your credentials.</p>
        </div>

        <form className="space-y-5" onSubmit={submit}>
          <fieldset>
            <legend className="mb-2 text-sm font-semibold text-on-surface">I am signing in as</legend>
            <div className="grid grid-cols-3 gap-2">
              {roles.map((role) => (
                <label
                  className={`flex cursor-pointer flex-col items-center gap-2 rounded-xl border p-3 text-center transition ${
                    form.data.role === role.value
                      ? 'border-primary bg-primary-container text-on-primary-container'
                      : 'border-surface-container text-on-surface-variant hover:bg-surface-container-low'
                  }`}
                  key={role.value}
                >
                  <input
                    checked={form.data.role === role.value}
                    className="sr-only"
                    name="role"
                    onChange={() => form.setData('role', role.value)}
                    type="radio"
                    value={role.value}
                  />
                  <span className="material-symbols-outlined" aria-hidden="true">{role.icon}</span>
                  <span className="text-xs font-semibold">{role.label}</span>
                </label>
              ))}
            </div>
            {form.errors.role && <p className="mt-2 text-sm text-error" role="alert">{form.errors.role}</p>}
          </fieldset>

          <div>
            <label className="mb-1.5 block text-sm font-semibold text-on-surface" htmlFor="login-email">Email address</label>
            <input
              autoComplete="username"
              className="w-full rounded-lg border border-surface-container bg-surface-container-low px-3 py-2.5 text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
              id="login-email"
              onChange={(event) => form.setData('email', event.target.value)}
              required
              type="email"
              value={form.data.email}
            />
            {form.errors.email && <p className="mt-1 text-sm text-error" role="alert">{form.errors.email}</p>}
          </div>

          <div>
            <label className="mb-1.5 block text-sm font-semibold text-on-surface" htmlFor="login-password">Password</label>
            <div className="relative">
              <input
                autoComplete="current-password"
                className="w-full rounded-lg border border-surface-container bg-surface-container-low px-3 py-2.5 pr-12 text-on-surface outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"
                id="login-password"
                onChange={(event) => form.setData('password', event.target.value)}
                required
                type={showPassword ? 'text' : 'password'}
                value={form.data.password}
              />
              <button
                aria-label={showPassword ? 'Hide password' : 'Show password'}
                aria-pressed={showPassword}
                className="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-lg text-secondary hover:text-on-surface focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary"
                onClick={() => setShowPassword((visible) => !visible)}
                type="button"
              >
                <span className="material-symbols-outlined" aria-hidden="true">
                  {showPassword ? 'visibility_off' : 'visibility'}
                </span>
              </button>
            </div>
          </div>

          <div className="-mt-2 text-right">
            <Link className="text-sm font-semibold text-primary hover:underline" href="/forgot-password">
              Forgot password?
            </Link>
          </div>

          <label className="flex items-center gap-2 text-sm text-on-surface-variant">
            <input
              checked={form.data.remember}
              className="h-4 w-4 accent-primary"
              onChange={(event) => form.setData('remember', event.target.checked)}
              type="checkbox"
            />
            Keep me signed in
          </label>

          <button
            className="w-full rounded-lg bg-primary px-4 py-3 font-semibold text-on-primary transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
            disabled={form.processing}
            type="submit"
          >
            {form.processing ? 'Signing in…' : 'Sign in'}
          </button>
        </form>

        <p className="mt-5 text-center text-xs leading-relaxed text-secondary">
          Accounts are provisioned by the system administrator. Choosing a role does not grant access.
        </p>
      </section>
    </main>
  );
}
