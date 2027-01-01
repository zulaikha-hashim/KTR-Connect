import { Link } from '@inertiajs/react';
import AppLayout from '../../Components/AppLayout';
import CollegeOrganizationChart from '../../Components/CollegeOrganizationChart';

export default function OrganizationChart({ orgMembers, studentName = null }) {
  return (
    <AppLayout profile={{ name: studentName || 'Student', description: 'Student' }}>
      <div className="mx-auto max-w-7xl space-y-6 py-8">
        <div>
          <nav aria-label="Breadcrumb" className="mb-3 flex items-center gap-2 text-sm text-secondary">
            <Link className="hover:text-primary hover:underline" href="/student/dashboard">Dashboard</Link>
            <span aria-hidden="true">/</span>
            <span aria-current="page" className="font-semibold text-on-surface">College Org Chart</span>
          </nav>
          <h1 className="font-headline-lg font-bold text-on-surface">College Organization Chart</h1>
          <p className="mt-2 text-sm text-on-surface-variant">
            Explore the college hierarchy and find the committee members responsible for each area.
          </p>
        </div>

        <section className="overflow-hidden rounded-2xl bg-surface-container-lowest shadow-sm">
          <header className="bg-primary px-6 py-4 text-on-primary">
            <h2 className="font-headline-sm font-bold">Kolej Tun Razak · Committee</h2>
            <p className="mt-1 text-sm text-on-primary/80">Leadership, deputies, and committee members</p>
          </header>
          <div className="p-4 sm:p-6">
            <CollegeOrganizationChart members={orgMembers} />
          </div>
        </section>
      </div>
    </AppLayout>
  );
}
