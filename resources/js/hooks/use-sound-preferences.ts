import { type SoundPreferences, soundPreferences } from '@/lib/sound';
import { updatePreferences } from '@/requests/preferences';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useSyncExternalStore } from 'react';

/**
 * The player's volume and mute setting. Seeded from the shared `preferences`
 * prop, updated optimistically and saved to the server.
 */
export function useSoundPreferences() {
    const shared = usePage<SharedData>().props.preferences;

    useEffect(() => soundPreferences.hydrate(shared), [shared]);

    const preferences = useSyncExternalStore(
        soundPreferences.subscribe,
        () => (soundPreferences.isHydrated() ? soundPreferences.get() : shared),
        () => shared,
    );

    /** Apply right away; `save: false` skips the request (e.g. mid-drag). */
    const update = useCallback(
        async (
            next: Partial<SoundPreferences>,
            { save = true }: { save?: boolean } = {},
        ) => {
            soundPreferences.hydrate(shared);
            const previous = soundPreferences.get();
            soundPreferences.set(next);

            if (save && !(await updatePreferences(next))) {
                soundPreferences.set(previous);
            }
        },
        [shared],
    );

    return { preferences, update };
}
