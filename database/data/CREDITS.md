# Term dataset credits

`terms.en.json` holds 2,188 English phrases for the game. The list is our own selection: every phrase was screened
by hand for the rubric in `docs/research/term-sources.md` (1–4 words, drawable with emoji, family-friendly, plain
letters). Single words, short phrases and idioms are not copyrightable, but where a phrase was taken from a public
dataset we credit it below. Phrases were lowercased and stripped of punctuation; some were reworded.

| Source | Licence | Phrases | How it was used |
|---|---|---:|---|
| Our own (invented mash-ups and common knowledge) | MIT (this repository) | 1,168 | 434 of them are creative mash-ups such as "dragon at the dentist" |
| Previous inline `TermSeeder` list | MIT (this repository) | 100 | Kept; a few respelled (e.g. "sun burn" → "sunburn") |
| [Pandaqi pq-words](https://github.com/Pandaqi/pq-words) | MIT, Copyright (c) 2023 Pandaqi | 261 | Nouns from the core/easy word lists |
| [Wiktionary](https://en.wiktionary.org/) (Category: English idioms, similes, proverbs) | CC BY-SA 4.0 / GFDL | 222 | Page titles only (no definitions), as an idiom pool and commonness check |
| [Google Quick, Draw! dataset](https://github.com/googlecreativelab/quickdraw-dataset) | CC BY 4.0 | 144 | Category names |
| Kinetics-700 action classes ([label map](https://github.com/open-mmlab/mmaction2/blob/main/tools/data/kinetics/label_map_k700.txt)) | CC BY 4.0 | 114 | Action labels, often reworded ("blowing out candles") |
| [dariusk/corpora](https://github.com/dariusk/corpora) | CC0 1.0 | 110 | Foods, objects, monsters, occupations, compound words |
| [Emojibase](https://github.com/milesj/emojibase) / [Unicode CLDR](https://cldr.unicode.org/) annotations | MIT / Unicode License v3 | 69 | Emoji names and keywords; also the "can it be drawn with emoji" vocabulary |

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

### quickdraw (144)

airplane, alarm clock, ambulance, apple, backpack, banana, barn, bathtub, beach, bicycle, birthday cake, book, bridge,
broccoli, broom, bucket, butterfly, cactus, cake, camel, camera, camouflage, campfire, candle, car, carrot, castle,
cat, compass, cookie, cow, crayon, crocodile, crown, diving board, dog, dolphin, donut, dragon, duck, eiffel tower,
elephant, envelope, fire hydrant, fireplace, flamingo, flashlight, flip flops, flying saucer, frog, frying pan,
garden, giraffe, grapes, great wall of china, hamburger, hammer, headphones, hedgehog, helicopter, horse, hospital,
hot air balloon, hot dog, hourglass, house plant, hurricane, kangaroo, key, ladder, lantern, laptop, light bulb,
lighthouse, lipstick, lobster, lollipop, mailbox, mermaid, microphone, monkey, mosquito, mountain, mouse, mushroom,
ocean, octopus, owl, paintbrush, palm tree, paper clip, parrot, passport, pencil, penguin, pig, pineapple, police car,
pond, popsicle, potato, rabbit, raccoon, rainbow, remote control, river, roller coaster, sailboat, school bus,
scissors, scorpion, screwdriver, sea turtle, shark, sheep, skyscraper, sleeping bag, snail, snowflake, snowman,
squirrel, steak, stop sign, strawberry, suitcase, swan, teapot, television, tent, tiger, toaster, toothbrush, tornado,
traffic light, train, trumpet, umbrella, violin, washing machine, water slide, watermelon, windmill, yoga, zebra

### kinetics (114)

aerobics, archery, arm wrestling, barbecue, blowing bubbles, blowing out candles, bouncy castle, brushing teeth,
building a sandcastle, building a snowman, bungee jumping, cartwheel, carving pumpkins, cheerleading, chopping wood,
clapping, cliff diving, climbing a tree, crowd surfing, crying, curling, dodgeball, dog sledding, doing laundry,
farmer on a tractor, feeding the ducks, flipping pancakes, flying a kite, garbage collector, getting a haircut,
grandma knitting, handstand, high five, high jump, hopscotch, hoverboard, hugging, hula hoop, hurdles, ice sculptor,
ice skating, ironing, javelin throw, juggler, juggling, jumping jacks, jumping on the bed, karaoke, kayaking,
knitting, laughing, long jump, making the bed, milking a cow, mowing the lawn, news reporter, opening presents,
packing a suitcase, panning for gold, paragliding, penalty kick, pillow fight, pinball machine, planting a tree, pole
vault, popping balloons, pottery, push ups, riding a camel, roasting marshmallows, robot dance, rock climbing, rock
paper scissors, roller skating, sailing, scuba diver, scuba diving, sewing, shadow puppets, shot put, shoveling snow,
singing, skateboarding, ski jump, skipping stones, skydiving, sleeping, sneezing, snorkeling, snowboarding, street
musician, surfing, sweeping, tai chi, teenager texting, texting, tickling, tightrope walker, tightrope walking,
toddler tantrum, traffic cop, tug of war, tying shoelaces, vacuuming, waiting in line, washing dishes, water skiing,
watering plants, waving, whistling, windsurfing, winking, writing, yawning

### wiktionary (222)

ace up your sleeve, all ears, an apple a day, ants in your pants, apple of my eye, arm and a leg, around the clock,
back to square one, bad apple, bad hair day, ball in your court, beat around the bush, beauty sleep, behind the
scenes, better late than never, big cheese, bigger fish to fry, birds of a feather, black sheep, blind as a bat, blink
of an eye, brain surgeon, break a leg, break the bank, break the ice, breath of fresh air, bring home the bacon,
broken record, bucket list, bundle of joy, buried treasure, burn bridges, burn the midnight oil, bury the hatchet,
busy as a bee, butterfingers, butterflies in your stomach, calm before the storm, can of worms, cart before the horse,
cat got your tongue, cherry on top, chicken out, class clown, clean as a whistle, cool as a cucumber, count your
chickens, crocodile tears, crying over spilled milk, crystal clear, dark horse, dog tired, down to earth, drama queen,
drop the ball, ducks in a row, eager beaver, eagle eye, easy as pie, eat like a horse, edge of your seat, eggs in one
basket, evil twin, face the music, fair weather friend, finders keepers, fingers crossed, fit as a fiddle, fly on the
wall, food for thought, foot in the door, free as a bird, fresh as a daisy, funny bone, get the ball rolling, glass
half full, go bananas, go the extra mile, go with the flow, good as gold, grain of salt, grass is always greener,
green light, green with envy, hanging by a thread, happily ever after, happy as a clam, head in the sand, head over
heels, heart of gold, heart on your sleeve, hit rock bottom, hit the jackpot, hit the road, home sweet home, hot
potato, hothead, house of cards, icing on the cake, if the shoe fits, in a nutshell, in a pickle, in the doghouse, in
the same boat, in the spotlight, jack of all trades, jump for joy, jump on the bandwagon, king of the hill, kiss and
make up, knock on wood, knock your socks off, last straw, laugh your head off, leave no stone unturned, lend a hand,
let sleeping dogs lie, let your hair down, life gives you lemons, life of the party, light as a feather, light bulb
moment, like clockwork, look before you leap, love at first sight, low hanging fruit, money talks, moth to a flame,
music to my ears, my cup of tea, needle in a haystack, no pain no gain, no place like home, off the hook, on cloud
nine, on pins and needles, on the back burner, on the fence, on thin ice, one hit wonder, one man band, opposites
attract, out like a light, out of the blue, out of this world, over the moon, packed like sardines, pain in the neck,
paint the town red, party animal, pat on the back, peas in a pod, penny for your thoughts, piece of cake, play second
fiddle, playing with fire, pop the question, proud as a peacock, pulling my leg, quiet as a mouse, rain or shine,
raise the roof, rat race, reach for the stars, red herring, reinvent the wheel, ring a bell, rise and shine, rock the
boat, rocket scientist, rose colored glasses, save the day, saved by the bell, say cheese, see eye to eye, set in
stone, sick as a dog, silence is golden, silver lining, silver spoon, sitting duck, skeletons in the closet, sky is
the limit, slow and steady, sly as a fox, smell a rat, snowball effect, sour grapes, steal the show, stick your neck
out, strong as an ox, stubborn as a mule, sweet dreams, talk to the hand, test the waters, thank your lucky stars,
thinking cap, third wheel, through the grapevine, throw in the towel, thumbs up, tie the knot, time flies, time is
money, tip of the iceberg, too many cooks, toot your own horn, top dog, tough as nails, two left feet, ugly duckling,
under the weather, up in the air, walking on eggshells, walls have ears, watched pot never boils, water under the
bridge, when pigs fly, white lie, world is your oyster, x marks the spot, you snooze you lose

### pqwords (261)

acorn, acrobat, air guitar, airport, amusement park, anchor, anteater, anthill, attic, autumn, avalanche, avocado,
babysitter, badminton, baker, bakery, ballerina, balloon animal, bamboo, banana peel, bank, barber, barn owl,
baseball, basketball, bathroom, battery, beach volleyball, bed bug, bedroom, beehive, bird bath, birdhouse, birds
nest, bobsled, bow tie, bowling, bubble bath, bulldog, bumblebee, bumper cars, bunk bed, burrito, bus driver, candy
cane, canyon, carnival, carousel, carpet, cartoon, caterpillar, catfish, cave, centipede, chameleon, checkmate,
cheerleader, cheesecake, cheetah, chef, cherry, chicken coop, circus, clown, comic book, construction site, cookie
jar, corn on the cob, cornfield, cotton candy, cowboy, credit card, cricket, croissant, cycling, daisy, dandelion,
darts, dentist, desert, dinosaur, doctor, dragonfly, drawbridge, drought, earthquake, electric eel, elevator music,
factory, farm, fashion designer, fencing, firefly, fisherman, flea market, flower girl, flying squirrel, food chain,
football, forest, fox, french fries, fried chicken, full moon, game over, geyser, giant, gingerbread man, globe,
goldfish, golf, gorilla, grandma, grandpa, grasshopper, great white shark, greenhouse, guinea pig, gymnastics, hair
dryer, hamster, haunted house, hide and seek, hippo, hockey, hotel, hummingbird, ice cream cone, ice cream truck, ice
rink, igloo, inchworm, jellyfish, judo, jungle, karate, king, kitchen, kite, kitten, knight, koala, ladybug, lemonade,
leprechaun, librarian, library, lifeguard, living room, llama, log cabin, lucky coin, magician, magnet, mailman,
mashed potatoes, meteor, mini golf, mirror, monarch butterfly, museum, nurse, oasis, onion rings, opera, orchard,
orchestra, parade, park, petting zoo, photographer, ping pong, pirate, playground, plumber, popcorn, prairie dog,
pretzel, punching bag, puppet show, puppy, queen, queen bee, quicksand, refrigerator, restaurant, rhino, rock concert,
rocking horse, rodeo, rooster, rotten egg, rowing, rubber duck, safari, sailor, school, seahorse, seashell, seaweed,
shipwreck, shopping cart, skiing, skunk, slam dunk, sloth, soccer, spaghetti, spy, stadium, standing ovation, summer,
sunflower, sunglasses, sunrise, sunset, supermarket, sushi, swamp, sweet potato, swimming pool, swordfish, taco,
tadpole, tea party, teddy bear, telescope, tennis, theme park, time machine, toilet paper, top hat, trash can,
treasure map, tree frog, treehouse, triathlon, tulip, turtle, typewriter, vacuum cleaner, volcano, volleyball, waffle,
waiter, wallet, walrus, waterfall, weatherman, wedding cake, weightlifting, werewolf, whipped cream, winter, witch,
wizard, woodpecker, woolly mammoth, wrestling, zoo, zookeeper

### corpora (110)

air hockey, angelfish, apple pie, backpacking, bacon and eggs, baked potato, ball of yarn, ballroom, bedtime,
beekeeper, boxing, brainstorm, bread and butter, buttercup, centaur, chili pepper, cinnamon roll, coffee mug, coral
reef, cowbell, cowboy hat, crossing guard, crossroads, cupcake, cyclops, doorbell, earring, earthworm, fishbowl,
flight attendant, footprint, french toast, fruit salad, glass of milk, grand piano, grizzly bear, hailstorm,
hairdresser, handshake, haystack, heartbeat, homesick, homework, honeycomb, honeymoon, horseshoe, hot sauce, hot
springs, iceberg, jigsaw puzzle, keyboard, kraken, landslide, leftovers, locker room, lotus flower, lumberjack,
magnifying glass, maple syrup, marching band, meadow, meatball, milkshake, moonlight, mountain goat, mummy, notebook,
orange juice, parking lot, partly cloudy, pegasus, personal trainer, pigpen, pinecone, pumpkin pie, raincoat,
raindrop, rattlesnake, reindeer, roast turkey, rugby, salt and pepper, sandbox, sandcastle, sandstorm, sauna,
scarecrow, scrambled eggs, sea breeze, sea lion, security guard, sewing machine, sleepyhead, snowstorm, spaceship,
springtime, sumo wrestling, sunshine, surgeon, throne room, tomato soup, toolbox, tour guide, tumbleweed, water polo,
weather vane, whirlpool, wildflower, wishbone, yeti

### emojibase (69)

alien, astronaut, baby, baby chick, bento box, black cat, bubble tea, bus stop, cherry blossom, chocolate bar, comet,
construction worker, crescent moon, crystal ball, desert island, detective, elf, empty nest, fairy, farmer, ferris
wheel, fire extinguisher, firefighter, fireworks, fortune cookie, fountain, four leaf clover, genie, ghost, goblin,
guide dog, judge, love letter, low battery, magic wand, maple leaf, mechanic, mount fuji, ninja, ogre, pancakes,
peacock, phoenix, pickle, pilot, police officer, post office, princess, rice ball, robot, santa claus, scientist,
seedling, statue of liberty, student, superhero, takeout box, teacher, train station, treasure chest, troll, trophy,
tropical fish, unicorn, vampire, video game, wilted flower, yoga teacher, zombie
