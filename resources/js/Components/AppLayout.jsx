
import '../../css/AppLayout.css';
import AppSidebar from './AppSidebar';
import AppTopbar from './AppTopbar';

export default function AppLayout({
  children,
}) {
  return (
    <div className="app-layout bg-background font-body-md text-on-surface antialiased">
      <AppSidebar />

      <div className="flex min-h-screen flex-col pl-72">
        <AppTopbar />

        <main className="relative w-full flex-1 bg-background px-gutter pt-16">
          {children}
        </main>

        <footer className="border-t border-surface-container bg-surface-container-lowest px-gutter py-space-md">
          <div className="flex flex-col items-center justify-between gap-space-xs font-body-sm text-body-sm text-secondary sm:flex-row">
            <p>
              © {new Date().getFullYear()} Kolej Tun Razak,
              Universiti Teknologi Malaysia.
            </p>
            <p>UTM Skudai Campus</p>
          </div>
        </footer>
      </div>
    </div>
  );
}
