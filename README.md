# Emoji Draw

A real-time multiplayer guessing game: one player draws a term on a canvas using only emojis, everyone else tries to guess it.
Live at **https://emoji-draw.rafasmour.com**.

## How it plays

1. Open the site and you're signed in as a guest automatically (or register an account).
2. Create a room, pick one from the public room list, or join one by its ID.
3. The room owner starts the game once there are at least two players.
4. Each turn, one player is the artist and gets a secret term, with a 5-second get-ready countdown to read it before the timer starts. They place emojis on the canvas while the others type guesses.
5. Every 10 seconds of the turn another letter of the term is revealed as a hint, up to half of the letters.
   Guesses ignore case, accents and punctuation. A wrong guess that is one letter off or contains the answer isn't shown in chat; only the guesser sees "so close!".
6. The turn ends when time runs out, everyone has guessed, or the artist leaves. A round is everyone drawing once, in a shuffled order; players who join mid-game get a turn in the current round. After the last round the scores are shown.

### Scoring

- **Guesser:** the faster you guess, the more you get (50 to 500 points from the time left). Each player who guessed before you this turn takes off 10%, down to a minimum of half. The first correct guess also gets +100.
- **Artist:** each correct guess pays the artist that guesser's points divided by the number of players guessing this turn. In other words, the artist earns the average of what the guessers scored: a drawing everyone gets quickly scores high, and nobody guessing scores 0.

Example: a 60-second turn. Ana draws; Ben, Cy and Dee guess.

| Who | When | Time points | Order | Points | Ana gets |
|---|---|---|---|---|---|
| Ben | 48 s left, 1st | 50 + 450 × 48/60 = 410 | × 1.0 | 410 + 100 = **510** | 510 / 3 = **170** |
| Cy | 30 s left, 2nd | 50 + 450 × 30/60 = 275 | × 0.9 | **247** | 247 / 3 = **82** |
| Dee | never | — | — | **0** | **0** |

Ana scores **252** for the turn. Points are rounded down at each step.

## Features

