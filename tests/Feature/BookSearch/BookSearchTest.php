<?php

namespace Tests\Feature\BookSearch;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false, 'services.open_library' => []]);
        Http::preventStrayRequests();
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
            'author only' => [['author' => 'Frank Herbert']],
            'combined' => [['title' => 'Good Omens', 'author' => 'Pratchett & Gaiman']],
            'blank author' => [['title' => '  Dune  ', 'author' => '  '], 'Dune', ['title' => 'Dune']],
            'blank title' => [['title' => ' ', 'author' => '  Austen  '], 'Emma', ['author' => 'Austen']],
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
        config([
            'services.open_library.app_name' => 'TestLibrary',
            'services.open_library.contact_email' => 'books@example.org',
        ]);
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

        $this->post(route('books.search'), ['title' => 'a'])
            ->assertInertia(fn (Assert $page) => $page->where('books', [$book, $other]));

        Http::assertSentCount(1);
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
    }

    public static function unusableResponses(): array
    {
        $error = ['message' => 'Upstream failure', 'docs' => [['key' => '/works/OL1W', 'title' => 'Unexpected work']]];

        return [
            'missing documents' => [200, ['numFound' => 0]],
            'null documents' => [200, ['docs' => null]],
            'invalid JSON' => [200, '{"docs":'],
            'rate limited' => [429, $error],
            'internal error' => [500, $error],
            'bad gateway' => [502, $error],
            'service unavailable' => [503, $error],
            'gateway timeout' => [504, $error],
        ];
    }

    #[DataProvider('unusableResponses')]
    public function test_unusable_responses_do_not_expose_upstream_data(int $status, array|string $body): void
    {
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response($body, $status)]);

        $this->post(route('books.search'), ['title' => 'Dune'])
            ->assertDontSee('Upstream failure')
            ->assertInertia(fn (Assert $page) => $page->where('books', []));

        Http::assertSentCount(1);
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

        $this->post(route('books.search'), $input)
            ->assertInertia(fn (Assert $page) => $page->where('books', [])->where('title', ''));

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }

    public static function invalidSearches(): array
    {
        return [
            'title' => [['title' => ['dune'], 'author' => 'Herbert'], ['title']],
            'author' => [['title' => 'dune', 'author' => 123], ['author']],
            'both' => [['title' => ['dune'], 'author' => 123], ['title', 'author']],
        ];
    }

    #[DataProvider('invalidSearches')]
    public function test_invalid_search_inputs_are_rejected_before_calling_open_library(array $input, array $errors): void
    {
        Http::fake();

        $this->post(route('books.search'), $input)->assertSessionHasErrors($errors);

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }
}
