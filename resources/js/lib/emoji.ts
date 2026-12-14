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

const AVATAR_COLORS = [
    '#FFE08A',
    '#BFD3FF',
    '#B8F0CF',
    '#FFC6D3',
    '#E2CCFF',
    '#FFD3B0',
    '#C4EEF5',
    '#F4F0A8',
];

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
