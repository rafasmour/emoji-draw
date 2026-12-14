import { router } from '@inertiajs/react';
import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

const ROOM_ADJECTIVES = [
    'Sneaky',
    'Cosmic',
    'Sleepy',
    'Fuzzy',
    'Spicy',
    'Jolly',
    'Wobbly',
    'Sparkly',
    'Grumpy',
    'Bouncy',
    'Shiny',
    'Sassy',
    'Breezy',
    'Cheeky',
    'Dizzy',
    'Lucky',
];
const ROOM_NOUNS = [
    'Owls',
    'Tacos',
    'Pandas',
    'Rockets',
    'Pickles',
    'Penguins',
    'Donuts',
    'Llamas',
    'Cactus',
    'Unicorns',
    'Noodles',
    'Ghosts',
    'Bananas',
    'Robots',
    'Otters',
    'Comets',
];

const pick = <T>(items: T[]): T =>
    items[Math.floor(Math.random() * items.length)];

/** A friendly, probably-unique room name like "Sneaky Owls 42". */
export const generateRoomName = (): string =>
    `${pick(ROOM_ADJECTIVES)} ${pick(ROOM_NOUNS)} ${Math.floor(Math.random() * 90) + 10}`;

export const createRoom = async (options: { onFinish?: () => void } = {}) => {
    router.post(
        '/room/create',
        { name: generateRoomName() },
        { onFinish: options.onFinish },
    );
};
