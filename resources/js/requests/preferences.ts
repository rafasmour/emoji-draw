import { update } from '@/actions/App/Http/Controllers/Settings/PreferencesController';
import { type SoundPreferences } from '@/lib/sound';
import axios from 'axios';
import { toast } from 'react-toastify';

const api = axios.create({
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json' },
});

export const updatePreferences = async (
    preferences: Partial<SoundPreferences>,
): Promise<SoundPreferences | null> => {
    try {
        const res = await api.patch(update().url, preferences);
        return res.data.preferences;
    } catch (error) {
        toast.error(
            (axios.isAxiosError(error) && error.response?.data?.message) ||
                "Couldn't save your sound settings.",
        );
        return null;
    }
};
