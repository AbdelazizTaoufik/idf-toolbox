// Regenerates the 8 static default-profile-picture presets served from
// public/images/avatars/preset-{id}.svg. Run with `npm run generate:avatars`.
// Uses the open-source DiceBear "avataaars" style purely as a one-off asset
// generator - the library itself is not part of the shipped app.
import { createAvatar } from '@dicebear/core';
import { avataaars } from '@dicebear/collection';
import { mkdirSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const outDir = fileURLToPath(new URL('../public/images/avatars', import.meta.url));
mkdirSync(outDir, { recursive: true });

const BASE = {
    seed: 'idf-toolbox',
    base: ['default'],
    skinColor: ['edb98a'],
    hairColor: ['4a312c'],
    facialHairColor: ['4a312c'],
    clothing: ['shirtCrewNeck'],
    clothesColor: ['3c4f5c'],
    eyebrows: ['defaultNatural'],
    eyes: ['default'],
    mouth: ['smile'],
    top: ['shortFlat'],
    topProbability: 100,
    facialHairProbability: 0,
    accessoriesProbability: 0,
};

const PRESETS = [
    { id: 1, label: 'Standard', backgroundColor: ['b6e3f4'] },
    { id: 2, label: 'Kopftuch', backgroundColor: ['c0aede'], top: ['hijab'], hatColor: ['724133'] },
    { id: 3, label: 'Vollbart', backgroundColor: ['ffd5dc'], facialHair: ['beardMedium'], facialHairProbability: 100 },
    { id: 4, label: 'Schnurrbart', backgroundColor: ['c9f2c9'], facialHair: ['moustacheMagnum'], facialHairProbability: 100 },
    { id: 5, label: 'Dreitagebart', backgroundColor: ['ffdfbf'], facialHair: ['beardLight'], facialHairProbability: 100, clothesColor: ['ffffff'], skinColor: ['d08b5b'], accessories: ['round'], accessoriesColor: ['262e33'], accessoriesProbability: 100 },
    { id: 6, label: 'Brille', backgroundColor: ['d0f0f7'], accessories: ['prescription02'], accessoriesColor: ['262e33'], accessoriesProbability: 100 },
    { id: 7, label: 'Sonnenbrille', backgroundColor: ['fff4ba'], accessories: ['sunglasses'], accessoriesColor: ['262e33'], accessoriesProbability: 100 },
    { id: 8, label: 'Neutral', backgroundColor: ['e0e0e0'], eyes: ['squint'], mouth: ['serious'] },
];

for (const { id, label, ...overrides } of PRESETS) {
    const avatar = createAvatar(avataaars, { ...BASE, ...overrides });
    const svg = avatar.toString();
    writeFileSync(path.join(outDir, `preset-${id}.svg`), svg);
    console.log(`preset-${id}.svg (${label})`);
}
