import { Emoji } from '@/components/emoji/emoji-icon';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useSoundPreferences } from '@/hooks/use-sound-preferences';
import { previewSound } from '@/lib/sound';

/** 🔊/🔇 button that mutes or unmutes game sounds. */
export function SoundToggle({ className }: { className?: string }) {
    const { preferences, update } = useSoundPreferences();
    const muted = preferences.mute || preferences.volume === 0;
    const label = muted ? 'Turn sound on' : 'Mute sound';

    const toggle = () => {
        if (!muted) {
            void update({ mute: true });
            return;
        }

        // Unmuting at volume 0 would stay silent, so bring the volume back too.
        // The store updates synchronously, so the preview plays at the new level.
        void update(
            preferences.volume === 0
                ? { mute: false, volume: 50 }
                : { mute: false },
        );
        void previewSound('correctOther');
    };

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label={label}
                    onClick={toggle}
                    className={className}
                >
                    <Emoji>{muted ? '🔇' : '🔊'}</Emoji>
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}
