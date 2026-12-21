import AdminSessionController from '@/actions/App/Http/Controllers/Admin/AdminSessionController';
import { EmojiSpinner } from '@/components/emoji/emoji-icon';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';
import { Form, Head } from '@inertiajs/react';

export default function AdminLogin() {
    return (
        <AuthLayout
            emoji="🛠️"
            tone="grape"
            title="Admin overview"
            description="Enter the admin key to see live rooms, players and stats."
        >
            <Head title="Admin" />

            <Form
                {...AdminSessionController.store.form()}
                resetOnError={['key']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="key">Admin key</Label>
                            <Input
                                id="key"
                                type="password"
                                name="key"
                                required
                                autoFocus
                                autoComplete="current-password"
                                placeholder="ADMIN_KEY from the server's .env"
                            />
                            <InputError message={errors.key} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing && <EmojiSpinner />}
                            Open overview
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
