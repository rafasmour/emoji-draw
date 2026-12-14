import HeadingSmall from '@/components/heading-small';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { Head } from '@inertiajs/react';

export default function Preferences() {
    return (
        <AppLayout>
            <Head title="Preferences" />
            <SettingsLayout>
                <HeadingSmall title="Preferences" emoji="⚙️" tone="clover" />
            </SettingsLayout>
        </AppLayout>
    );
}
