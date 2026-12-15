import AuthLayoutTemplate from '@/layouts/auth/auth-simple-layout';
import { type Tone } from '@/lib/emoji';

export default function AuthLayout({
    children,
    title,
    description,
    ...props
}: {
    children: React.ReactNode;
    title: string;
    description: string;
    emoji?: string;
    tone?: Tone;
}) {
    return (
        <AuthLayoutTemplate title={title} description={description} {...props}>
            {children}
        </AuthLayoutTemplate>
    );
}
