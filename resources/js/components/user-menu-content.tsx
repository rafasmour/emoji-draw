import { Emoji } from '@/components/emoji/emoji-icon';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { UserInfo } from '@/components/user-info';
import { useMobileNavigation } from '@/hooks/use-mobile-navigation';
import { login, logout, register } from '@/routes';
import { edit, show } from '@/routes/profile';
import { type User } from '@/types';
import { Link, router } from '@inertiajs/react';

interface UserMenuContentProps {
    user: User;
}

export function UserMenuContent({ user }: UserMenuContentProps) {
    const cleanup = useMobileNavigation();

    const handleLogout = () => {
        cleanup();
        router.flushAll();
    };

    if (user.is_guest) {
        return (
            <>
                <DropdownMenuLabel className="p-0 font-normal">
                    <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                        <UserInfo user={user} showEmail={false} />
                    </div>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild>
                        <Link
                            className="block w-full"
                            href={show(String(user.id))}
                            as="button"
                            onClick={cleanup}
                        >
                            <Emoji className="mr-2">👤</Emoji>
                            My profile
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link
                            className="block w-full"
                            href={edit()}
                            as="button"
                            onClick={cleanup}
                        >
                            <Emoji className="mr-2">✏️</Emoji>
                            Change nickname
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild>
                        <Link
                            className="block w-full"
                            href={login()}
                            as="button"
                            onClick={cleanup}
                        >
                            <Emoji className="mr-2">🔑</Emoji>
                            Log in
                        </Link>
                    </DropdownMenuItem>
                    <DropdownMenuItem asChild>
                        <Link
                            className="block w-full"
                            href={register()}
                            as="button"
                            onClick={cleanup}
                        >
                            <Emoji className="mr-2">✍️</Emoji>
                            Create account
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
            </>
        );
    }

    return (
        <>
            <DropdownMenuLabel className="p-0 font-normal">
                <div className="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
                    <UserInfo user={user} showEmail={true} />
                </div>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuGroup>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full"
                        href={show(String(user.id))}
                        as="button"
                        onClick={cleanup}
                    >
                        <Emoji className="mr-2">👤</Emoji>
                        My profile
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link
                        className="block w-full"
                        href={edit()}
                        as="button"
                        prefetch
                        onClick={cleanup}
                    >
                        <Emoji className="mr-2">⚙️</Emoji>
                        Settings
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuGroup>
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild>
                <Link
                    className="block w-full"
                    href={logout()}
                    as="button"
                    onClick={handleLogout}
                    data-test="logout-button"
                >
                    <Emoji className="mr-2">👋</Emoji>
                    Log out
                </Link>
            </DropdownMenuItem>
        </>
    );
}
