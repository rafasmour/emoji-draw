# Emoji Draw: source material for ~2,000 phrases

Step 1 of the phrase pipeline: where raw words, phrases and idioms come from, what we may legally reuse,
and which source to mine for each game category. Collected 2026-12-15.

- Raw downloads (untrusted data, never executed): `raw/` (flattened, one entry per line; `.tsv` = entry in column 1)
- Original archives as downloaded: `raw/_archives/`
- Helper scripts (run with `python3 -I`): `tools/` (`wiktionary_category.py`, `flatten.py`, `coverage.py`)
- Existing game data: `database/seeders/TermSeeder.php` already has ~100 terms (`value`, `difficulty`, `category`);
  dedupe the new list against it.

`raw/` and `tools/` were working files and are not committed (several lists are only allowed for cross-checking).
The result of this research is `database/data/terms.en.json`; see [Outcome](#outcome) and `database/data/CREDITS.md`.

## Licence ground rules (applied in the Risk column)

- A single short phrase, word or idiom ("night owl", "polar bear") is not copyrightable. Writing our own list that
  contains phrases which also appear elsewhere is fine.
- What can be protected is a curated selection or arrangement. Do not copy a whole list or a large contiguous
  chunk of it verbatim, and never copy definitions, explanations or example sentences.
- Low risk: the source is CC0, MIT, BSD or CC BY, and its provenance is clean. Credit CC BY sources in a CREDITS note.
- Medium risk: the licence is permissive but the content was scraped or of unclear origin. Use it to cross-check
  and for inspiration, and only pick individual entries.
- High risk: the source is a transcription of a commercial game's cards. Use it as inspiration only, with no bulk copying.

## Sources table

"Shape-ok" counts unique entries that are 1-4 words of plain ASCII letters and spaces. "Emoji-hit" is a crude
proxy: every content word appears in the Emojibase label/tag vocabulary (`tools/coverage.py`). Treat it as a
signal, not a filter.

| # | Source | URL | Licence (exact) | Size (raw / shape-ok / emoji-hit) | Entry kind | Emoji suitability | Ship derived phrases in MIT repo? |
|---|---|---|---|---|---|---|---|
| 1 | Google Quick, Draw! categories | https://github.com/googlecreativelab/quickdraw-dataset (`categories.txt`) | CC BY 4.0 ("This data made available by Google, Inc. under the Creative Commons Attribution 4.0 International license.") | 345 / 342 / 267 | Concrete objects, animals, food, a few places/actions | Excellent. Picked to be drawable, and 77% are emoji-hit. Best "easy" seed. | Yes, low risk. Credit Google Quick, Draw! (CC BY 4.0). |
| 2 | Pandaqi pq-words | https://github.com/Pandaqi/pq-words (`words/{nouns,verbs,adjectives}/{core,easy,medium,hard,hardcore}/<category>.txt`) | MIT ("Copyright (c) 2023 Pandaqi") | nouns 4,395 / 3,767 / 1,460; verbs 1,741; adjectives 1,376 | Nouns by category (animals, food, items, places, occupations, sports, music, nature, vehicles...), verbs, adjectives. Built for party word games. | Very good for nouns in `core`/`easy`. Its `hard` level means rare vocabulary (e.g. "capacitor", "ligament"), not hard to depict, so skip most of it. Adjectives are useful for mash-ups. | Yes, low risk (MIT, the author's own curation). Ignore its `external word resources/` folder (third-party, includes Codenames). |
| 3 | Darius Kazemi corpora (selected files) | https://github.com/dariusk/corpora | CC0 1.0 ("I have chosen to CC0 license this") | 11,651 / 8,927 / 1,707 across 30 files | animals, fruits, vegetables, breads, condiments, menu items, objects, clothing, containers, appliances, occupations (976), sports (966), instruments, flowers, monsters, rooms, geographic features, weather, archetypes (characters/settings/artifacts), ATUS activities (2,169 examples), proverbs (467), compound words (2,675) | Mixed. Foods, objects, monsters, rooms, instruments and archetypes are good. Sports and occupations are long-tail. `words_compounds` (e.g. butter+fly) is a goldmine for emoji rebus phrases. Weather and ATUS need heavy filtering. | Yes, low risk. A few files were compiled from Wikipedia or US government lists, but individual entries are facts. |
| 4 | Wiktionary Category:English idioms | https://en.wiktionary.org/wiki/Category:English_idioms (fetched via MediaWiki API) | CC BY-SA 4.0 and GFDL (Wiktionary text). Page titles only were taken. | 10,832 / 7,749 / 2,663 | Idioms, phrasal verbs, set phrases (some vulgar or obscure) | Primary idiom pool for medium/hard. Needs a commonness filter and a family-friendly filter. Many are not visual (e.g. "in stride"). | Yes for hand-picked idioms, low risk: idioms aren't copyrightable and we take titles, not definitions. Don't ship the raw 10k list. Credit Wiktionary as an inspiration source. |
| 5 | Wiktionary Category:English similes | https://en.wiktionary.org/wiki/Category:English_similes | CC BY-SA 4.0 / GFDL | 762 / 485 / 194 | "busy as a bee", "blind as a bat" | Great for hard phrases (the animal plus the trait is very emoji-able). | Yes, low risk (same as #4). |
| 6 | Wiktionary Category:English proverbs | https://en.wiktionary.org/wiki/Category:English_proverbs | CC BY-SA 4.0 / GFDL | 1,607 / 229 / 23 | Full-sentence proverbs | Low. Most are longer than 4 words. Mine a few short ones ("time flies", "money talks"). | Yes, low risk. |
| 7 | Emojibase data (en) | https://github.com/milesj/emojibase (already in repo: `node_modules/emojibase-data/en/data.json`, v18) | MIT (emojibase-data); names/keywords derive from Unicode CLDR (Unicode License v3) | 1,958 labels, 3,688 tags | Canonical emoji names plus keywords. Groups: 0 smileys, 1 people, 3 animals-nature, 4 food, 5 travel-places, 6 activities, 7 objects, 8 symbols, 9 flags. | This is the vocabulary of what can actually be drawn. Use it as the depictability check for every phrase, and as a seed for people/jobs, fantasy (mage, fairy, vampire, genie, zombie, troll) and activities. Skip group 9 (flags) and empty-group components. | Yes, low risk. It is already a dependency. |
| 8 | Kinetics-700 action classes | https://github.com/open-mmlab/mmaction2 `tools/data/kinetics/label_map_k700.txt` (dataset: deepmind.com/kinetics, arXiv 1705.06950) | Kinetics annotations: CC BY 4.0 (Google Inc.); the label-map file ships in an Apache-2.0 repo | 700 / 675 / 200 | Human actions ("blowing out candles", "milking cow", "swimming with sharks") | Excellent for medium "activities" and "sports" (action plus object maps straight to emoji). Some are niche or violent, so filter. | Yes, low risk. Credit Kinetics (CC BY 4.0). |
| 9 | Kaggle ivanblch/english-idioms | https://www.kaggle.com/datasets/ivanblch/english-idioms (downloaded via the unauthenticated Kaggle API) | Kaggle licence field: Apache 2.0. No description or provenance given, and the meanings look scraped. | 611 / 439 / 147 | Common idioms plus meanings (we kept idioms only) | Good cross-check for "is this idiom common?" because it is a short, popular-idiom list. | Use only to cross-check commonness: medium risk on provenance. Individual idioms are fine. Don't copy the list or the meanings. |
| 10 | Kaggle bryanb/phrases-and-sayings | https://www.kaggle.com/datasets/bryanb/phrases-and-sayings | Kaggle licence field: CC0 1.0. The uploader says it was scraped from an HTML page (looks like a phrase-origins site), so the CC0 claim is not credible for the explanations. | 2,289 / 1,215 / 322 (English `text` column only) | Phrases and sayings ("a drop in the ocean", "a diamond in the rough") | Medium. Good hard-idiom candidates, many over 4 words. | Use only to cross-check commonness: medium risk. Phrase titles individually are fine. Never use the explanation column. |
| 11 | Kaggle caseyjellis/drawing-prompts | https://www.kaggle.com/datasets/caseyjellis/drawing-prompts | Kaggle licence field: CC0 1.0 (transposed #inktober/#drawtober lists, 2018-2020) | 1,980 / 1,341 / 595 | Single-word art prompts, many abstract ("Diaphanous", "Reborn"), with autumn and spooky themes | Low to medium. Useful for fantasy/spooky inspiration only. | Inspiration only, low-medium risk (lists of single words, but they come from a third-party event). |
| 12 | Drawphone word packs | https://github.com/tannerkrewson/drawphone (`server/words/`) | Repo: MIT. Git history shows "Advanced words.txt" was renamed from `Telestrations.txt` (commit def97697 "Add Telestrations word bank"), and "Simple words (recommended).txt" was renamed from `Pictionary (recommended).txt`. | simple 543, advanced 2,133, verbs 1,010, adjectives 1,009 | Phrases ("break a leg", "used car salesman", "monkey wrench"), simple nouns, verbs, adjectives | High quality for gameplay. Closest in spirit to what we want. | Inspiration only, high risk for the advanced list: it transcribes a commercial game's word bank, so the MIT licence on the repo doesn't clean it. Simple list: medium risk. Do not bulk-copy. |
| 13 | scribble.rs en_us | https://github.com/scribble-rs/scribble.rs (`internal/game/words/en_us`) | Repo: BSD-3-Clause, but commit ee95b5e6 is "Extend wordlist with skribbl.io words" | 4,998 / 4,981 / 1,809 | Single words and some phrases, including brands (adidas, ac/dc), real people and adult terms | Medium. Noisy. | Inspiration only, medium-high risk (partly copied from proprietary skribbl.io). Brands and names break the rubric anyway. |
| 14 | LDNOOBW bad-words list (en) | https://github.com/LDNOOBW/List-of-Dirty-Naughty-Obscene-and-Otherwise-Bad-Words | CC BY 4.0 | 403 | Profanity and sexual terms | Blocklist only | Build-time filter. Don't ship it. |
| 15 | Wiktionary vulgarities, offensive terms, ethnic slurs, swear words | Category:English_vulgarities / _offensive_terms / _ethnic_slurs / _swear_words | CC BY-SA 4.0 / GFDL (titles) | 5,637 titles | Offensive terms and idioms | Blocklist for screening the Wiktionary idioms. 356 entries in the idioms category match it exactly (e.g. "balloon knot", "banana nose"). Many innocent-looking idioms are vulgar slang, so the screening is needed. | Build-time filter. Don't ship it. |

### Checked but not downloaded

| Source | Licence | Why not used |
|---|---|---|
| Kaggle searches for "pictionary", "charades", "drawing prompts" (via Kaggle API) | n/a | No English Pictionary or charades word-list dataset exists on Kaggle. The hits are video datasets (Charades, CharadesSTA) and model checkpoints. Only #9 to #11 were relevant. |
| AllenAI Charades action classes (157) | Non-commercial academic licence | Restrictive, and Kinetics-700 covers actions better. |
| word-pictionary-list (npm, engichang1467) | MIT claimed | Its README says the list was taken from classywish.com, so provenance is medium risk. It is small (~400 words) and duplicates QuickDraw and pq-words. |
| multilingual-game-words (npm, peterolson) | ISC (package); the repo has no licence | The package fetches Wiktionary-derived data remotely; the tarball has no word data. Categories (charades, catchphrase, household) could be inspiration. |
| MAGPIE idiom corpus (hslh/magpie-corpus) | CC BY 4.0 | About 1,750 idiom types that overlap Wiktionary. Optional extra commonness signal. It is a large JSONL file. |
| PIE-English (tosingithub/idesk) | The paper says CC BY 4.0; the repo has no licence file | About 1,200 idioms that overlap Wiktionary. Skipped. |
| Wikipedia "List of English-language idioms" and Wikiquote "English proverbs" | CC BY-SA 4.0 | Overlap with #4 and #6. Optional extra commonness signal. |
| Wiktionary Category:English compound terms | CC BY-SA 4.0 | 37k entries, too noisy. corpora `words_compounds` is a cleaner compound source. |
| Open English WordNet / Princeton WordNet | CC BY 4.0 / WordNet licence (BSD-like) | Optional: hypernyms could auto-categorise nouns (e.g. is X an animal?). Not needed for the first pass. |
| Brysbaert et al. concreteness ratings (40k lemmas) | Academic supplement, licence unclear | Would be a good drawability filter. Use internally only, if at all. |
| skribbl.io, Codenames, Telestrations, commercial Pictionary/Charades card decks, "Pictionary words" blogs | Proprietary | Do not copy. Common sense only. |

## Raw files saved (`raw/`)

| File | Lines | Format |
|---|---|---|
| quickdraw_categories.txt | 345 | entry |
| pqwords_nouns.tsv | 4,395 | entry, level, category |
| pqwords_verbs.tsv | 1,741 | entry, level, category |
| pqwords_adjectives.tsv | 1,376 | entry, level, category |
| corpora_cc0.tsv | 11,651 | entry, source-file (`words_compounds:first+second` for compounds) |
| wiktionary_english_idioms.txt | 10,832 | entry |
| wiktionary_english_similes.txt | 762 | entry |
| wiktionary_english_proverbs.txt | 1,607 | entry |
| emojibase_labels.tsv | 1,958 | label, group, subgroup, tags |
| emojibase_tags.txt | 3,688 | tag |
| kinetics700_actions.txt | 700 | entry |
| kaggle_ivanblch_english_idioms.txt | 611 | entry |
| kaggle_bryanb_english_phrases_sayings.txt | 2,289 | entry |
| kaggle_caseyjellis_drawing_prompts.txt | 1,980 | entry |
| drawphone_simple_words_recommended.txt | 543 | entry (inspiration only) |
| drawphone_advanced_words.txt | 2,133 | entry (inspiration only, transcribed Telestrations words) |
| drawphone_verbs.txt / drawphone_adjectives.txt | 1,010 / 1,009 | entry (inspiration only) |
| scribblers_en_us.txt | 4,998 | entry (inspiration only) |
| blocklist_ldnoobw_en.txt | 403 | blocklist |
| blocklist_wiktionary_vulgar_offensive.txt | 5,637 | blocklist |

## Recommendation: which source feeds which category

Target about 2,000 phrases, roughly 35% easy, 40% medium and 25% hard, and roughly 25% CREATIVE mash-ups overall
(most of them hard). Ship only sources in the "low risk" tier. Use medium and high risk lists only to check
commonness or spark ideas.

| Category | Primary (ship) | Secondary / cross-check | Notes |
|---|---|---|---|
| animals | QuickDraw; pq-words `animals*` (core/easy/medium); corpora `animals_common`; Emojibase group 3 | Similes (#5) for hard ("busy as a bee") | Compounds such as "polar bear", "sea turtle" and "honey bee" are easy. Animal-plus-action is medium. Animal similes and idioms are hard. |
| food | pq-words `food*`; corpora `foods_*` (fruits, vegetables, breads, condiments, menuItems filtered); Emojibase group 4 | QuickDraw food | Avoid branded dishes. "menuItems" has many 1-2 word classics. |
| objects | QuickDraw (best); pq-words `items*`, `vehicles`, `clothes`; corpora `objects_*`, `technology_appliances`; Emojibase group 7 | | Mostly easy. |
| nature | pq-words `nature`, `nature_weather`; corpora `geographic_features`, `plants_flowers`; Emojibase sky/plant subgroups | corpora `science_weather_conditions` (filter hard, it's METAR-style) | |
| activities | Kinetics-700 (best: action + object); pq-words verbs (core/easy) x nouns; corpora `humans_atus_activities` (filter) | drawphone verbs (inspiration) | Mostly medium. "Verb the noun" templates work well ("walk the dog", "bake a cake"). |
| places | pq-words `places*`, `travel`; corpora `architecture_rooms`, `geography_anthropogenic_features`; Emojibase group 5 | | No real city or country names (pq-words keeps geography separate, so skip it). |
| people & jobs | corpora `humans_occupations` (filter to well-known); pq-words `occupations`, `people`; Emojibase role emoji (cook, farmer, firefighter, astronaut, detective...) | | Prefer jobs that have an emoji. |
| sports | pq-words `sports`; corpora `sports_sports` (filter to common); Kinetics "playing X" / sports actions; Emojibase group 6 sport subgroup | | Avoid team and league names (corpora has those in separate files, which we didn't fetch). |
| entertainment | pq-words `creative_*`, `music`, `events`; corpora `music_instruments`, `archetypes_event`; Emojibase activities (arts, games) | | Use generic genres and events ("horror movie", "talent show", "magic trick"). No film, TV or game titles. |
| idioms | Wiktionary idioms (#4) and similes (#5), filtered to 1-4 words, family-friendly and emoji-hit | Kaggle ivanblch (#9) and bryanb (#10), MAGPIE: an idiom in 2 or more lists counts as "common" | Common, literal-picturable idioms are medium ("night owl", "couch potato"). Abstract ones are hard ("break the ice"). Screen with both blocklists. |
| fantasy | corpora `mythology_monsters`, `archetypes_character`/`_artifact`/`_setting`; Emojibase fantasy people (mage, fairy, vampire, merperson, elf, genie, zombie, troll), dragon, unicorn | caseyjellis prompts (spooky inspiration) | Good home for CREATIVE mash-ups ("vampire at the dentist"). |
| misc | corpora `words_compounds` (emoji rebus: butter+fly, cup+cake, rain+bow); invented mash-ups | | Mash-up recipe: adjective (pq-words adjectives: emotions/character/temperature/size) + concrete noun (QuickDraw/Emojibase), "X doing Y", or "X in a Y place". Keep it to 4 words or fewer. |

Pipeline suggestion for step 2:

1. Normalise every entry: lowercase, ASCII letters and spaces only, 2-4 words (a single word usually has its own emoji, so the turn would be one emoji).
2. Drop anything that matches either blocklist, plus brand and real-person names. scribble.rs and Wiktionary are the noisy ones.
3. Score commonness by how many lists an entry appears in.
4. Score depictability by Emojibase coverage (`tools/coverage.py` logic), then hand-curate.
5. Dedupe against `TermSeeder.php`.
6. Add a CREDITS note: Google Quick, Draw! (CC BY 4.0), Kinetics (CC BY 4.0), Wiktionary (CC BY-SA 4.0, inspiration), Pandaqi pq-words (MIT), dariusk/corpora (CC0), Emojibase (MIT) / Unicode CLDR.

## Inspiration: what each difficulty should look like

R = real (a thing, idiom, saying or well-known concept); C = creative mash-up. The emoji hint shows that the phrase is drawable.

### Easy: a concrete thing or compound, readable from 1-3 emoji

| Phrase | Cat | R/C | Emoji hint |
|---|---|---|---|
| polar bear | animals | R | 🐻‍❄️ |
| sea turtle | animals | R | 🌊🐢 |
| birthday cake | food | R | 🎂🎉 |
| ice cream cone | food | R | 🍦 |
| hot dog | food | R | 🌭 |
| fire truck | objects | R | 🚒 |
| alarm clock | objects | R | ⏰ |
| treasure chest | objects | R | 💰🧰 |
| palm tree | nature | R | 🌴 |
| rainbow | nature | R | 🌈 |
| volcano | nature | R | 🌋 |
| lighthouse | places | R | 🗼🌊💡 |
| haunted house | places | R | 👻🏠 |
| astronaut | people & jobs | R | 🧑‍🚀 |
| firefighter | people & jobs | R | 🧑‍🚒🔥 |
| soccer ball | sports | R | ⚽ |
| roller coaster | entertainment | R | 🎢 |
| magic wand | fantasy | R | 🪄 |
| pirate ship | fantasy | R | 🏴‍☠️⛵ |
| pizza cat | animals | C | 🍕🐱 |
| cupcake | misc | R | ☕🎂 (rebus: cup + cake) |

### Medium: an action, a combination or a common idiom

| Phrase | Cat | R/C | Emoji hint |
|---|---|---|---|
| night owl | idioms | R | 🌙🦉 |
| couch potato | idioms | R | 🛋️🥔 |
| early bird | idioms | R | ⏰🐦 |
| piece of cake | idioms | R | 🍰👌 |
| spill the beans | idioms | R | 🫘💦 |
| raining cats and dogs | idioms | R | 🌧️🐱🐶 |
| walk the dog | activities | R | 🚶🐕 |
| brush your teeth | activities | R | 🪥🦷 |
| bake a cake | activities | R | 👩‍🍳🎂 |
| blowing out candles | activities | R | 😮‍💨🕯️ |
| milking a cow | activities | R | 🥛🐄 |
| slam dunk | sports | R | 🏀💥 |
| ski jump | sports | R | 🎿⬆️ |
| movie night | entertainment | R | 🍿🎬🌙 |
| traffic jam | places | R | 🚗🚕🚙 |
| pizza delivery | people & jobs | R | 🍕🛵 |
| dragon egg | fantasy | C | 🐉🥚 |
| snowman melting | nature | C | ⛄☀️💧 |
| bookworm | idioms | R | 📚🐛 |
| shark diving | sports | C | 🦈🤿 |

### Hard: an abstract idiom, a saying or a creative mash-up

| Phrase | Cat | R/C | Emoji hint |
|---|---|---|---|
| break the ice | idioms | R | 🔨🧊🤝 |
| when pigs fly | idioms | R | 🐷🪽 |
| elephant in the room | idioms | R | 🐘🛋️🤫 |
| tip of the iceberg | idioms | R | 🧊🌊👆 |
| under the weather | idioms | R | 🌧️🤒 |
| cold feet | idioms | R | 🥶🦶💍 |
| burning the midnight oil | idioms | R | 🕛🛢️🔥 |
| crocodile tears | idioms | R | 🐊😢 |
| butterflies in your stomach | idioms | R | 🦋🫃 |
| busy as a bee | idioms | R | 🐝⏱️ |
| time flies | misc | R | ⏰🪽 |
| money talks | misc | R | 💵🗣️ |
| heart of gold | idioms | R | 💛🥇 |
| haunted toaster | objects | C | 👻🍞 |
| vampire at the dentist | fantasy | C | 🧛🦷🪥 |
| disco dinosaur | animals | C | 🪩🦖 |
| ninja grandma | people & jobs | C | 🥷👵 |
| jellyfish astronaut | animals | C | 🪼🧑‍🚀 |
| grumpy rain cloud | nature | C | 😠🌧️ |
| robot on vacation | misc | C | 🤖🏖️ |
| volcano birthday party | nature | C | 🌋🎂🎉 |

## Outcome

Five generators (one per category group) produced 2,287 candidates. A curator merged them with the 100 phrases from
the old seeder and shipped 2,188 phrases in `database/data/terms.en.json` (`value`, `difficulty`, `category`,
`language`). Licences and per-source phrase lists: `database/data/CREDITS.md`.

Curation steps:

1. Normalised (lowercase, squished spaces) and deduplicated across groups, including plural, article and spacing
   variants ("tree house" / "treehouse"). Cross-group duplicates went to the most natural category: idioms beat
   literal categories for figurative phrases ("can of worms", "last straw"), fantasy beats others for creatures.
2. Blocklists: LDNOOBW as a strict whole-word filter (no hits). The Wiktionary vulgar/offensive list flags many
   innocent core words through slang senses ("banana", "cookie", "hot dog", "zebra", "carpet", "prairie dog",
   "vampire", "leprechaun"); those were kept by judgement, while suggestive ones ("eggplant", "happy ending") stay out.
3. Rubric re-check: 1–4 plain words, family-friendly, no brands or real people, depictable, common words, and the most
   common spelling ("donut", "pinata", "barbecue", "drive through", "push ups", "curveball", "smores"). Genericised
   words such as "popsicle", "ping pong", "hula hoop" and "bubble wrap" were kept; "frisbee" was reworded.
4. Balance: re-graded by the rubric (concrete things and compounds to easy, real actions, events and literal idioms
   to medium, abstract idioms and mash-ups stay hard), trimmed the weakest candidates (obscure, hard to draw,
   near-synonyms such as "hit the hay" next to "hit the sack"), and added a few QuickDraw nouns ("cat", "horse",
   "violin") plus 24 more mash-ups.
5. Final read of a random 150 and of every hard idiom.

Old seeder phrases: all 100 are kept, mapped to the new categories. Split compounds were respelled ("sun burn",
"star fish", "thunder storm", "wild fire", "book worm", "turtle neck", "moon walk", "flower pot", "cat nap",
"love bird", "bird cage", "dog house") and two long idioms were shortened ("let the cat out of the bag" → "cat out
of the bag", "kill two birds one stone" → "two birds one stone", "frog in a boiling pot" → "frog in boiling water").
Four idioms keep their natural five-word form ("once in a blue moon", "barking up the wrong tree", "bull in a china
shop", "cat out of the bag").

| Category | Easy | Medium | Hard | Total | Creative |
|---|---:|---:|---:|---:|---:|
| activities | 55 | 75 | 29 | 159 | 32 |
| animals | 138 | 78 | 51 | 267 | 54 |
| entertainment | 64 | 53 | 25 | 142 | 22 |
| fantasy | 62 | 45 | 45 | 152 | 47 |
| food | 114 | 77 | 31 | 222 | 63 |
| idioms | 0 | 141 | 161 | 302 | 0 |
| misc | 24 | 29 | 27 | 80 | 27 |
| nature | 112 | 65 | 36 | 213 | 45 |
| objects | 124 | 67 | 32 | 223 | 52 |
| people | 67 | 39 | 35 | 141 | 33 |
| places | 68 | 38 | 35 | 141 | 35 |
| sports | 70 | 47 | 29 | 146 | 31 |
| **Total** | **898** | **754** | **536** | **2,188** | **441** |
| Share | 41.0% | 34.5% | 24.5% | | 20.2% |

Single words were dropped afterwards (#103): most have their own emoji, so the artist placed one emoji and the turn
was over. That removed 532 phrases (490 easy, 37 medium, 5 hard), among them the 13 respelled seeder compounds and the
QuickDraw nouns from step 4, and left 1,656:

| Category | Easy | Medium | Hard | Total | Creative |
|---|---:|---:|---:|---:|---:|
| activities | 10 | 71 | 27 | 108 | 32 |
| animals | 54 | 76 | 51 | 181 | 54 |
| entertainment | 44 | 52 | 24 | 120 | 22 |
| fantasy | 30 | 43 | 45 | 118 | 47 |
| food | 78 | 76 | 31 | 185 | 63 |
| idioms | 0 | 134 | 161 | 295 | 0 |
| misc | 10 | 21 | 26 | 57 | 27 |
| nature | 46 | 58 | 35 | 139 | 45 |
| objects | 65 | 66 | 32 | 163 | 52 |
| people | 19 | 39 | 35 | 93 | 33 |
| places | 30 | 37 | 35 | 102 | 35 |
| sports | 22 | 44 | 29 | 95 | 31 |
| **Total** | **408** | **717** | **531** | **1,656** | **441** |
| Share | 24.6% | 43.3% | 32.1% | | 26.6% |
