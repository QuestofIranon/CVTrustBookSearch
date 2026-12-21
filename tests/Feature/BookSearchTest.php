<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['inertia.ssr.enabled' => false]);
        Http::preventStrayRequests();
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
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => []])]);

        $this->post(route('books.search'), $input)
            ->assertInertia(fn (Assert $page) => $page
                ->component('BookSearch')
                ->where('title', $input['title'] ?? '')
                ->where('books', []));

        Http::assertSentCount(1);
        [$request] = Http::recorded()->first();
        $this->assertSame('GET', $request->method());
        parse_str(parse_url($request->url(), PHP_URL_QUERY), $query);
        $this->assertEquals($input, Arr::except($query, ['fields', 'limit']));
        $this->assertSame('10', $query['limit']);
        $this->assertEqualsCanonicalizing([
            'title', 'key', 'first_publish_year', 'number_of_pages_median',
            'author_name', 'first_sentence', 'cover_i',
        ], explode(',', $query['fields']));
    }

    public function test_search_returns_sorted_books_with_and_without_details(): void
    {
        $book = [
            'title' => 'Dune',
            'key' => '/works/OL1W',
            'first_publish_year' => 1965,
            'number_of_pages_median' => 412,
            'author_name' => ['Frank Herbert'],
            'first_sentence' => ['A beginning is a very delicate time.'],
            'cover_i' => 123,
        ];
        $other = ['title' => 'Dune Messiah', 'key' => '/works/OL2W'];
        Http::fake(['https://openlibrary.org/search.json?*' => Http::response(['docs' => [$other, $book]])]);

        $this->post(route('books.search'), ['title' => 'dune'])
            ->assertInertia(fn (Assert $page) => $page->where('books', [$book, $other]));

        Http::assertSentCount(1);
    }

    public function test_blank_search_skips_open_library(): void
    {
        Http::fake();

        $this->post(route('books.search'), ['title' => '  ', 'author' => ''])
            ->assertInertia(fn (Assert $page) => $page->where('books', [])->where('title', ''));

        Http::assertNothingSent();
    }

    public function test_invalid_search_inputs_are_rejected_before_calling_open_library(): void
    {
        Http::fake();

        $this->post(route('books.search'), ['title' => ['dune'], 'author' => 123])
            ->assertSessionHasErrors(['title', 'author']);

        Http::assertNothingSent();
    }
}
