# Plan

## Pre-Plan

### setup notes

- I noticed that setting up the docker compose setup requires running commands directly, it's possible this could be automated further but not high priority to look into right away

### handoff notes
Some notes I took from the preplan

- Marcus noted that Jordan found some titles give back the wrong books
- `fields` are limited to title and work key currently
- rate limit hit during the demo
- Node, laravel, and inertia are behind, Marcus was going to wait until launch to upgrade
  - compliance mentioned third party scripts need to be security reviewed, have the updated versions of these been reviewed?
  - Devon (infra) asked us to move off of it, does that mean they are approved?

### Unknowns

- There is no available information on how many active users are anticipated, or how many users exist to help guide a rough estimate
- Are the upgrades for Laravel, node, and inertia required to go through a security review?

## Tickets

I have sorted the tickets in my estimated priority order and created tickets to fill in for additional requirements I identified from the hand  
off paper. Since it was in progress, I have decided to prioritize finishing Marcus's ticket. I also identified that infra has been requesting  
that we upgrade Node, Intertia, and Laravel. I think it's best to do this at an early stage before knocking out more critical feature work to avoid  
adding technical debt.

### assumptions

- test coverage is a completion criteria for each ticket
- UI focused tickets will have both desktop and phone usage as completion criteria

### Prioritized Tickets

This is my initial prioritization of tickets, I broke them down and any changes will be made in their phases below

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| BOOK-1 | Search books by title | To do | Marcus's controller, add regression tests covering: dune — existing successful search; Pride & Prejudice — reported incorrect results; Titles containing special characters. |
| **BOOK-16** | Setup the proper User-Agent with an app name and contact email for open library | To do | Open Library request |  
| BOOK-2 | Results list, top 10 | In progress | |
| BOOK-4 | Book result component | To do | reusable, Sam. This should display an icon, name,  |
| BOOK-15 | Tests for search | To do | note: tests can't hit the real API, CI has no network access |
| **BOOK-19** | Investigate rate limits | Done | Reduce avoidable requests and retry HTTP 429 within the [BOOK-19 limits](PLAN_book-19.md). BOOK-23 owns generic failure messages. |
| BOOK-12 | Make search faster | To do | Possible to do together with BOOK-19 |
| **BOOK-22** | Persist search state in the URL | To do | Refreshing or sharing the link should restore the search terms, filters, sort order and page. |
| **BOOK-23** | Handle Open Library failures | To do | Stop loading and show a generic search error on outages, timeouts or unresolved HTTP 429 responses. Keep provider details private. |
| **BOOK-24** | Display empty search results | To do | Show a "No results found" message when a search returns no books. |
| **BOOK-25** | Prevent stale search results | To do | When a user changes a search quickly, earlier responses must never overwrite the latest results. |
| BOOK-13 | Upgrade Node | To do | infra asked |
| **BOOK-17** | Upgrade Inertia | To do | infra asked |  
| **BOOK-18** | Upgrade Laravel | To do | infra asked |
| BOOK-14 | Look up books by writer | To do | Users are actively requesting this feature, exists on Marcus's controller, needs field on the page. Should be able to search by author without supplying a title and filtering a title search by author. |
| BOOK-6 | Subject search | To do | Users are actively requesting this feature |
| BOOK-3 | Expand book to show details | To do | see kickoff notes |
| BOOK-7 | Publish year range | To do | "books from the 90s", use first published year |
| BOOK-8 | Language filter | To do | ~~waiting on Priya~~, mvp: english / spanish/ french |  
| BOOK-9 | Pagination | To do | |
| BOOK-10 | Sort options | To do | default to newest first (per message from Priya), alphabetical is not necessary |

### Won't do right now

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| BOOK-11 | Favorites / reading list | backlog | punted to v2 (Priya) |
| **BOOK-21** | Accessibility Standards Audit | blocked | I would prioritize this higher but the accessibility rules are an unknown at the moment |
| **BOOK-20** | Update Cookie Banner | blocked | pull the latest from the shared drive - no access to shared drive |
| BOOK-5 | Filter by author | closed | Duplicate of BOOK-14 based on implementation details |

- bolded numbers indicate new tickets created by me or the AI

## Phases

### Phase 1: MVP - Search by Book Title

