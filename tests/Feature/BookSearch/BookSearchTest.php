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

    public static function searches(): array
    {
        return [
            'plain title' => [['title' => 'dune']],
            'ampersand' => [['title' => 'Pride & Prejudice']],
            'plus' => [['title' => 'C++ Primer']],
            'percent' => [['title' => '100% Effective']],
            'hash' => [['title' => 'Fahrenheit #451']],
            'unicode' => [['title' => 'Les Misérables']],
            'zero' => [['title' => '0']],
            'author only' => [['author' => 'Frank Herbert']],
            'combined' => [['title' => 'Good Omens', 'author' => 'Pratchett & Gaiman']],
        ];
    }

    #[DataProvider('searches')]
    public function test_search_sends_the_complete_query_and_handles_no_matches(array $input): void
    {
        config([
            'services.open_library.app_name' => 'TestLibrary',
            'services.open_library.contact_email' => 'books@example.org',
        ]);
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => []])]);

        $this->post(route('books.search'), $input)
            ->assertDontSee('TestLibrary')
            ->assertDontSee('books@example.org')
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookSearch')
                ->where('title', $input['title'] ?? '')
                ->where('books', []));

        Http::assertSentCount(1);
        Log::shouldNotHaveReceived('warning');
        [$request] = Http::recorded()->first();
        $this->assertSame(['TestLibrary (books@example.org)'], $request->header('User-Agent'));
        $this->assertSame('GET', $request->method());
        parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
        $this->assertEquals($input, Arr::except($query, ['fields', 'limit', 'sort']));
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

        $this->post(route('books.search'), ['title' => 'dune'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $books));

        Http::assertSentCount(1);
        [$request] = Http::recorded()->first();
        $this->assertFalse($request->toPsrRequest()->hasHeader('User-Agent'));
        Log::shouldHaveReceived('warning')->once()->with(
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

    public function test_search_limits_an_oversized_response_to_the_first_ten_works(): void
    {
        $ten = array_map(fn ($id) => ['key' => "/works/OL{$id}W", 'title' => "Book {$id}"], range(1, 10));
        $docs = [...$ten, ['key' => '/works/OL11W', 'title' => 'Another Book']];
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => $docs])]);

        $this->post(route('books.search'), ['title' => 'book'])
            ->assertInertia(fn (Assert $page) => $page->where('books', $ten));
    }

    public function test_blank_search_skips_open_library(): void
    {
        Http::fake();

        $this->post(route('books.search'), ['title' => '  ', 'author' => ''])
            ->assertInertia(fn (Assert $page) => $page->where('books', [])->where('title', ''));

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }

    public function test_invalid_search_inputs_are_rejected_before_calling_open_library(): void
    {
        Http::fake();

        $this->post(route('books.search'), ['title' => ['dune'], 'author' => 123])
            ->assertSessionHasErrors(['title', 'author']);

        Http::assertNothingSent();
        Log::shouldNotHaveReceived('warning');
    }
}
