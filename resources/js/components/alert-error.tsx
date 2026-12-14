import { Emoji } from '@/components/emoji/emoji-icon';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';

export default function AlertError({
    errors,
    title,
}: {
    errors: string[];
    title?: string;
}) {
    return (
        <Alert
            variant="destructive"
            className="grid-cols-[1.25rem_1fr] gap-x-3 rounded-xl border-cherry/30 bg-cherry/10 text-foreground *:data-[slot=alert-description]:text-foreground/80"
        >
            <Emoji className="translate-y-px">⚠️</Emoji>
            <AlertTitle>{title || 'Something went wrong.'}</AlertTitle>
            <AlertDescription>
                <ul className="list-inside list-disc text-sm">
                    {Array.from(new Set(errors)).map((error, index) => (
                        <li key={index}>{error}</li>
                    ))}
                </ul>
            </AlertDescription>
        </Alert>
    );
}
