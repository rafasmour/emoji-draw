import { edit as editPreferences } from '@/actions/App/Http/Controllers/Settings/PreferencesController';
import { Emoji } from '@/components/emoji/emoji-icon';
import HeadingSmall from '@/components/heading-small';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { useSoundPreferences } from '@/hooks/use-sound-preferences';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { previewSound } from '@/lib/sound';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';
import { useEffect, useRef } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Preferences',
        href: editPreferences().url,
    },
];

const SAVE_DELAY_MS = 400;

export default function Preferences() {
    const { preferences, update } = useSoundPreferences();
    const saveTimer = useRef<ReturnType<typeof setTimeout>>(undefined);

    useEffect(() => () => clearTimeout(saveTimer.current), []);

    // Apply while dragging, save once the slider settles.
    const changeVolume = (volume: number) => {
        void update({ volume }, { save: false });
        clearTimeout(saveTimer.current);
        saveTimer.current = setTimeout(() => {
            void update({ volume });
            void previewSound('correctOther');
        }, SAVE_DELAY_MS);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Preferences" />
            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Sound"
                        description="Sound effects for new turns, correct guesses and the last seconds of a turn"
                        emoji="🔊"
                        tone="sky"
                    />

                    <div className="grid max-w-md gap-2">
                        <Label htmlFor="volume">Volume</Label>
                        <div className="flex items-center gap-3">
                            <Emoji>🔈</Emoji>
                            <input
                                id="volume"
                                type="range"
                                min={0}
                                max={100}
                                step={5}
                                value={preferences.volume}
                                disabled={preferences.mute}
                                onChange={(event) =>
                                    changeVolume(Number(event.target.value))
                                }
                                className="h-8 w-full touch-manipulation accent-[var(--sky)] disabled:opacity-50"
                            />
                            <Emoji>🔊</Emoji>
                            <output
                                htmlFor="volume"
                                className="w-11 text-right font-mono text-sm font-semibold tabular-nums"
                            >
                                {preferences.volume}%
                            </output>
                        </div>
                    </div>

                    <div className="flex items-center gap-3">
                        <Checkbox
                            id="mute"
                            checked={preferences.mute}
                            onCheckedChange={(checked) =>
                                void update({ mute: checked === true })
                            }
                        />
                        <Label htmlFor="mute">
                            <Emoji>🔇</Emoji> Mute all game sounds
                        </Label>
                    </div>

                    <Button
                        type="button"
                        variant="outline"
                        disabled={preferences.mute || preferences.volume === 0}
                        onClick={() => void previewSound('correctMine')}
                    >
                        <Emoji>▶️</Emoji>
                        Test sound
                    </Button>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
