import { edit as editPreferences } from '@/actions/App/Http/Controllers/Settings/PreferencesController';
import { Emoji } from '@/components/emoji/emoji-icon';
import Heading from '@/components/heading';
import { Separator } from '@/components/ui/separator';
import { cn } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editPassword } from '@/routes/password';
import { edit } from '@/routes/profile';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { type PropsWithChildren } from 'react';

const profileNavItem: NavItem = {
    title: 'Profile',
    href: edit(),
    emoji: '👤',
};

const sidebarNavItems: NavItem[] = [
    profileNavItem,
    {
        title: 'Password',
        href: editPassword(),
        emoji: '🔒',
    },
    {
        title: 'Appearance',
        href: editAppearance(),
        emoji: '🎨',
    },
    {
        title: 'Preferences',
        href: editPreferences(),
        emoji: '⚙️',
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { auth } = usePage<SharedData>().props;
    // Guests can only change their nickname.
    const navItems = auth.user?.is_guest ? [profileNavItem] : sidebarNavItems;

    // When server-side rendering, we only render the layout on the client...
    if (typeof window === 'undefined') {
        return null;
    }

    const currentPath = window.location.pathname;

    return (
        <div className="px-4 py-6">
            <Heading
                title="Settings"
                description="Manage your profile and account settings"
                emoji="⚙️"
                tone="sky"
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-52">
                    <nav aria-label="Settings" className="flex flex-col gap-1">
                        {navItems.map((item, index) => {
                            const isActive =
                                currentPath ===
                                (typeof item.href === 'string'
                                    ? item.href
                                    : item.href.url);

                            return (
                                <Link
                                    key={`${typeof item.href === 'string' ? item.href : item.href.url}-${index}`}
                                    href={item.href}
                                    aria-current={isActive ? 'page' : undefined}
                                    className={cn(
                                        'flex h-10 items-center gap-2.5 rounded-xl px-3 text-sm font-semibold transition-colors outline-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                        isActive
                                            ? 'bg-card text-foreground surface-sm'
                                            : 'text-muted-foreground',
                                    )}
                                >
                                    {item.emoji && <Emoji>{item.emoji}</Emoji>}
                                    {item.title}
                                </Link>
                            );
                        })}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
