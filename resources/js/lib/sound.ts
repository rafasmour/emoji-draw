/**
 * Game sound effects, synthesized with the Web Audio API so there are no
 * audio files to ship or license. Each sound is a few oscillator notes
 * shaped by a short volume envelope.
 *
 * Browsers only let audio start after a user gesture, so the AudioContext is
 * created on the first click or key press and sounds before that are skipped.
 */

export interface SoundPreferences {
    /** 0-100 */
    volume: number;
    mute: boolean;
}

export type SoundName =
    | 'roundStart'
    | 'introTick'
    | 'go'
    | 'tick'
    | 'tickUrgent'
    | 'correctMine'
    | 'correctOther'
    | 'correctArtist'
    | 'gameOver'
    | 'join';

// ---------------------------------------------------------------------------
// Preferences store, shared by the toggle, the settings page and the engine.

let preferences: SoundPreferences = { volume: 100, mute: false };
let hydrated = false;
const listeners = new Set<() => void>();

export const soundPreferences = {
    get: (): SoundPreferences => preferences,
    isHydrated: () => hydrated,
    set(next: Partial<SoundPreferences>) {
        preferences = { ...preferences, ...next };
        hydrated = true;
        applyVolume();
        listeners.forEach((listener) => listener());
    },
    /** Seed from the server's shared prop once; later changes stay client-side. */
    hydrate(initial: SoundPreferences | undefined) {
        if (hydrated || !initial) return;
        soundPreferences.set(initial);
    },
    subscribe(listener: () => void) {
        listeners.add(listener);
        return () => {
            listeners.delete(listener);
        };
    },
};

// ---------------------------------------------------------------------------
// Audio graph

let context: AudioContext | null = null;
let master: GainNode | null = null;

const masterLevel = () =>
    preferences.mute ? 0 : Math.pow(preferences.volume / 100, 2) * 0.8;

function applyVolume() {
    if (!context || !master) return;
    master.gain.setTargetAtTime(masterLevel(), context.currentTime, 0.015);
}

/** Create or resume the AudioContext. Call from a user gesture. */
export function unlockAudio(): Promise<void> {
    if (typeof window === 'undefined') return Promise.resolve();

    if (!context) {
        const Context =
            window.AudioContext ??
            (window as unknown as { webkitAudioContext?: typeof AudioContext })
                .webkitAudioContext;
        if (!Context) return Promise.resolve();

        context = new Context();
        master = context.createGain();
        master.gain.value = masterLevel();
        master.connect(context.destination);
    }

    return context.state === 'suspended'
        ? context.resume().catch(() => undefined)
        : Promise.resolve();
}

if (typeof window !== 'undefined') {
    const unlock = () => {
        void unlockAudio().then(() => {
            if (context?.state !== 'running') return;
            window.removeEventListener('pointerdown', unlock, true);
            window.removeEventListener('keydown', unlock, true);
        });
    };
    window.addEventListener('pointerdown', unlock, true);
    window.addEventListener('keydown', unlock, true);
}

interface Note {
    /** Hz */
    freq: number;
    /** Slide to this pitch over the note. */
    to?: number;
    /** Seconds after the sound starts. */
    at?: number;
    /** Seconds */
    length: number;
    type?: OscillatorType;
    /** Peak gain before the master volume. */
    peak?: number;
    attack?: number;
}

function playNotes(notes: Note[]) {
    if (!context || !master || context.state !== 'running') return;
    if (masterLevel() === 0) return;

    const now = context.currentTime + 0.01;
    for (const note of notes) {
        const start = now + (note.at ?? 0);
        const end = start + note.length;
        const attack = note.attack ?? 0.008;

        const oscillator = context.createOscillator();
        oscillator.type = note.type ?? 'sine';
        oscillator.frequency.setValueAtTime(note.freq, start);
        if (note.to) {
            oscillator.frequency.exponentialRampToValueAtTime(note.to, end);
        }

        const envelope = context.createGain();
        envelope.gain.setValueAtTime(0.0001, start);
        envelope.gain.exponentialRampToValueAtTime(
            note.peak ?? 0.25,
            start + attack,
        );
        envelope.gain.exponentialRampToValueAtTime(0.0001, end);

        oscillator.connect(envelope).connect(master);
        oscillator.start(start);
        oscillator.stop(end + 0.02);
    }
}

// Equal-tempered pitches used below.
const C5 = 523.25;
const E5 = 659.25;
const G5 = 783.99;
const B5 = 987.77;
const C6 = 1046.5;
const E6 = 1318.51;
const G6 = 1567.98;

const SOUNDS: Record<SoundName, Note[]> = {
    // Rising three-note arpeggio: a new turn begins.
    roundStart: [
        { freq: C5, at: 0, length: 0.14, type: 'triangle', peak: 0.22 },
        { freq: E5, at: 0.09, length: 0.14, type: 'triangle', peak: 0.22 },
        { freq: G5, at: 0.18, length: 0.3, type: 'triangle', peak: 0.24 },
    ],
    // Soft woodblock click for each second of the get-ready intro.
    introTick: [{ freq: 1400, to: 900, length: 0.06, peak: 0.12 }],
    // Drawing and guessing open.
    go: [
        { freq: G5, length: 0.1, type: 'square', peak: 0.07 },
        { freq: C6, at: 0.08, length: 0.22, type: 'square', peak: 0.07 },
    ],
    // Last 10 seconds of a turn.
    tick: [{ freq: 1000, length: 0.035, type: 'square', peak: 0.04 }],
    tickUrgent: [{ freq: 1500, length: 0.05, type: 'square', peak: 0.06 }],
    // You guessed it: a bright two-note chime.
    correctMine: [
        { freq: E6, length: 0.18, peak: 0.28 },
        { freq: B5 * 2, at: 0.1, length: 0.45, peak: 0.28 },
        { freq: E6 * 2, at: 0.1, length: 0.3, type: 'triangle', peak: 0.05 },
    ],
    // Someone else guessed it: a quiet pop.
    correctOther: [{ freq: 660, to: 990, length: 0.12, peak: 0.14 }],
    // Someone guessed your drawing: a coin.
    correctArtist: [
        { freq: B5, length: 0.08, type: 'square', peak: 0.08 },
        { freq: E6, at: 0.07, length: 0.35, type: 'square', peak: 0.08 },
    ],
    // Game over fanfare.
    gameOver: [
        { freq: C5, at: 0, length: 0.16, type: 'triangle', peak: 0.22 },
        { freq: E5, at: 0.14, length: 0.16, type: 'triangle', peak: 0.22 },
        { freq: G5, at: 0.28, length: 0.16, type: 'triangle', peak: 0.22 },
        { freq: C6, at: 0.42, length: 0.7, type: 'triangle', peak: 0.26 },
        { freq: E6, at: 0.42, length: 0.7, peak: 0.1 },
        { freq: G6, at: 0.42, length: 0.7, peak: 0.06 },
    ],
    // A player joined: an upward bloop.
    join: [{ freq: 440, to: 880, length: 0.16, peak: 0.16 }],
};

export function playSound(name: SoundName) {
    playNotes(SOUNDS[name]);
}

/** Play a sound from a click handler, unlocking audio first if needed. */
export async function previewSound(name: SoundName) {
    await unlockAudio();
    playSound(name);
}
