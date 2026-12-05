import AnalyticsDashboard from '../../Components/AnalyticsDashboard';

export default function StaffDashboard({ metrics = {}, statusCounts = {}, monthlyApplications = [], studentReach = null, staffName = null }) {
  return (
    <AnalyticsDashboard
      title="Staff / Felo dashboard"
      subtitle="Track your activity applications, upcoming events, student registrations, and merit allocations."
      greeting={staffName ? `Welcome back, ${staffName}` : null}
      studentReach={studentReach}
      showRecentApplications={false}
      metrics={[
        { label: 'Total applications', value: metrics.totalApplications, icon: 'description', detail: 'Your saved and submitted applications', filterStatus: 'all' },
        { label: 'Awaiting review', value: metrics.pendingApplications, icon: 'hourglass_top', detail: 'Submitted and waiting for an admin decision', filterStatus: 'pending' },
        { label: 'Approved activities', value: metrics.approvedActivities, icon: 'event_available', detail: 'Applications approved by the administration', filterStatus: 'approved' },
        { label: 'Registered students', value: metrics.uniqueStudents, icon: 'groups', detail: `${Number(metrics.registeredParticipants || 0).toLocaleString()} registrations across your activities` },
      ]}
      statusCounts={statusCounts}
      monthlyApplications={monthlyApplications}
      snapshots={[
        { label: 'Upcoming approved activities', value: metrics.upcomingActivities, icon: 'event' },
        { label: 'Student registrations', value: metrics.registeredParticipants, icon: 'how_to_reg' },
        { label: 'Merit points allocated', value: metrics.meritPointsAllocated, icon: 'workspace_premium' },
        { label: 'Draft applications', value: metrics.draftApplications, icon: 'edit_note' },
      ]}
      links={[
        { label: 'Manage activities', href: '/', icon: 'post_add' },
        { label: 'Participation records', href: '/staff/participation-records' },
      ]}
    />
  );
}
