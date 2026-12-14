const AVATAR_EMOJIS = [
    '🦊',
    '🐸',
    '🐙',
    '🦄',
    '🐼',
    '🐯',
    '🐨',
    '🐵',
    '🦉',
    '🐧',
    '🦁',
    '🐰',
    '🐻',
    '🐷',
    '🐢',
    '🦖',
    '🐝',
    '🦋',
    '🐳',
    '🦩',
    '🐹',
    '🦦',
    '🐲',
    '👾',
];

// Pale washes of the palette hues, light enough to read in both themes.
const AVATAR_COLORS = [
    '#FFEBB0',
    '#CFE6FA',
    '#E4DAF3',
    '#D9EACD',
    '#FCDDB5',
    '#F8CDD3',
];

export type Tone =
    | 'sun'
    | 'sky'
    | 'grape'
    | 'clover'
    | 'tangerine'
    | 'cherry'
    | 'neutral';

/** Light tint behind an emoji or a block of content. */
export const TONE_WASH: Record<Tone, string> = {
    sun: 'bg-sun/25',
    sky: 'bg-sky/20',
    grape: 'bg-grape/25',
    clover: 'bg-clover/25',
    tangerine: 'bg-tangerine/20',
    cherry: 'bg-cherry/15',
    neutral: 'bg-muted',
};

/** Solid fill; every hue reads with ink text except cherry. */
export const TONE_FILL: Record<Tone, string> = {
    sun: 'bg-sun text-ink',
    sky: 'bg-sky text-ink',
    grape: 'bg-grape text-ink',
    clover: 'bg-clover text-ink',
    tangerine: 'bg-tangerine text-ink',
    cherry: 'bg-cherry text-white',
    neutral: 'bg-muted text-foreground',
};

// Cherry is left out: red already means "time is running out".
const ROUND_TONES: Tone[] = ['sun', 'sky', 'grape', 'clover', 'tangerine'];

/** A stable hue for anything with an id, such as a room card. */
export const toneFor = (id: string): Tone =>
    ROUND_TONES[hash(id) % ROUND_TONES.length];

/** Each round (1-based) gets its own hue. */
export const roundTone = (round: number): Tone =>
    ROUND_TONES[(Math.max(round, 1) - 1) % ROUND_TONES.length];

export const CELEBRATION_EMOJIS = [
    '🎉',
    '✨',
    '🥳',
    '⭐',
    '💥',
    '🎊',
    '😆',
    '💯',
];
export const ARTIST_EMOJIS = ['🎨', '✨', '🖌️', '⭐'];
export const PODIUM_MEDALS = ['🥇', '🥈', '🥉'];

const hash = (value: string): number => {
    let h = 0;
    for (let i = 0; i < value.length; i++) {
        h = (h * 31 + value.charCodeAt(i)) | 0;
    }
    return Math.abs(h);
};

/** Stable emoji + background colour for a player, derived from their id. */
export const avatarFor = (id: string): { emoji: string; color: string } => {
    const h = hash(id);
    return {
        emoji: AVATAR_EMOJIS[h % AVATAR_EMOJIS.length],
        color: AVATAR_COLORS[
            Math.floor(h / AVATAR_EMOJIS.length) % AVATAR_COLORS.length
        ],
    };
};

/**
 * Splits a hint or term into words of letters. Server hints separate letters
 * with one space and words with three ("n _ _   o w l").
 */
export const hintWords = (hint: string): string[][] =>
    hint
        .trim()
        .split(/ {2,}/)
        .filter((word) => word.length > 0)
        .map((word) => word.split(' ').filter((char) => char.length > 0));

export const termWords = (term: string): string[][] =>
    term
        .trim()
        .split(/\s+/)
        .filter((word) => word.length > 0)
        .map((word) => [...word]);

/** The same blank-per-letter hint the server sends before any reveal. */
export const blankHint = (term: string): string =>
    termWords(term)
        .map((word) => word.map(() => '_').join(' '))
        .join('   ');

/** Hint with the first `revealed` letters shown, matching the server's BuildsHint. */
export const revealHint = (term: string, revealed: number): string => {
    let index = 0;
    return termWords(term)
        .map((word) =>
            word.map((char) => (index++ < revealed ? char : '_')).join(' '),
        )
        .join('   ');
};