The goal of phase 1 is to have a working MVP that covers searching by the book title and clear up some of the issues such as hitting rate limits + fixing up issues discovered by QA.

#### Phase 1 Tickets

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| BOOK-1 | Search books by title | Done | Fixed title encoding and requested book details. See the BOOK-1 plan below. |
| **BOOK-16** | Identify Open Library search requests | Done | Send the configured app name and contact email when both are valid. Otherwise omit the header and warn once per search. |
| BOOK-2 | Results list, top 10 | Done | Request the ten newest works by first publication year and preserve Open Library order. |
| BOOK-4 | Book result component | Done | Reusable cover, title, author and first publication year summary. Separate frontend CI checks. |
| BOOK-15 | Tests for search | Done | Both search PHP files reached 100% line coverage. Run the mocked search suites on every PR. |
| **BOOK-19** | Investigate rate limits | Done | [Cache title searches for three hours and retry HTTP 429](PLAN_book-19.md) with at most three attempts and 3 seconds of cumulative waiting per search. Reject author filters until BOOK-14. BOOK-23 owns generic failure messages. |
| BOOK-12 | Make search faster | To do | Possible to do together with BOOK-19 |
| **BOOK-23** | Handle Open Library failures | To do | Stop loading and show a generic search error on outages, timeouts or unresolved HTTP 429 responses. Keep provider details private. |
| **BOOK-24** | Display empty search results | To do | Show a "No results found" message when a search returns no books. |
| **BOOK-25** | Prevent stale search results | To do | When a user changes a search quickly, earlier responses must never overwrite the latest results. |

#### BOOK-1 plan

1. Reproduce the title bug with data-driven Laravel feature tests. Fake Open Library and block stray HTTP requests.
2. Validate optional title and author strings on `POST /books`. Send nonblank inputs as query parameters in a single search request. Skip the call when both are blank.
3. Request `title`, `key`, `first_publish_year`, `number_of_pages_median`, `author_name`, `first_sentence` and `cover_i`. Pass the results through Inertia and update the Vue prop types.
4. Verify the decoded query, requested fields and request count for `dune`, `Pride & Prejudice`, `C++ Primer`, `100% Effective`, `Fahrenheit #451` and `Les Misérables`. Cover author-only and combined searches, blank and invalid input, complete and missing metadata, and no matches.
5. Run the PHP suite, Pint, ESLint and TypeScript checks before marking the ticket done.

##### BOOK-1 decision log

- Concatenating raw titles into the URL splits `Pride & Prejudice` at the ampersand. Let Laravel encode the query once and leave title matching to Open Library.
- Request the five optional details now so BOOK-3 can use them without another search. Keep author names and first sentences as arrays and the cover ID for a future thumbnail. Books without details still appear in the list.
- Keep the current ten results and alphabetical order until BOOK-2 and BOOK-10 resolve the result count and sorting. Preserve author searches for BOOK-14. Leave the visible UI, User-Agent, rate limiting and other QA work to their existing tickets.
- Disable Inertia server-side rendering in the search tests because a local SSR bundle triggers an extra HTTP request that obscures the Open Library request count.
- Extract query construction and result sorting into `BookSearch` so PHPUnit can test them without starting Laravel. Keep validation, HTTP encoding and Inertia assertions in the feature tests.

##### Phase 1 test coverage decision log

