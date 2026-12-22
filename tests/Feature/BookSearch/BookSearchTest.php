<?php

namespace Tests\Feature\BookSearch;

use App\BookSearch;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'inertia.ssr.enabled' => false,
            'services.open_library.app_name' => 'TestLibrary',
            'services.open_library.contact_email' => 'books@example.org',
        ]);
        Http::preventStrayRequests();
        Sleep::fake();
        Log::spy();
    }

    public function test_initial_page_is_empty_without_contacting_open_library(): void
    {
        Http::fake();

        $this->get(route('books.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookSearch')
                ->where('title', '')
                ->where('books', []));

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }

    public static function searches(): array
    {
        return [
            'plain title' => [['title' => 'dune'], 'Dune'],
            'ampersand' => [['title' => 'Pride & Prejudice'], 'Pride & Prejudice'],
            'plus' => [['title' => 'C++ Primer']],
            'percent' => [['title' => '100% Effective']],
            'hash' => [['title' => 'Fahrenheit #451']],
            'unicode' => [['title' => 'Les Misérables']],
            'zero' => [['title' => '0']],
            'blank author' => [['title' => '  Dune  ', 'author' => '  '], 'Dune', ['title' => 'Dune']],
            'ignored overrides' => [
                ['title' => 'Dune', 'fields' => '*', 'sort' => 'old', 'limit' => 99],
                'Dune',
                ['title' => 'Dune'],
            ],
        ];
    }

    #[DataProvider('searches')]
    public function test_search_sends_the_expected_query_and_returns_matches(
        array $input,
        ?string $match = null,
        ?array $expectedFilters = null,
    ): void {
        $expectedFilters ??= $input;
        $books = $match === null ? [] : [['key' => '/works/OL1W', 'title' => $match]];
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => $books])]);

        $this->post(route('books.search'), $input)
            ->assertDontSee('TestLibrary')
            ->assertDontSee('books@example.org')
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookSearch')
                ->where('title', $expectedFilters['title'] ?? '')
                ->where('books', $books));

        Http::assertSentCount(1);
        Log::shouldNotHaveReceived('warning');
        [$request] = Http::recorded()->first();
        $this->assertSame(['TestLibrary (books@example.org)'], $request->header('User-Agent'));
        $this->assertSame('GET', $request->method());
        parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
        $this->assertSame($expectedFilters, Arr::except($query, ['fields', 'limit', 'sort']));
        $this->assertSame('10', $query['limit']);
        $this->assertSame('new', $query['sort']);
        $this->assertEqualsCanonicalizing([
            'title', 'key', 'first_publish_year', 'number_of_pages_median',
            'author_name', 'first_sentence', 'cover_i',
        ], explode(',', $query['fields']));
    }

    public static function invalidIdentification(): array
    {
        return [
            'missing name' => [null, 'books@example.org'],
            'missing email' => ['TestLibrary', null],
            'both missing' => [null, null],
            'invalid email' => ['TestLibrary', 'invalid'],
            'invalid name' => ["Test\r\nX-Extra: injected", 'books@example.org'],
        ];
    }

    #[DataProvider('invalidIdentification')]
    public function test_search_continues_without_a_user_agent_and_warns_once(?string $name, ?string $email): void
    {
        config([
            'services.open_library.app_name' => $name,
            'services.open_library.contact_email' => $email,
        ]);
        $books = [['title' => 'Dune', 'key' => '/works/OL1W']];
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => $books])]);

        $this->post(route('books.search'), [
            'title' => 'dune',
            'member_id' => 'synthetic-member',
            'email' => 'member@example.org',
        ])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));

        Http::assertSentCount(1);
        [$request] = Http::recorded()->first();
        $this->assertFalse($request->toPsrRequest()->hasHeader('User-Agent'));
        $this->assertStringNotContainsString('synthetic-member', urldecode($request->url()));
        $this->assertStringNotContainsString('member@example.org', urldecode($request->url()));
        Log::shouldHaveReceived('warning')->once();
        Log::shouldHaveReceived('warning')->with(
            'Open Library application name or contact email is missing or invalid. Sending request without a User-Agent header.'
        );
    }

    public function test_search_preserves_newest_first_order_and_optional_details(): void
    {
        $book = [
            'title' => 'Zeta',
            'key' => '/works/OL1W',
            'first_publish_year' => 1965,
            'number_of_pages_median' => 412,
            'author_name' => ['Frank Herbert'],
            'first_sentence' => ['A beginning is a very delicate time.'],
            'cover_i' => 123,
        ];
        $other = ['title' => 'Alpha', 'key' => '/works/OL2W', 'first_publish_year' => 1950];
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => [$book, $other]])]);

        foreach (['a', '  a  '] as $title) {
            $this->post(route('books.search'), ['title' => $title])
                ->assertInertia(fn (Assert $page) => $page->where('books', [$book, $other]));
        }

        Http::assertSentCount(1);
        $this->assertSame([$book, $other], Cache::get(BookSearch::cacheKey(['title' => 'a'])));
    }

    public static function resultCounts(): array
    {
        return ['exactly ten' => [10], 'oversized' => [11]];
    }

    #[DataProvider('resultCounts')]
    public function test_search_keeps_the_first_ten_works_in_order(int $count): void
    {
        $docs = array_map(fn ($id) => ['key' => "/works/OL{$id}W", 'title' => "Book {$id}"], range(1, $count));
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => $docs])]);

        $this->post(route('books.search'), ['title' => 'book'])
            ->assertInertia(fn (Assert $page) => $page->where('books', array_slice($docs, 0, 10)));
        $this->assertSame(array_slice($docs, 0, 10), Cache::get(BookSearch::cacheKey(['title' => 'book'])));
    }

    public function test_empty_results_are_cached_for_three_hours_and_isolated_by_title(): void
    {
        $this->freezeSecond();
        $books = [['title' => 'Dune', 'key' => '/works/OL1W']];
        Http::fakeSequence()->push(['docs' => []])->push(['docs' => $books])->push(['docs' => $books]);

        $this->post(route('books.search'), ['title' => 'Dune!'])
            ->assertInertia(fn (Assert $page) => $page->where('books', []));
        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));

        $this->travel(10799)->seconds();
        $this->post(route('books.search'), ['title' => 'Dune!', 'member_id' => 'synthetic-member'])
            ->assertInertia(fn (Assert $page) => $page->where('books', []));
        Http::assertSentCount(2);

        $this->travel(1)->second();
        $this->post(route('books.search'), ['title' => 'Dune!'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));
        Http::assertSentCount(3);
    }

    public static function cacheFailures(): array
    {
        return [
            'read throws' => ['read', true],
            'write throws' => ['write', true],
            'write returns false' => ['write', false],
        ];
    }

    #[DataProvider('cacheFailures')]
    public function test_cache_failure_logs_a_safe_warning_and_returns_the_search_once(string $operation, bool $throws): void
    {
        $books = [['title' => 'Dune', 'key' => '/works/OL1W']];
        Http::fakeSequence()->push(['docs' => $books]);
        $exception = new RuntimeException('Dune synthetic-member member@example.org');
        if ($operation === 'read') {
            Cache::shouldReceive('get')->once()->andThrow($exception);
            Cache::shouldReceive('put')->never();
        } else {
            Cache::shouldReceive('get')->once()->andReturnNull();
            $write = Cache::shouldReceive('put')->once();
            $throws ? $write->andThrow($exception) : $write->andReturnFalse();
        }

        $this->post(route('books.search'), ['title' => 'Dune', 'member_id' => 'synthetic-member'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));

        Http::assertSentCount(1);
        Log::shouldHaveReceived('warning')->once()->with("Book search cache {$operation} failed.");
        Log::shouldHaveReceived('warning')->once();
    }

    public static function retrySequences(): array
    {
        return [
            'date then seconds' => [['Thu, 01 Jan 1970 00:00:01 GMT', '2'], [1000, 2000], true],
            'zero delay' => [['0'], [], true],
            'exact limit' => [['3'], [3000], true],
            'initial wait too long' => [['4'], [], false],
            'remaining budget exceeded' => [['2', '2'], [2000], false],
            'attempt limit reached' => [['1', '1', '1'], [1000, 1000], false],
        ];
    }

    #[DataProvider('retrySequences')]
    public function test_retries_respect_each_header_and_cache_only_successes(array $headers, array $waits, bool $success): void
    {
        $this->travelTo(now()->setTimestamp(0)->startOfSecond());
        $books = [['title' => 'Dune', 'key' => '/works/OL1W']];
        $sequence = Http::fakeSequence();
        foreach ($headers as $header) {
            $sequence->push(['message' => 'Upstream failure', 'docs' => $books], 429, ['Retry-After' => $header]);
        }
        $sequence->push(['docs' => $books]);

        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertDontSee('Upstream failure')
            ->assertInertia(fn (Assert $page) => $page->where('books', $success ? $books : [])->where('title', 'Dune'));
        Http::assertSentCount(count($headers) + (int) $success);
        Sleep::assertSequence(array_map(fn ($delay) => Sleep::for($delay)->milliseconds(), $waits));
        foreach (Http::recorded() as [$request]) {
            $this->assertSame(['TestLibrary (books@example.org)'], $request->header('User-Agent'));
        }

        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));
        Http::assertSentCount(count($headers) + 1);
        Log::shouldNotHaveReceived('warning');
    }

    public function test_missing_and_invalid_retry_headers_use_bounded_waits_and_warn_only_once_for_missing_identity(): void
    {
        config(['services.open_library' => []]);
        Http::fakeSequence()
            ->push([], 429)
            ->push([], 429, ['Retry-After' => 'invalid'])
            ->push(['docs' => []]);

        foreach (['Dune', '  Dune  '] as $title) {
            $this->post(route('books.search'), ['title' => $title])
                ->assertInertia(fn (Assert $page) => $page->where('books', []));
        }

        Http::assertSentCount(3);
        Sleep::assertSleptTimes(2);
        Sleep::assertSlept(fn ($wait) => $wait->totalMilliseconds >= 300 && $wait->totalMilliseconds <= 1000, 2);
        foreach (Http::recorded() as [$request]) {
            $this->assertFalse($request->toPsrRequest()->hasHeader('User-Agent'));
        }
        Log::shouldHaveReceived('warning')->once();
    }

    public static function unusableResponses(): array
    {
        $error = ['message' => 'Upstream failure', 'docs' => [['key' => '/works/OL1W', 'title' => 'Unexpected work']]];

        return [
            'missing documents' => [200, ['numFound' => 0]],
            'null documents' => [200, ['docs' => null]],
            'invalid JSON' => [200, '{"docs":'],
            'string documents' => [200, ['docs' => 'invalid']],
            'object documents' => [200, '{"docs":{}}'],
            'null work' => [200, ['docs' => [null]]],
            'internal error' => [500, $error],
            'bad gateway' => [502, $error],
            'service unavailable' => [503, $error],
            'gateway timeout' => [504, $error],
        ];
    }

    #[DataProvider('unusableResponses')]
    public function test_unusable_responses_do_not_expose_upstream_data(int $status, array|string $body): void
    {
        $books = [['title' => 'Dune', 'key' => '/works/OL1W']];
        Http::fakeSequence()->push($body, $status)->push(['docs' => $books]);

        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertDontSee('Upstream failure')
            ->assertInertia(fn (Assert $page) => $page->where('books', []));

        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));
        Http::assertSentCount(2);
    }

    public static function blankSearches(): array
    {
        return [
            'missing' => [[]],
            'null' => [['title' => null, 'author' => null]],
            'whitespace' => [['title' => '  ', 'author' => "\t"]],
        ];
    }

    #[DataProvider('blankSearches')]
    public function test_blank_search_skips_open_library(array $input): void
    {
        Http::fake();
        Cache::shouldReceive('get', 'put')->never();

        $this->post(route('books.search'), $input)
            ->assertInertia(fn (Assert $page) => $page->where('books', [])->where('title', ''));

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }

    public static function invalidSearches(): array
    {
        return [
            'title' => [['title' => ['dune']], ['title']],
            'author only' => [['author' => 'Frank Herbert'], ['author']],
            'combined' => [['title' => 'Dune', 'author' => 'Frank Herbert'], ['author']],
            'blank title' => [['title' => ' ', 'author' => '  Austen  '], ['author']],
            'author' => [['title' => 'dune', 'author' => 123], ['author']],
            'both' => [['title' => ['dune'], 'author' => 123], ['title', 'author']],
        ];
    }

    #[DataProvider('invalidSearches')]
    public function test_invalid_search_inputs_are_rejected_before_calling_open_library(array $input, array $errors): void
    {
        Http::fake();
        Cache::shouldReceive('get', 'put')->never();

        $this->post(route('books.search'), $input)->assertSessionHasErrors($errors);

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }
}
