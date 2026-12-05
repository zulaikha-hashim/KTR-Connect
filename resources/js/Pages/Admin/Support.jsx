import React from 'react';
import AppLayout from '../../Components/AppLayout';
import AdminSupportLinks from '../../Components/AdminSupportLinks';

export default function AdminSupport() {
    return (
        <AppLayout>
            <div className="mx-auto w-full max-w-[1800px] p-6 pb-space-xl">
                <AdminSupportLinks isAdmin={true} />
            </div>
        </AppLayout>
    );
}