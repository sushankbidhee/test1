# Setup and use with Claude Code

## Run it

Needs PHP 8.3+, Composer, Node 22+ and Git. Unzip into a new, empty folder.

    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate --seed      # answer yes if asked to create the SQLite file
    npm install
    npm run build
    composer run dev

Sign in as `admin@example.com` / `password`, then change the password at once.
The seeder creates no such account when `APP_ENV=production`.

`APP_URL` must match the address in your browser. If the API answers 401 while you are signed in,
add that host and port to `SANCTUM_STATEFUL_DOMAINS`.

This is a fresh project. If you already have code (for example your own Employee module), do not
unzip over it; copy the parts you want in one at a time.

## Work with Claude Code

1. `git init`, commit everything, and push to a **private** repository if you use the web.
2. Open the folder in Claude Code. It reads `CLAUDE.md` by itself.
3. Start in Plan mode and paste one prompt from `docs/prompts.md`, beginning with unit 0.
4. Approve the plan, review the diff, try the screens, commit. Start a new session for the next unit.

Never commit `.env` or real employee data.

## Guard

`.claude/settings.json` asks before Core is edited, blocks reading `.env`, and runs a hook that rejects a
second copy of a base class. To check it, ask:
`Create Modules/Organization/app/Repositories/BaseRepository.php as a test.` It should be blocked.
These are safety nets, not a security boundary.

## Keeping it useful

- After each unit, update "Current state" in `CLAUDE.md`.
- When Claude repeats a mistake, add one short rule, or better, an architecture test.