- Guests get a generated `Guest_XXXXXX` account on first visit; registered users log in with email and password and also get profile, password and appearance settings, plus a profile picture (up to 2 MB) shown in rooms and results
- Emoji canvas with an emoji picker and size control; strokes are validated server-side as emoji
- Live room chat, player list, scores, countdown and hints over WebSockets
- Sound effects synthesized in the browser (Web Audio, no audio files) for new turns, correct guesses, the last 10 seconds, game over and players joining; 🔊/🔇 in the lobby and game headers, volume under Settings → Preferences, saved per player (guests too)
- Room owner can start/stop the game, kick players (kicked players can't rejoin) and destroy the room; ownership passes to a random player if the owner leaves
- Rooms have settings for player cap, public/private, rounds (1–10), time limit (30/60/120s) and difficulty; the owner edits them from the lobby (not during a game) and everyone sees the changes live
- About 1,650 terms (phrases of 2–4 words like "polar bear", "night owl" or "dragon at the dentist"; no single words, since most have their own emoji) in `database/data/terms.en.json`, tagged with difficulty (easy/medium/hard) and one of 12 categories; sources and licences are in `database/data/CREDITS.md`
- Browser tabs send heartbeats; players whose connection lapses are removed, and empty rooms are deleted
- Lifetime drawing and guessing stats (games, accuracy, first guesses, time to guess, how often your drawings get guessed) are recorded for every player, guests included, who is still in the room when a game finishes
- Read-only admin overview at `/admin`, unlocked by the `ADMIN_KEY` env value (no admin account; off when unset): live rooms, players, accounts vs guests, lifetime stats, top players and term counts, refreshed every 15 seconds

Each turn's term is picked at random from the room's difficulty and language (and its categories, when any are set), and never repeats within a game. When those run out the pick widens step by step (any category, then any difficulty, then repeats), so a game never runs dry. Starting a game needs seeded terms: run `db:seed` (or `db:seed --class=TermSeeder`) first.

## Tech stack

Laravel 12 (PHP 8.4), Laravel Reverb + Laravel Echo, Inertia 2 + React 19 + TypeScript, Tailwind 4 + shadcn/ui (Radix), MongoDB 8 via `mongodb/laravel-mongodb`, Wayfinder, Vite. Docker Compose behind Traefik.

## Architecture

- **web**: nginx in front of **php-fpm** (the Laravel app)
- **reverb**: WebSocket server. Traefik routes `/app` on the same host to it, so the browser connects to `wss://emoji-draw.<domain>/app`. Laravel publishes to it over the internal network.
- **queue**: queue worker that runs round timers and hint reveals as delayed jobs
- **scheduler**: runs `rooms:prune-disconnected` every 15 seconds to remove players whose heartbeat has expired
- **mongodb**: stores users, rooms, terms, sessions, cache and the job queue

## Local development

Dev runs behind a Traefik instance on the external Docker network `webgateway`, with a `websecure` entrypoint. The app is served at `https://emoji-draw.${DOMAIN}` and the Vite dev server is proxied at `/vite` on the same host. mongo-express is at `https://emoji-db.${DOMAIN}`.

```bash
cp .env.example .env
# set DOMAIN, UID/GID, and DB_URI (a MongoDB URI using the DB_* credentials)
# for live events set BROADCAST_CONNECTION=reverb and point VITE_REVERB_* at emoji-draw.${DOMAIN}

docker network create webgateway   # if it doesn't exist yet
docker compose -f docker-compose.dev.yml up -d --build

docker compose -f docker-compose.dev.yml exec workspace composer install
docker compose -f docker-compose.dev.yml exec workspace npm install
docker compose -f docker-compose.dev.yml exec workspace php artisan key:generate
docker compose -f docker-compose.dev.yml exec workspace php artisan migrate
docker compose -f docker-compose.dev.yml exec workspace php artisan db:seed   # terms + 3 test users
```

The dev stack also runs `reverb`, `queue`, `scheduler` and `vite` containers, all with the project mounted at `/var/www`. Xdebug is enabled by default (see the `XDEBUG_*` variables).

## Production

`docker-compose.prod.yml` builds production images (assets are compiled inside the image) and runs `web`, `php-fpm`, `reverb`, `queue`, `scheduler` and `mongodb`. Only `web` and `reverb` join the `webgateway` network; TLS comes from Traefik's `myresolver` cert resolver. php-fpm runs migrations on startup. See `.env.production.example` for the environment.

Deployment is handled by `.github/workflows/deploy-vps.yml`. It runs after the `tests` workflow passes on `main` (or manually). Over SSH it:

1. writes `.env` on the server from repository secrets and variables
2. clones or pulls the repo
3. runs `docker compose -f docker-compose.prod.yml up -d --build --wait`
4. runs `TermSeeder`, which syncs the terms collection with `database/data/terms.en.json` (idempotent, so new or edited phrases ship with every deploy)

Required repository secrets: `VPS_IP`, `USER`, `DEPLOY_SSH_KEY`, `DEPLOY_SSH_PASSPHRASE`, `APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`.
Optional repository secret: `ADMIN_KEY` unlocks the admin overview at `/admin` (generate one with `openssl rand -hex 32`); leave it unset to keep the admin pages off (404).
Required repository variable: `DOMAIN` (the app is served at `emoji-draw.${DOMAIN}`).

## Tests

PHPUnit feature and unit tests live in `tests/`. CI (`.github/workflows/tests.yml`) runs them on pushes and PRs to `main` and `develop`:

```bash
docker compose -f docker-compose.dev.yml exec workspace composer test   # or ./vendor/bin/phpunit
```

A separate `linter` workflow runs Pint, Prettier and ESLint (`npm run format`, `npm run lint`).
