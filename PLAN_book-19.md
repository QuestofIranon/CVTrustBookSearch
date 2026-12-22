# BOOK-19 Planning

**BOOK-19 · Done** — Reduce repeated Open Library searches and retry HTTP 429 within a fixed budget. [BOOK-23](PLAN.md#phase-1-tickets) owns the generic error message if a search still fails.

## Context

The [handoff](HANDOFF.md#1-note-from-marcus) records HTTP 429 responses during the leadership demo. We do not know the expected traffic or how often members repeat searches.

[Open Library](https://openlibrary.org/developers/api) recommends caching and publishes a limit of one request per second for unidentified requests and three for identified requests. BOOK-16 sends a User-Agent only when both the application name and contact email are valid. Preserve that behavior and its warning once per outgoing search, including searches that need retries.

## Implementation plan

### Cache public title results

1. Limit `POST /books` to title searches. In [BookSearchController](app/Http/Controllers/BookSearchController.php), reject a nonblank `author` with a validation error before any cache or HTTP work, even when a title is supplied. Pass only the validated title to [BookSearch::parameters()](app/BookSearch.php#L26). Blank searches still make no requests.
2. Use Laravel's configured cache store. Generate the key once per search with `BookSearch::cacheKey()` and reuse it for reads and writes.
3. On a hit, return the cached books without contacting Open Library. On a miss, run the existing search with the retry rules below. Cache only successful public book lists for **three hours**, preserving the first ten works in API order and their metadata. A valid `docs: []` is a cacheable empty result. Skip failed requests, invalid JSON and missing or invalid document collections. BOOK-27 owns detailed work validation.
4. Build the Inertia response separately for each request. Never cache a full page, user data, request headers or upstream error payloads.
5. If a cache read fails, log a warning and continue directly to Open Library without using the cache again for that search. If a write fails, log a warning and return the books already fetched. Keep cache error handling separate from HTTP errors so a write failure never repeats a search.

**Keep personal information out of logs.** Use fixed backend warnings identifying only the failed operation. Never log member names, emails, IDs, other personal information, search terms, cache keys, raw exceptions or request and response bodies. A normal cache miss needs no warning.

### Build the cache key

- Build an associative array of supported, validated criteria. For BOOK-19 this contains only the trimmed title, for example `['title' => 'Dune']`. Preserve case, punctuation and Unicode. Exclude other request fields, member data and fixed Open Library parameters.
- Sort the array by field name with `ksort()`, encode it as JSON and hash the result with PHP's built-in SHA-256. Prefix the hexadecimal digest with `openlibrary:search:`.
- When a new filter becomes available, add its validated value to the same array when present. Omit unused filters so a title-only search keeps its existing key. Sorting makes the key independent of the order in which criteria arrive.

### Retry HTTP 429

- Allow **three HTTP attempts total**, including the initial request. Retry only HTTP 429. Stop on success or any other response.
- Read [Retry-After](https://www.rfc-editor.org/rfc/rfc9110.html#section-10.2.3) from each retryable 429. Accept whole seconds or a GMT HTTP date and calculate the delay from the current time. If the header is missing or invalid, draw a fresh random delay from 300 to 1,000 milliseconds inclusive for that retry.
- Allow **3 seconds of cumulative waiting per search**. If the requested delay exceeds the remaining budget, stop immediately. Never shorten the delay to retry early. Stop after the last attempt without sleeping again. HTTP request time is separate from the waiting budget.
- Treat an unresolved 429 as a failed search and keep it out of the results cache. Return the existing title and empty book list without a message until BOOK-23 adds generic failure feedback. BOOK-24 handles successful searches with no matches. BOOK-19 requires no Vue changes.

## Test plan

Use data providers in [unit tests](tests/Unit/BookSearchTest.php) and [feature tests](tests/Feature/BookSearch/BookSearchTest.php). Use Laravel's array cache, HTTP fakes with stray requests blocked, fake sleep, controlled time and a log spy. Simulate cache failures in tests. No live services or real waits.

| Case | Expected result |
| --- | --- |
| Repeat a title before and after expiry | One outbound search within three hours, then a fresh request. Preserve ordering, metadata and valid empty lists. |
| Hashed title key | `Dune` and `  Dune  ` share a key. Verify the prefix and the SHA-256 digest of `{"title":"Dune"}`. Long and Unicode titles produce the same fixed key length. |
| Criteria isolation | Changing case or punctuation changes the key. Extra request fields leave it unchanged. When a second filter is enabled, test that changing its value changes the key and reordering fields preserves it. |
| Different titles, special characters and blank inputs | Distinct titles stay separate. A blank author does not change a title search. Blank searches make no calls. |
| Author alone or with a title | Replace the existing successful route cases with validation assertions. Confirm no cache access or HTTP calls, even if the title is already cached. |
| Cache read or write fails | Search still succeeds, with no duplicate HTTP call. Assert the exact static warning and absence of personal data or search criteria. |
| 429 then success | Honor numeric and HTTP-date delays, including a changed delay on the second 429. Cache only the successful result. Preserve BOOK-16 headers and warning count. |
| Repeated 429 with missing or malformed Retry-After | Verify two independently chosen waits of 300–1,000 milliseconds and exactly three attempts. Both draws may have the same value. |
| Budget boundaries | Delays of 1 and 2 seconds allow attempt three. Two 2-second delays stop the search after attempt two without a second wait. An initial 4-second delay stops the search after attempt one with no wait. |
| Failed or malformed responses | No cached failure or exposed upstream payload. A later search can succeed. Other HTTP errors get one attempt. |

### Validation results

- The Docker PHP suite passed 133 tests with 1,020 assertions. The focused search run passed 95 tests with 933 assertions. HTTP calls and retry waits were faked.
- PCOV measured 28/28 executable lines in `BookSearch` and 60/60 in `BookSearchController`. The project's `DiffCoverage` helper checked the working-tree diff against the search Clover report. All 65 changed executable lines were covered (100%, minimum 80%).
- Pint passed on all four changed PHP files. Vitest passed all 29 frontend tests.

## Decision log

- Cap retry waits at 3 seconds total to keep searches responsive while respecting Open Library's requested delay.
- Randomize each fallback delay to reduce the chance that concurrent callers retry together. Track the remaining budget in milliseconds and stop if the next delay will not fit.
- Use the existing Laravel cache abstraction. The default database store is configured and Docker supplies no Memcached server. Three hours is an initial freshness assumption.
- Keep failed searches separate from valid empty lists until the page is rendered. Only valid lists enter the cache. Cache warnings contain the operation alone. A full database outage can still affect sessions independently of cache error handling.
- The [form](resources/js/Pages/BookSearch.vue) exposes only title search. BOOK-19 supersedes BOOK-1's decision to accept author searches on this route. BOOK-14 will restore author support alongside the UI and update cache keys. Keep author metadata in results.
- Hash the named criteria to keep key length fixed and raw titles out of cache keys. Laravel's database store adds a prefix but leaves plain keys readable. Future filters can use the same key format.
- Keep the MVP small while traffic is unknown. Defer distributed locks, shared cooldowns, configurable throttling and extra cache infrastructure. Concurrent misses can still exceed provider limits.
- Leave telemetry for a separate ticket. Revisit request bundling, individual book caching, browser caching or bulk downloads only if usage warrants them. Google Books integration remains outside this phase.

## Alternatives considered

The MVP combines three-hour search caching with bounded retries. The options below remain available if usage data shows where that approach falls short.

### Memcached or Redis

An in-memory store could reduce database traffic and speed up cache hits. The Docker image includes the Memcached PHP extension, but running a server would require additional infrastructure. Both options need a memory budget. Evictions could increase requests to Open Library, and a database fallback would add another failure path. Revisit the configured Laravel store if cache queries become a measurable bottleneck.

### Cache individual books

Different searches can return the same work. If BOOK-3 eventually needs a separate detail request, caching each work for 24 hours to one week could save repeated lookups, assuming the metadata changes infrequently. Today the search response already includes the requested details. Separate entries would duplicate data, and fetching missing details individually could increase API traffic.

### Bundle requests or coordinate retries

Combining requests could help if many searches overlap. We do not yet know how often that happens or which queries could be combined while preserving each search's top ten results. If simultaneous requests for the same uncached title are common, a shared lock could let one request populate the cache for the others.

Different titles can still exceed the provider limit, and callers receiving the same `Retry-After` may retry together. Revisit a shared cooldown or outbound throttling if bursts continue to cause 429s. These options require coordination across workers and can delay unrelated searches.

### Cache between the browser and the application

Reusing public results in the browser could avoid a round trip to Laravel for repeated searches. This adds a second expiry policy and requires careful separation of public data from authenticated page content. Revisit if repeat visits remain slow. Full Inertia responses must stay out of shared caches.

### Host Open Library bulk data

As a last resort, importing [Open Library data dumps](https://openlibrary.org/developers/api) and serving searches locally would remove the live search API limit for those queries. We would have to store, index and refresh the data ourselves. Consider this only if sustained demand exceeds what caching and request controls can handle. A future provider change could also make that investment short-lived. The [handoff](HANDOFF.md#3-slack-thread-book-search-pasted) explicitly defers Google Books integration.
