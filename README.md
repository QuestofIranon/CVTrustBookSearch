## Assignment Details

You're picking up the book search project from a developer who has left the team. Everything
we have on it is in [HANDOFF.md](./HANDOFF.md). It's a real-world handoff: notes, a Slack
thread, tickets and QA feedback, not a tidy spec.

Use whatever tools you normally would, including AI tools (Claude Code, Codex, Cursor, Copilot
or anything else). We'd like to see how you work, so keep your history as you go.

### Time

Spend about **6 hours** in total. We don't expect you to finish everything in that time. Plan the
whole project first, then build in priority order and stop when the time is up. Note in
`AI_NOTES.md` roughly how long you spent and what you'd do next.

### Before you start

**Make sure your AI tool keeps your history.** We ask for your full prompt history at the end
(see [Submitting your AI history](#submitting-your-ai-history)). Some tools delete old sessions
automatically, so check this first.

### What we want from you

1. **`PLAN.md`, committed before any feature code.** Cover what you're going to build,
   anything you had to assume, and how you're breaking up the work. If your plan changes along
   the way, update it and note why.
1. **Commits that follow your plan.** At least one commit per phase, with the phase named in
   the message. Please don't squash your history.
1. **Your AI history** in an `ai-log/` folder. See below.
1. **Your AI setup.** Commit any instruction files, custom commands, skills or agent
   definitions you used (for example `AGENTS.md`, `CLAUDE.md`, `.cursorrules`).
   Leave any AI attribution your tools add to commits and PRs; there's no need to hide AI use.
1. **`AI_NOTES.md`.** A short write-up covering:
    - where the AI got something wrong and how you caught it
    - what you changed in your prompts or plan as a result
    - anything you chose to write or fix by hand, and why
1. **Working code.** All code you write should have passing tests, and none of the tests
   should hit the real API. You are free to use any library you see fit.

If you didn't use AI tools for some or all of the work, that's fine. Say so in `AI_NOTES.md`.

### Questions

If something in the handoff is unclear, do what you would on the job when nobody is around to
ask: write down your assumption in `PLAN.md` and keep going.

### How we evaluate

We look at how you worked as much as what you built. A well-planned submission that doesn't
finish everything will score better than a complete one with no visible process.

### Submitting your AI history

Put your AI history in an `ai-log/` folder. Send the **raw, unedited** history: we want to see
how you worked, not a polished summary. Use one file per session where you can, and add a short
`ai-log/README.md` saying which tool you used and which phase each file covers.

| Tool | How to export |
|---|---|
| **Claude Code** | Run `/export <filename>` at the end of each session for a readable copy. Also include the raw `.jsonl` files from `~/.claude/projects/<project-folder>/`, which include subagent sessions. Old sessions are deleted after 30 days by default: set `cleanupPeriodDays` higher in `~/.claude/settings.json` before you begin. |
| **Codex CLI** | It has no built-in export command. Copy the `rollout-*.jsonl` files for this project from `~/.codex/sessions/YYYY/MM/DD/` (or `$CODEX_HOME/sessions/` if you changed `CODEX_HOME`). |
| **Cursor** | In each Agent chat, open the chat menu and choose **Export Chat**. This saves the chat as Markdown. |
| **GitHub Copilot (VS Code)** | Open the Command Palette and run **Chat: Export Chat...** for each session. This saves JSON. Older versions call it "Export Session". |
| **Gemini CLI** | Run `/chat share <name>.md` in each session. `/chat save` is not an export; it only lets you resume the session later. |
| **Aider** | Include `.aider.chat.history.md` from the project root. |
| **Web chat (ChatGPT, Claude.ai, Gemini)** | Use the share link or the app's export option, and paste the full conversation into a Markdown file. |
| **Anything else** | Any complete, raw export works. Tell us in `ai-log/README.md` how you produced it. |

**Remove anything sensitive** (API keys, tokens, personal information) before you submit.
Replace it with `[REDACTED]` rather than deleting whole messages.


### Submitting

Reply to the email you received with this assignment, using either:

- **A link to your repository.** If it's private, give everyone on that email access.
- **A zip of your project.** Include the `.git` folder so we can see your commit history, and
  leave out `vendor/` and `node_modules/`.

Check that `PLAN.md`, `AI_NOTES.md` and `ai-log/` are included either way.

### Provided Base Project
This provided base project uses Vue, Vite, Laravel and Inertia in a dockerized environment.
Feel free to use this project as a template for your assigment (DO NOT FORK this project).

![Template](./readme/template.jpg)


#### Install Project Dependencies 

1. Create your environment file (Docker Compose reads `WWWUSER`/`WWWGROUP` from it, so do this first) <br> `cp .env.example .env`
1. Build the container <br> `docker compose build web-server`
1. Install composer dependencies <br> `docker compose run --rm web-server composer install`
1. Install npm dependencies <br> `docker compose run --rm web-server npm install --legacy-peer-deps`
1. Generate the application key <br> `docker compose run --rm web-server php artisan key:generate`

#### Identify Open Library requests

Set both values in `.env` to identify outgoing searches to [Open Library](https://openlibrary.org/developers/api). Replace the example email with a monitored team address before launch.

```dotenv
OPEN_LIBRARY_APP_NAME=CVTrustBookSearch
OPEN_LIBRARY_CONTACT_EMAIL=hello@example.com
```

These settings are independent of Laravel's `APP_NAME` and mail settings. The example above sends `User-Agent: CVTrustBookSearch (hello@example.com)`. The email is commented out in `.env.example` so a new installation sends no placeholder by default.

If either value is missing, blank or invalid, search continues without a User-Agent. Each outgoing search logs one warning without the configured values. Check both settings if you see this warning. Use a name without control characters and a valid email address. If Laravel configuration is cached, run `docker compose exec -T web-server php artisan config:clear` locally or rebuild the cache during deployment with `php artisan config:cache`.

#### Run the App

1. Create the database and run migrations <br> `docker compose run --rm web-server sh -c "touch database/database.sqlite && php artisan migrate"`
1. Build the frontend <br> `docker compose run --rm web-server npm run build`
1. Start the server <br> `docker compose up -d web-server`
1. Open the search page at <http://localhost/books>

The app is served on port 80 by default. If that port is already in use, set `APP_PORT` in `.env` (for example `APP_PORT=8000`) and open <http://localhost:8000/books> instead.

Search displays up to 10 works, newest first by first publication year. Open Library applies `sort=new` before limiting results. Works with the same year or no year keep their Open Library order.

Each result shows up to two lines of the title, one line for the first author and additional author count, and the first publication year when available. Hover over a shortened title or name to read it in full. The browser loads thumbnails from the [Open Library Covers API](https://openlibrary.org/dev/docs/api/covers) without sending a referrer. A book icon appears if the cover is missing or fails to load.

#### Search caching and retries

`POST /books` accepts title searches. A nonblank `author` fails validation until BOOK-14 adds author filtering. Blank searches skip both the cache and Open Library.

Laravel caches successful public book lists, including empty lists, for three hours using the configured `CACHE_STORE` (database by default). The cache key uses a SHA-256 hash of the trimmed title criteria. Case and punctuation matter. A cache hit skips Open Library. A failed cache read or write logs a warning and lets the search continue. No additional cache service is required.

Only HTTP 429 triggers retries. Each search makes at most three attempts and waits at most three seconds in total, excluding network time. The app honors `Retry-After` in seconds or as an HTTP date. It stops if the delay exceeds the remaining budget. A missing or invalid header triggers a fresh random wait of 300–1,000 milliseconds per retry. An unresolved 429 returns an empty list without caching it. BOOK-23 will add a generic error message.

### Developer testing

After [installing dependencies](#install-project-dependencies), run the commands below from the project root. Start the container with `docker compose up -d web-server`. Build the frontend with `docker compose exec -T web-server npm run build` before the full PHP feature suite. Composer provides Ziggy's types, so install both Composer and npm dependencies even for frontend work.

#### Run PHP Tests

| When to run | Command |
| --- | --- |
| Check isolated logic in `tests/Unit` | `docker compose exec -T web-server php artisan test --testsuite=Unit --coverage-text` |
| Check Laravel routes and responses in `tests/Feature` | `docker compose exec -T web-server php artisan test --testsuite=Feature` |
| Run only the book search tests across both suites | `docker compose exec -T web-server php artisan test --filter=BookSearchTest` |
| Run both suites before opening a pull request | `docker compose exec -T web-server php artisan test` |

[PHPUnit](./phpunit.xml) uses an in-memory SQLite database, so tests need no local database setup. The book search feature tests mock Open Library and block unexpected HTTP requests.

#### Audit search coverage

Run these checks against your working tree. The first two commands match the search tests run on every PR. Each fails if its selection is empty.

```sh
# Search helpers in isolation
docker compose exec -T web-server vendor/bin/phpunit --fail-on-empty-test-suite tests/Unit/BookSearchTest.php

# Both /books routes, including requests to the fake Open Library service
docker compose exec -T web-server vendor/bin/phpunit --fail-on-empty-test-suite tests/Feature/BookSearch

# Combined terminal report and Clover XML inside the container
docker compose exec -T -e XDEBUG_MODE=coverage web-server vendor/bin/phpunit --filter BookSearchTest --coverage-text --coverage-clover /tmp/book-search.xml
```

Read the **Lines** entries for `App\BookSearch` and `App\Http\Controllers\BookSearchController`. The summary includes unrelated application code. For BOOK-15 the audit target is at least 80% for each of the two files, with 100% preferred. To measure feature tests alone, replace `--filter BookSearchTest` with `tests/Feature/BookSearch`. The CI percentage check still applies only to changed PHP lines.

#### Run frontend tests

Vitest runs against the working tree, including uncommitted edits. The component and page tests render synthetic books without downloading covers or contacting Open Library.

```sh
# Run every frontend test
docker compose exec -T web-server npm test -- resources/js/Tests

# Run just the book component or its integration with the search page
docker compose exec -T web-server npm test -- resources/js/Tests/BookResult.test.ts
docker compose exec -T web-server npm test -- resources/js/Tests/BookSearch.test.ts

# Filter by test name. Unmatched tests appear as skipped.
docker compose exec -T web-server npm test -- -t "author"

# Rerun tests while editing. Press q to quit.
docker compose exec web-server npm run test-watch
```

#### Check frontend types and formatting

```sh
# Type-check the project, including Vue templates
docker compose exec -T web-server npm run type-check -- --noEmit

# Check a component or the tests, including uncommitted changes
docker compose exec -T web-server node_modules/.bin/eslint resources/js/Components/BookResult.vue --max-warnings 0
docker compose exec -T web-server node_modules/.bin/eslint resources/js/Tests --max-warnings 0

# Lint the frontend files changed by this branch since it diverged from origin/main
docker compose exec -T web-server bash scripts/lint-changed.sh origin/main
```

The last command selects added, modified or renamed `.js`, `.ts` and `.vue` files under `resources/js/` from the committed diff and checks their working-tree contents. It skips deleted files and exits successfully if no files match. Run it from a clean checkout to reproduce CI exactly. ESLint fails on warnings as well as errors. The separate `npm run lint` command automatically edits files across the frontend.

#### Check coverage of changed PHP lines

Use only trusted revisions. By default the script runs the selected revision's Vitest tests first, even when no PHP lines changed. If they pass and there are changed PHP lines, it runs PHPUnit. Append `--php-only` to skip Vitest. The coverage percentage and `--min` apply only to PHP.

```sh
# Latest commit compared with its first parent
docker compose exec -T web-server php scripts/diff-coverage.php HEAD

# A specific commit, even when a different branch is checked out
docker compose exec -T web-server php scripts/diff-coverage.php 6254037

# All committed changes since this branch diverged from origin/main
docker compose exec -T web-server php scripts/diff-coverage.php origin/main...HEAD

# Fail if fewer than 80% of the changed executable lines were covered
docker compose exec -T web-server php scripts/diff-coverage.php origin/main...HEAD --min=80

# Run just the PHP coverage check used by CI
docker compose exec -T web-server php scripts/diff-coverage.php origin/main...HEAD --min=80 --php-only
```

For a PR, fetch the latest base branch first with `git fetch origin main`. Replace `origin/main` if the PR targets another branch. Both revisions and their common ancestor must be available locally.

The script runs the target revision in a temporary directory, leaving your checkout and uncommitted edits alone. It reuses installed npm and Composer packages and the built Vite manifest. If dependency checks fail, use a checkout with matching dependencies.

The terminal shows covered and total lines per file, uncovered line numbers, and the combined percentage. Only added or modified executable lines under `app/` count. Deleted lines, comments and test files are excluded. Exit status is `0` on success or no applicable lines, `1` below the optional minimum, and `2` for a failed run, including failing tests.

#### Reproduce GitHub Actions checks

The [PR workflow](.github/workflows/coverage.yml) runs two independent jobs on each pull request. Fetch the target branch first and use the same base for both jobs.

| Check | Run locally | If it fails |
| --- | --- | --- |
| **Frontend validation** | Run all frontend tests, the project type check and the changed-file lint command above. | Compare expected and received values in Vitest. For type or lint errors, open the reported file and line. Check Composer dependencies if Ziggy types are missing. |
| **PHP diff coverage (80%)** | Run `docker compose exec -T web-server vendor/bin/phpunit --filter DiffCoverageTest`, both [search suites](#audit-search-coverage) and the `--min=80 --php-only` command above. | Check the script and search test failures first. The search suites always run. The inclusive threshold is skipped when no executable PHP lines changed. |

Frontend validation checks behavior, types and lint rules. JavaScript coverage percentages are deferred until a coverage provider is approved.

##### Laravel Vite plugin override

The [coverage workflow](.github/workflows/coverage.yml) sets `LARAVEL_BYPASS_ENV_CHECK=1` only for the **Run Vitest** step in frontend validation. Vitest starts Vite internally, and the Laravel Vite plugin otherwise blocks startup when GitHub Actions sets `CI`.

The [plugin's environment check](https://github.com/laravel/vite-plugin/blob/v1.1.0/src/index.ts#L244-L260) also guards against starting the Vite development server on Vapor, Forge and Envoyer. **The override skips all four checks.** Keep it out of shared `.env` files, job-wide settings and deployment steps. The test step runs `vitest run` and should never start a standalone development server.

When upgrading Vitest or the Laravel Vite plugin, remove the override on a branch and rerun the PR check. Leave it removed if the frontend tests run and pass in CI.
