import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { FormEvent, useEffect, useState } from 'react';

interface RoomChatMessageFormProps {
    value: string;
    onChange: (value: string) => void;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    placeholder: string;
    className?: string;
    inputClassName?: string;
    submitLabel?: string;
    disabled?: boolean;
    /** Change this value to shake the form, e.g. after a wrong guess. */
    shakeKey?: number;
}

export function RoomChatMessageForm({
    value,
    onChange,
    onSubmit,
    placeholder,
    className,
    inputClassName,
    submitLabel = 'Send',
    disabled = false,
    shakeKey = 0,
}: RoomChatMessageFormProps) {
    const [shaking, setShaking] = useState(false);

    useEffect(() => {
        if (shakeKey === 0) return;
        setShaking(true);
        const timer = setTimeout(() => setShaking(false), 400);
        return () => clearTimeout(timer);
    }, [shakeKey]);

    return (
        <form
            className={cn(
                'flex w-full items-center gap-2',
                shaking && 'animate-shake',
                className,
            )}
            onSubmit={onSubmit}
        >
            <Input
                value={value}
                onChange={(event) => onChange(event.target.value)}
                type="text"
                placeholder={placeholder}
                aria-label={placeholder}
                autoComplete="off"
                maxLength={255}
                disabled={disabled}
                className={cn(
                    'h-11 text-base',
                    shaking && 'border-cherry',
                    inputClassName,
                )}
            />
            <Button
                type="submit"
                className="h-11 px-5"
                disabled={disabled || value.trim().length === 0}
            >
                {submitLabel}
            </Button>
        </form>
    );
}
