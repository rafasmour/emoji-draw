import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Transition } from '@headlessui/react';
import { Form, Head, usePage } from '@inertiajs/react';

import DeleteUser from '@/components/delete-user';
import { Emoji } from '@/components/emoji/emoji-icon';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { register } from '@/routes';
import { edit } from '@/routes/profile';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: edit().url,
    },
];

export default function Profile() {
    const { auth } = usePage<SharedData>().props;
    const isGuest = auth.user?.is_guest ?? false;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Profile settings" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title={
                            isGuest ? 'Your nickname' : 'Profile information'
                        }
                        description={
                            isGuest
                                ? 'This is the name other players see'
                                : 'Update your name and email address'
                        }
                        emoji="👤"
                        tone="sky"
                    />

                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, recentlySuccessful, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">
                                        {isGuest ? 'Nickname' : 'Name'}
                                    </Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete={
                                            isGuest ? 'nickname' : 'name'
                                        }
                                        placeholder={
                                            isGuest ? 'Nickname' : 'Full name'
                                        }
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                {!isGuest && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="email">
                                            Email address
                                        </Label>

                                        <Input
                                            id="email"
                                            type="email"
                                            className="mt-1 block w-full"
                                            defaultValue={auth.user.email}
                                            name="email"
                                            required
                                            autoComplete="username"
                                            placeholder="Email address"
                                        />

                                        <InputError
                                            className="mt-2"
                                            message={errors.email}
                                        />
                                    </div>
                                )}

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        Save
                                    </Button>

                                    <Transition
                                        show={recentlySuccessful}
                                        enter="transition ease-in-out"
                                        enterFrom="opacity-0"
                                        leave="transition ease-in-out"
                                        leaveTo="opacity-0"
                                    >
                                        <p className="flex items-center gap-1.5 text-sm font-semibold text-muted-foreground">
                                            <Emoji>✅</Emoji>
                                            Saved
                                        </p>
                                    </Transition>
                                </div>
                            </>
                        )}
                    </Form>

                    {isGuest && (
                        <p className="flex items-start gap-2 text-sm text-muted-foreground">
                            <Emoji>✍️</Emoji>
                            <span>
                                Want to keep your scores?{' '}
                                <TextLink href={register()}>
                                    Create an account
                                </TextLink>{' '}
                                and your progress comes with you.
                            </span>
                        </p>
                    )}
                </div>

                {!isGuest && <DeleteUser />}
            </SettingsLayout>
        </AppLayout>
    );
}
