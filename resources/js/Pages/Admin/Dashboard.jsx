import AnalyticsDashboard from '../../Components/AnalyticsDashboard';

export default function AdminDashboard({ metrics = {}, statusCounts = {}, monthlyApplications = [], studentReach = null }) {
  return (
    <AnalyticsDashboard
      title="Admin dashboard"
      subtitle="Monitor activity approvals, student engagement, and collegiate services from one place."
      metrics={[
        { label: 'Total applications', value: metrics.totalApplications, icon: 'description', detail: 'Activity applications across all staff', filterStatus: 'all' },
        { label: 'Awaiting review', value: metrics.pendingApplications, icon: 'hourglass_top', detail: 'Applications requiring an admin decision', filterStatus: 'pending' },
        { label: 'Approved activities', value: metrics.approvedActivities, icon: 'event_available', detail: 'Approved activity applications', filterStatus: 'approved' },
        { label: 'Registered students', value: metrics.uniqueStudents, icon: 'groups', detail: `${Number(metrics.registeredParticipants || 0).toLocaleString()} registrations across activities` },
      ]}
      studentReach={studentReach}
      showRecentApplications={false}
      statusCounts={statusCounts}
      monthlyApplications={monthlyApplications}
      snapshots={[
        { label: 'Participation records', value: metrics.participationRecords, icon: 'table_view' },
        { label: 'Committee positions', value: metrics.committeePositions, icon: 'badge' },
        { label: 'Hostel rooms / beds', value: `${Number(metrics.hostelRooms || 0).toLocaleString()} / ${Number(metrics.hostelBeds || 0).toLocaleString()}`, icon: 'meeting_room' },
        { label: 'Active bed reservations', value: metrics.activeReservations, icon: 'bed' },
        { label: 'Bus schedules', value: metrics.busSchedules, icon: 'directions_bus' },
        { label: 'PIC contacts', value: metrics.picContacts, icon: 'contacts' },
      ]}
      links={[
        { label: 'Review applications', href: '/admin', icon: 'fact_check' },
        { label: 'Hostel inventory', href: '/admin/hostel/rooms' },
        { label: 'Participation records', href: '/staff/participation-records' },
        { label: 'Bus schedules', href: '/admin/bus-schedule' },
        { label: 'PIC directory', href: '/admin/pic-directory' },
      ]}
    />
  );
}
