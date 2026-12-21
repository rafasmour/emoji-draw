# Term dataset credits

`terms.en.json` holds 1,656 English phrases for the game. The list is our own selection: every phrase was screened
by hand for the rubric in `docs/research/term-sources.md` (2–4 words, drawable with emoji, family-friendly, plain
letters). Single words, short phrases and idioms are not copyrightable, but where a phrase was taken from a public
dataset we credit it below. Phrases were lowercased and stripped of punctuation; some were reworded.

| Source | Licence | Phrases | How it was used |
|---|---|---:|---|
| Our own (invented mash-ups and common knowledge) | MIT (this repository) | 1,097 | 434 of them are creative mash-ups such as "dragon at the dentist" |
| Previous inline `TermSeeder` list | MIT (this repository) | 87 | Kept, except the single words ("sunburn", "starfish", "bookworm") |
| [Pandaqi pq-words](https://github.com/Pandaqi/pq-words) | MIT, Copyright (c) 2023 Pandaqi | 77 | Nouns from the core/easy word lists |
| [Wiktionary](https://en.wiktionary.org/) (Category: English idioms, similes, proverbs) | CC BY-SA 4.0 / GFDL | 220 | Page titles only (no definitions), as an idiom pool and commonness check |
| [Google Quick, Draw! dataset](https://github.com/googlecreativelab/quickdraw-dataset) | CC BY 4.0 | 25 | Category names |
| Kinetics-700 action classes ([label map](https://github.com/open-mmlab/mmaction2/blob/main/tools/data/kinetics/label_map_k700.txt)) | CC BY 4.0 | 71 | Action labels, often reworded ("blowing out candles") |
| [dariusk/corpora](https://github.com/dariusk/corpora) | CC0 1.0 | 45 | Foods, objects, monsters, occupations, compound words |
| [Emojibase](https://github.com/milesj/emojibase) / [Unicode CLDR](https://cldr.unicode.org/) annotations | MIT / Unicode License v3 | 34 | Emoji names and keywords; also the "can it be drawn with emoji" vocabulary |

Attribution:

- Quick, Draw! category names: "This data made available by Google, Inc. under the Creative Commons Attribution 4.0
  International license." https://creativecommons.org/licenses/by/4.0/
- Kinetics-700 action classes: the Kinetics dataset (Kay et al., "The Kinetics Human Action Video Dataset",
  arXiv:1705.06950), annotations by Google Inc. under CC BY 4.0. https://creativecommons.org/licenses/by/4.0/
- Wiktionary page titles: Wiktionary contributors, CC BY-SA 4.0. https://creativecommons.org/licenses/by-sa/4.0/
- pq-words: Copyright (c) 2023 Pandaqi, released under the MIT License.
- Emojibase data: Copyright (c) Miles Johnson, MIT License; emoji names derive from Unicode CLDR, Copyright © Unicode,
  Inc., Unicode License v3.

Used only at build time and not shipped: the [LDNOOBW](https://github.com/LDNOOBW/List-of-Dirty-Naughty-Obscene-and-Otherwise-Bad-Words)
English list (CC BY 4.0) and the Wiktionary vulgarity/offensive-term categories, as blocklists. Kaggle idiom lists were
used only to check how common an idiom is. Drawphone and scribble.rs word lists were inspiration only; nothing was
copied from them.

## Phrases by source

Phrases not listed here are our own or come from the previous seeder.

### quickdraw (25)

alarm clock, birthday cake, diving board, eiffel tower, fire hydrant, flip flops, flying saucer, frying pan, great
wall of china, hot air balloon, hot dog, house plant, light bulb, palm tree, paper clip, police car, remote control,
roller coaster, school bus, sea turtle, sleeping bag, stop sign, traffic light, washing machine, water slide

### kinetics (71)

arm wrestling, blowing bubbles, blowing out candles, bouncy castle, brushing teeth, building a sandcastle, building a
snowman, bungee jumping, carving pumpkins, chopping wood, cliff diving, climbing a tree, crowd surfing, dog sledding,
doing laundry, farmer on a tractor, feeding the ducks, flipping pancakes, flying a kite, garbage collector, getting a
haircut, grandma knitting, high five, high jump, hula hoop, ice sculptor, ice skating, javelin throw, jumping jacks,
jumping on the bed, long jump, making the bed, milking a cow, mowing the lawn, news reporter, opening presents,
packing a suitcase, panning for gold, penalty kick, pillow fight, pinball machine, planting a tree, pole vault,
popping balloons, push ups, riding a camel, roasting marshmallows, robot dance, rock climbing, rock paper scissors,
roller skating, scuba diver, scuba diving, shadow puppets, shot put, shoveling snow, ski jump, skipping stones,
street musician, tai chi, teenager texting, tightrope walker, tightrope walking, toddler tantrum, traffic cop, tug of
war, tying shoelaces, waiting in line, washing dishes, water skiing, watering plants

### wiktionary (220)

ace up your sleeve, all ears, an apple a day, ants in your pants, apple of my eye, arm and a leg, around the clock,
back to square one, bad apple, bad hair day, ball in your court, beat around the bush, beauty sleep, behind the
scenes, better late than never, big cheese, bigger fish to fry, birds of a feather, black sheep, blind as a bat,
blink of an eye, brain surgeon, break a leg, break the bank, break the ice, breath of fresh air, bring home the
bacon, broken record, bucket list, bundle of joy, buried treasure, burn bridges, burn the midnight oil, bury the
hatchet, busy as a bee, butterflies in your stomach, calm before the storm, can of worms, cart before the horse, cat
got your tongue, cherry on top, chicken out, class clown, clean as a whistle, cool as a cucumber, count your
chickens, crocodile tears, crying over spilled milk, crystal clear, dark horse, dog tired, down to earth, drama
queen, drop the ball, ducks in a row, eager beaver, eagle eye, easy as pie, eat like a horse, edge of your seat, eggs
in one basket, evil twin, face the music, fair weather friend, finders keepers, fingers crossed, fit as a fiddle, fly
on the wall, food for thought, foot in the door, free as a bird, fresh as a daisy, funny bone, get the ball rolling,
glass half full, go bananas, go the extra mile, go with the flow, good as gold, grain of salt, grass is always
greener, green light, green with envy, hanging by a thread, happily ever after, happy as a clam, head in the sand,
head over heels, heart of gold, heart on your sleeve, hit rock bottom, hit the jackpot, hit the road, home sweet
home, hot potato, house of cards, icing on the cake, if the shoe fits, in a nutshell, in a pickle, in the doghouse,
in the same boat, in the spotlight, jack of all trades, jump for joy, jump on the bandwagon, king of the hill, kiss
and make up, knock on wood, knock your socks off, last straw, laugh your head off, leave no stone unturned, lend a
hand, let sleeping dogs lie, let your hair down, life gives you lemons, life of the party, light as a feather, light
bulb moment, like clockwork, look before you leap, love at first sight, low hanging fruit, money talks, moth to a
flame, music to my ears, my cup of tea, needle in a haystack, no pain no gain, no place like home, off the hook, on
cloud nine, on pins and needles, on the back burner, on the fence, on thin ice, one hit wonder, one man band,
opposites attract, out like a light, out of the blue, out of this world, over the moon, packed like sardines, pain in
the neck, paint the town red, party animal, pat on the back, peas in a pod, penny for your thoughts, piece of cake,
play second fiddle, playing with fire, pop the question, proud as a peacock, pulling my leg, quiet as a mouse, rain
or shine, raise the roof, rat race, reach for the stars, red herring, reinvent the wheel, ring a bell, rise and
shine, rock the boat, rocket scientist, rose colored glasses, save the day, saved by the bell, say cheese, see eye to
eye, set in stone, sick as a dog, silence is golden, silver lining, silver spoon, sitting duck, skeletons in the
closet, sky is the limit, slow and steady, sly as a fox, smell a rat, snowball effect, sour grapes, steal the show,
stick your neck out, strong as an ox, stubborn as a mule, sweet dreams, talk to the hand, test the waters, thank your
lucky stars, thinking cap, third wheel, through the grapevine, throw in the towel, thumbs up, tie the knot, time
flies, time is money, tip of the iceberg, too many cooks, toot your own horn, top dog, tough as nails, two left feet,
ugly duckling, under the weather, up in the air, walking on eggshells, walls have ears, watched pot never boils,
water under the bridge, when pigs fly, white lie, world is your oyster, x marks the spot, you snooze you lose

### pqwords (77)

air guitar, amusement park, balloon animal, banana peel, barn owl, beach volleyball, bed bug, bird bath, birds nest,
bow tie, bubble bath, bumper cars, bunk bed, bus driver, candy cane, chicken coop, comic book, construction site,
cookie jar, corn on the cob, cotton candy, credit card, electric eel, elevator music, fashion designer, flea market,
flower girl, flying squirrel, food chain, french fries, fried chicken, full moon, game over, gingerbread man, great
white shark, guinea pig, hair dryer, haunted house, hide and seek, ice cream cone, ice cream truck, ice rink, living
room, log cabin, lucky coin, mashed potatoes, mini golf, monarch butterfly, onion rings, petting zoo, ping pong,
prairie dog, punching bag, puppet show, queen bee, rock concert, rocking horse, rotten egg, rubber duck, shopping
cart, slam dunk, standing ovation, sweet potato, swimming pool, tea party, teddy bear, theme park, time machine,
toilet paper, top hat, trash can, treasure map, tree frog, vacuum cleaner, wedding cake, whipped cream, woolly
mammoth

### corpora (45)

air hockey, apple pie, bacon and eggs, baked potato, ball of yarn, bread and butter, chili pepper, cinnamon roll,
coffee mug, coral reef, cowboy hat, crossing guard, flight attendant, french toast, fruit salad, glass of milk, grand
piano, grizzly bear, hot sauce, hot springs, jigsaw puzzle, locker room, lotus flower, magnifying glass, maple syrup,
marching band, mountain goat, orange juice, parking lot, partly cloudy, personal trainer, pumpkin pie, roast turkey,
salt and pepper, scrambled eggs, sea breeze, sea lion, security guard, sewing machine, sumo wrestling, throne room,
tomato soup, tour guide, water polo, weather vane

### emojibase (34)

baby chick, bento box, black cat, bubble tea, bus stop, cherry blossom, chocolate bar, construction worker, crescent
moon, crystal ball, desert island, empty nest, ferris wheel, fire extinguisher, fortune cookie, four leaf clover,
guide dog, love letter, low battery, magic wand, maple leaf, mount fuji, police officer, post office, rice ball,
santa claus, statue of liberty, takeout box, train station, treasure chest, tropical fish, video game, wilted flower,
yoga teacher
