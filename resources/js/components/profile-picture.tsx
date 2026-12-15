import AvatarController from '@/actions/App/Http/Controllers/Settings/AvatarController';
import { EmojiAvatar } from '@/components/emoji/emoji-avatar';
import { Emoji } from '@/components/emoji/emoji-icon';
import HeadingSmall from '@/components/heading-small';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { register } from '@/routes';
import { type User } from '@/types';
import { Form } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const ACCEPT = 'image/jpeg,image/png,image/webp,image/gif';

export default function ProfilePicture({ user }: { user: User }) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [preview, setPreview] = useState<string | null>(null);

    // Free the object URL once it's replaced or the page unmounts.
    useEffect(
        () => () => {
            if (preview) URL.revokeObjectURL(preview);
        },
        [preview],
    );

    const clearPreview = () => {
        setPreview(null);
        if (fileInput.current) fileInput.current.value = '';
    };

    const avatar = (
        <EmojiAvatar
            id={String(user.id)}
            name={user.name}
            src={preview ?? user.avatar_url}
            className="size-20 border-2 text-4xl"
        />
    );

    if (user.is_guest) {
        return (
            <div className="space-y-6">
                <HeadingSmall
                    title="Profile picture"
                    description="Guests play with an emoji avatar"
                    emoji="📸"
                    tone="grape"
                />
                <div className="flex items-center gap-5">
                    {avatar}
                    <p className="text-sm text-muted-foreground">
                        <TextLink href={register()}>Create an account</TextLink>{' '}
                        to upload a photo. Your nickname, scores and room seat
                        come with you.
                    </p>
                </div>
            </div>
        );
    }

    return (
        <div className="space-y-6">
            <HeadingSmall
                title="Profile picture"
                description="JPG, PNG, WebP or GIF, at least 64×64 and up to 2 MB"
                emoji="📸"
                tone="grape"
            />

            <div className="flex flex-wrap items-center gap-5">
                {avatar}

                <div className="space-y-2">
                    <Form
                        {...AvatarController.update.form()}
                        options={{ preserveScroll: true }}
                        onSuccess={clearPreview}
                        className="flex flex-wrap gap-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <input
                                    ref={fileInput}
                                    type="file"
                                    name="avatar"
                                    accept={ACCEPT}
                                    className="sr-only"
                                    tabIndex={-1}
                                    aria-hidden="true"
                                    onChange={(e) => {
                                        const file = e.target.files?.[0];
                                        setPreview(
                                            file
                                                ? URL.createObjectURL(file)
                                                : null,
                                        );
                                    }}
                                />
                                {preview ? (
                                    <>
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <Emoji>💾</Emoji>
                                            Save picture
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            disabled={processing}
                                            onClick={clearPreview}
                                        >
                                            Cancel
                                        </Button>
                                    </>
                                ) : (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            fileInput.current?.click()
                                        }
                                    >
                                        <Emoji>📸</Emoji>
                                        {user.avatar_url
                                            ? 'Change picture'
                                            : 'Upload picture'}
                                    </Button>
                                )}
                                <InputError
                                    className="w-full"
                                    message={errors.avatar}
                                />
                            </>
                        )}
                    </Form>

                    {user.avatar_url && !preview && (
                        <Form
                            {...AvatarController.destroy.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    disabled={processing}
                                >
                                    <Emoji>🗑️</Emoji>
                                    Remove picture
                                </Button>
                            )}
                        </Form>
                    )}
                </div>
            </div>
        </div>
    );
}