- Set `LARAVEL_BYPASS_ENV_CHECK=1` only on the coverage step after the Laravel Vite plugin [blocked Vitest in CI](https://github.com/QuestofIranon/CVTrustBookSearch/actions/runs/50897023946). The [rerun passed](https://github.com/QuestofIranon/CVTrustBookSearch/actions/runs/50897279170). The override also disables deployment environment checks, so review the [scope and removal criteria](README.md#laravel-vite-plugin-override) during tool upgrades.
- Run the existing diff script on GitHub pull requests with an inclusive 80% minimum. Check out the PR head with full history so Git can find the merge base and exclude unrelated changes on the target branch. Use the runner's PHP, Xdebug and Node with read-only repository access.
- Run Vitest on the target revision's `resources/js/Tests` before checking PHP coverage so frontend-only changes also get tested. Report Vitest results separately because the project has no JavaScript coverage provider.
- Compare Git's changed lines under `app/` with PHPUnit's Clover statement counts. Run the target commit's suite in a temporary export to keep the reported line numbers aligned with its code, even when the working tree differs.
- Reuse installed packages when the Composer files match. This avoids dependency downloads and keeps the check usable offline. Skip the optional threshold when there are no changed executable lines.

#### BOOK-16 plan

1. Read `OPEN_LIBRARY_APP_NAME` and `OPEN_LIBRARY_CONTACT_EMAIL` through Laravel's service configuration. Document `CVTrustBookSearch` and a commented email example in `.env.example`.
2. Add `BookSearch::userAgent()` to validate both values and format `AppName (contact@example.com)`. Attach that header only to outgoing Open Library searches.
3. When either value is missing or invalid, continue the search without a User-Agent and log one warning per outgoing request. Keep configuration, member data and search terms out of the warning.
4. Test valid, missing, blank, malformed and control-character inputs. Use HTTP fakes and a log spy to verify the actual header, warning count, successful results, and absence of requests or warnings on blank and rejected searches.
5. Document configuration and cache refresh steps. Run the PHP tests, Pint, Vitest and the PR coverage check.

##### BOOK-16 decision log

- Dedicated variables keep Open Library identification independent of Laravel's application name, session cookie and mail settings. The contact address is unknown, so leave it unset until explicitly configured. Use a monitored address before launch.
- Guzzle supplies a default User-Agent. Remove it on the individual outgoing request when either value is unusable so no identifying header is sent. Leave rate limiting and HTTP 429 handling to BOOK-19.

#### BOOK-2 plan

1. Send `sort=new` and `limit=10` with each Open Library search. Keep the existing filters and seven requested fields.
2. Replace the local alphabetical sort with `BookSearch::limitedBooks()`. Share the limit with the request and pass the first ten works to Inertia in response order. Keep the existing Vue list.
3. Run PHPUnit, Vitest, Pint, ESLint, TypeScript and the 80% PHP diff coverage check. Check the list on phone and desktop layouts.

##### BOOK-2 decision log

- "Top 10" means the first ten works in the active sort order. Follow Priya's preference for newest first in the handoff. Ask Open Library to order all matches before limiting results so the selection reflects that preference.
- The [Search API](https://openlibrary.org/dev/docs/api/search) supports [`sort=new` for descending first publication year](https://github.com/internetarchive/openlibrary/blob/master/openlibrary/plugins/worksearch/schemes/works.py#L166-L170). Preserve the order returned for ties and missing years. Leave pagination to BOOK-9 and user-selectable sorting to BOOK-10.

##### BOOK-2 test plan

Use HTTP fakes with stray requests blocked and render the Vue page with synthetic works.

| Case | Expected behavior | Tests |
| --- | --- | --- |
| T01 | Ten works render exactly once each. | Vue |
| T02 | Three works render exactly three rows. | Vue |
| T03 | An oversized response retains only the first ten works. | Unit, feature |
| T04 | The list preserves non-alphabetical response order. | Feature, Vue |
| T05 | Two work keys with the same title produce two rows. | Vue |
| T06 | A long title renders in full. | Vue |
| T07 | Every search sends `sort=new` and `limit=10`. | Unit, feature |
| T08 | A newer title starting with Z stays ahead of an older title starting with A. | Unit, feature |
| T09 | Works from the same year keep their relative order. | Unit |
| T10 | A work without a publication year keeps its position. | Unit |
| T11 | Extra input cannot override the sort. | Unit |
| T12 | Empty or missing documents produce an empty list. | Unit |

##### BOOK-2 validation

- PHPUnit passed 85 tests with 402 assertions. Vitest passed 9 tests. Pint, ESLint and TypeScript passed. All four changed executable PHP lines were covered (100%, minimum 80%).
- Checked the built Vue page in headless Edge at 390 × 844 and 1280 × 800 with synthetic results. Both layouts showed ten rows in order, displayed duplicate titles separately and wrapped the long title. No live Open Library requests were made.

#### BOOK-4 plan

1. Share the existing TypeScript book type. Render a standalone Vue component for each work. Keep the search form, list, keys and result order on the page.
2. Show a small cover beside the title, first author and first publication year. Limit the title to two lines and the author and year to one line each on phones and desktops.
3. Split PR validation into independent frontend and PHP jobs. Run Vitest, type checking and changed-file linting separately from the 80% PHP diff coverage check.
4. Document local test commands, check the production build and validate both jobs on the PR.

##### BOOK-4 decision log

- Use the work's first publication year, consistent with BOOK-2. Ask stakeholders whether they need a precise date and which edition it should describe. Investigate edition data if necessary.
- Show the first author and count the others as "and N more". Omit missing author and year lines. Leave expanded details to BOOK-3.
- After reviewing the first layout, keep summaries compact with CSS ellipses. Keep the author count visible and retain complete text in the markup for assistive technology and the future detail view.
- Load small images directly from the [Open Library Covers API](https://openlibrary.org/dev/docs/api/covers) using the cover ID. Suppress the referrer and use a local book icon for absent or failed images. No extra search request is needed.
- Use the installed tooling. Check types across the project and lint changed frontend files so unrelated formatting debt does not block the PR. Defer JavaScript coverage percentages until a provider is approved.
- Keep the Laravel Vite override on the Vitest step only. Add `--php-only` for CI to avoid duplicate frontend tests while preserving local coverage defaults.

##### BOOK-4 test plan

| Cases | Verification |
| --- | --- |
| T01–T06 | Render complete and minimal books, one, two or five authors and empty author lists. |
| T07–T13 | Check year labels, missing years, thumbnail attributes, invalid IDs, escaping, Unicode, long text and hidden details. |
| T14–T19 | Preserve list length, order, separate metadata for duplicate titles, mixed availability and empty results. |
| CI01–CI07 | Check passing and failing Vitest, type and lint runs. Exercise changed, unchanged, deleted and renamed files and an empty change set. |
| CI08–CI11 | Verify both coverage modes, threshold failures and a frontend-only PR. |
| Browser | Check phone and desktop widths, long text, failed covers and recovery when the cover changes. Use synthetic data and mocked images. |

##### BOOK-4 validation

- Passed 24 Vitest tests and 88 PHP tests (409 assertions), Vue type checking, ESLint, Pint and both production builds. No executable PHP lines changed under `app/`.
- In isolated fixtures, a failing assertion, a type mismatch and a lint warning each failed their check. Changed-file linting handled an empty diff, a rename with spaces, deletion and a pre-existing warning in an untouched file.
- Checked the built page in headless Edge at phone and desktop widths with mock data. Long titles used two lines and long names used one, with the additional author count visible. A simulated 404 showed the local icon and a replacement cover loaded for the same work.

#### BOOK-15 plan

1. Measure executable lines in `BookSearch` and `BookSearchController` with PHPUnit Clover reports for unit, feature and combined search tests. Require at least 80% per file in the combined audit and aim for 100%.
2. Add data-driven regression tests for the search page, query and response handling, and Vue rendering. Fake Open Library and block stray requests.
3. Run the PHP search suites on every PR, even when no application code changes. Document the focused commands, validate CI and record final results.

##### BOOK-15 decision log

- Baseline on `fe92c9c` with PCOV was 16/16 helper lines and 24/28 controller lines (40/44 combined, 90.91%). Feature tests alone reached the same coverage. The four uncovered lines were the initial GET response. The audit included 32 unit, 18 feature and 23 Vue tests.
- Line coverage misses behaviors such as upstream failures. Check both the requested query and the returned Inertia data. Keep the 80% CI threshold on changed PHP lines only. Assess Vue by scenario until BOOK-26 resolves coverage reporting.
- Keep the original handoff intact. Test safe handling of upstream errors without requiring today's lack of error messages. Keep fixes in their own tickets.

##### BOOK-15 test plan and QA findings

| Cases | Expected behavior |
| --- | --- |
| T01–T03 | GET starts empty without HTTP. Successful searches for `dune` and `Pride & Prejudice` send the full title and return the mocked works. |
| T04–T12 | Omitted, null or blank filters skip HTTP. Trim populated filters, ignore blank partners, reject each invalid input and prevent overrides of search defaults. |
| T13–T18 | Preserve ten results. Missing or null documents, invalid JSON and HTTP 429/500/502/503/504 must not expose error payloads as books. Exclude extra member data from requests and warnings. |
| T19–T23 | Unit-test absent, partial and blank filters, one and ten results, and duplicate titles with distinct keys. |
| T24–T29 | Check initial Vue state, button availability during and after processing, escaping, mixed author names and independent metadata across rows. |

| Handoff issue | Finding and owner |
| --- | --- |
| Wrong title results | BOOK-1 fixed encoding. Mocked regressions verify the application contract. Open Library controls live relevance. |
| Rate limits and slow searches | A mocked 429 looks like no matches. BOOK-19 owns caching and retries, BOOK-23 owns generic error feedback and BOOK-12 owns performance. |
| Outages | A mocked 503 looks empty and a connection failure raises an exception. BOOK-23 owns timeout and outage handling, including safe logging. |
| Empty or stale results | The list clears without a message (BOOK-24). Out-of-order responses remain unverified (BOOK-25). |
| Refresh and sharing | GET starts empty. BOOK-22 owns URL persistence. |
| Phone layout | BOOK-4 checked phone and desktop layouts and failed-cover recovery in a browser. |
| Malformed responses | A string in `docs` caused a PHP type error. Null works and malformed author names broke Vue rendering. See BOOK-27. |

##### BOOK-15 validation

| Search suite | Tests | Helper lines | Controller lines |
| --- | ---: | ---: | ---: |
| Unit | 38 | 16/16 | Outside unit scope |
| Feature | 35 | 16/16 | 28/28 |
| Combined | 73 | 16/16 | 28/28 |

- [Reproduce the audit](README.md#audit-search-coverage). Feature tests alone and the combined suite each covered 44/44 executable PHP search lines. The initial GET test covered the four previously missed lines.
- All 28 Vue search and result tests passed. The full suites passed 111 PHP tests (631 assertions) and 29 frontend tests. Pint, ESLint and type checking passed. An intentionally empty PHPUnit selection failed as required.
- In an isolated browser with a fake endpoint, submitting `Pride & Prejudice` preserved the title and disabled the button until completion. A subsequent empty search cleared the list. This check did not measure live relevance or reproduce overlapping responses.

### Phase 2: Version Upgrades

The goal of phase 2 is to update the core framework versions to meet compliance. It has been moved to after phase 1 for the sake of time. In the real world this would also provide additional time to clear up the unknowns like if they need to undergo security review.

#### Phase 2 Tickets

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| BOOK-13 | Upgrade Node | To do | infra asked |
| **BOOK-17** | Upgrade Inertia | To do | infra asked |  
| **BOOK-18** | Upgrade Laravel | To do | infra asked |

### Phase 3: Search expand

Phase 3 is to expand to the additional features requested to complete the project, I would also recommend allocating some time for fixing up any additional issues found by QA or reported by users and stakeholders after phase 1.

### Phase 3 tickets

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| BOOK-14 | Look up books by writer | To do | Add the author field, restore author-only and combined title/author searches on `POST /books` after BOOK-19 and include the author in the [hashed search criteria](PLAN_book-19.md#build-the-cache-key) when supplied. |
| BOOK-6 | Subject search | To do | Users are actively requesting this feature |
| BOOK-3 | Expand book to show details | To do | see kickoff notes |
| BOOK-7 | Publish year range | To do | "books from the 90s", use first published year |
| BOOK-8 | Language filter | To do | ~~waiting on Priya~~, mvp: english / spanish/ french |  
| BOOK-9 | Pagination | To do | |
| BOOK-10 | Sort options | To do | default to newest first (per message from Priya), alphabetical is not necessary |

### Stretch Phase

- Stretch phase is for tickets that got moved out of their existing phases that we would like to complete before launch but are not necessary

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| **BOOK-22** | Persist search state in the URL | To do | Refreshing or sharing the link should restore the search terms, filters, sort order and page. |

Moved this out of Phase 1, it was a feature recommendation coming from QA but not specified as a requirement anywhere else

## Follow up

| Ticket | Title | Status | Notes |
| -------- | ------- | -------- | ------- |
| **BOOK-26** | Review BOOK-4 publication dates and frontend coverage | To do | Confirm whether the work’s first publication year is sufficient for stakeholders. If they need an edition-specific date, ask which edition to use. Frontend validation uses the installed tools to report test results without a JavaScript coverage percentage. Revisit percentage reporting if a coverage provider is approved. |
| **BOOK-27** | Validate malformed Open Library search responses | To do | Handle invalid document collections, null works, missing titles or keys and malformed author lists without crashing. Preserve valid results where possible and add regression tests. |
