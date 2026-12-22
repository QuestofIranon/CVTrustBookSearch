<?php

namespace Tests\Unit;

use App\BookSearch;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookSearchTest extends TestCase
{
    public static function userAgents(): array
    {
        return [
            'configured' => ['CVTrustBookSearch', 'books@example.org', 'CVTrustBookSearch (books@example.org)'],
            'explicit placeholder' => ['Library', 'hello@example.com', 'Library (hello@example.com)'],
            'trimmed name and email alias' => [' Library ', 'books+api@example.org', 'Library (books+api@example.org)'],
            'missing name' => [null, 'books@example.org', null],
            'missing email' => ['Library', null, null],
            'both missing' => [null, null, null],
            'empty name' => ['', 'books@example.org', null],
            'blank name' => ['   ', 'books@example.org', null],
            'empty email' => ['Library', '', null],
            'blank email' => ['Library', '   ', null],
            'invalid email' => ['Library', 'invalid', null],
            'non-string name' => [true, 'books@example.org', null],
            'non-string email' => ['Library', false, null],
            'name injection' => ["Library\r\nX-Extra: injected", 'books@example.org', null],
            'email injection' => ['Library', "books@example.org\r\nX-Extra: injected", null],
        ];
    }

    #[DataProvider('userAgents')]
    public function test_formats_only_valid_user_agents(mixed $name, mixed $email, ?string $expected): void
    {
        $this->assertSame($expected, BookSearch::userAgent($name, $email));
    }

    public static function filters(): array
    {
        return [
            'standard title' => [['title' => 'dune']],
            'special characters' => [['title' => 'C++ & C# 100%']],
            'unicode' => [['title' => 'Les Misérables']],
            'zero' => [['title' => '0']],
            'trimmed title' => [['title' => '  Dune  '], ['title' => 'Dune']],
            'blank author' => [['title' => 'Dune', 'author' => ' '], ['title' => 'Dune']],
        ];
    }

    #[DataProvider('filters')]
    public function test_requests_the_ten_newest_works_matching_the_filters(array $filters, ?array $expected = null): void
    {
        $query = BookSearch::parameters($filters);

        $this->assertSame($expected ?? $filters, Arr::except($query, ['fields', 'limit', 'sort']));
        $this->assertSame(10, $query['limit']);
        $this->assertSame('new', $query['sort']);
    }

    public static function blankFilters(): array
    {
        return [
            'missing' => [[]],
            'null' => [['title' => null, 'author' => null]],
            'blank' => [['title' => '  ', 'author' => '']],
            'author only' => [['author' => 'Frank Herbert']],
        ];
    }

    #[DataProvider('blankFilters')]
    public function test_blank_filters_produce_no_query(array $input): void
    {
        $this->assertSame([], BookSearch::parameters($input));
    }

    public function test_requests_only_the_seven_book_fields(): void
    {
        $query = BookSearch::parameters(['title' => 'dune']);

        $this->assertEqualsCanonicalizing([
            'title', 'key', 'first_publish_year', 'number_of_pages_median',
            'author_name', 'first_sentence', 'cover_i',
        ], explode(',', $query['fields']));
    }

    public function test_extra_input_cannot_override_the_search_defaults(): void
    {
        $input = ['title' => 'dune'];

        $overrides = ['fields' => '*', 'sort' => 'old', 'limit' => 20];
        $this->assertSame(BookSearch::parameters($input), BookSearch::parameters($input + $overrides));
    }

    public function test_cache_key_hashes_only_the_trimmed_title(): void
    {
        $key = 'openlibrary:search:'.hash('sha256', '{"title":"Dune"}');
        $this->assertSame($key, BookSearch::cacheKey([
            'title' => '  Dune  ', 'member_id' => 123, 'author' => 'Herbert', 'sort' => 'old',
        ]));
        $this->assertSame($key, BookSearch::cacheKey(BookSearch::parameters(['title' => 'Dune'])));

        foreach (['dune', 'Dune!', '0', str_repeat('本', 500)] as $title) {
            $other = BookSearch::cacheKey(['title' => $title]);
            $this->assertNotSame($key, $other);
            $this->assertMatchesRegularExpression('/^openlibrary:search:[a-f0-9]{64}$/', $other);
        }
    }

    public static function retryDelays(): array
    {
        return [
            'seconds' => [' 2 ', 3000, 2000],
            'exact budget' => ['3', 3000, 3000],
            'zero' => ['0', 1000, 0],
            'over budget' => ['1', 999, null],
            'huge delay' => [str_repeat('9', 30), 3000, null],
            'future date' => ['Thu, 01 Jan 1970 00:00:03 GMT', 3000, 1750],
            'date over budget' => ['Thu, 01 Jan 1970 00:00:03 GMT', 1700, null],
            'past date' => ['Thu, 01 Jan 1970 00:00:01 GMT', 3000, 0],
        ];
    }

    #[DataProvider('retryDelays')]
    public function test_retry_delay_respects_remaining_milliseconds(string $header, int $remaining, ?int $expected): void
    {
        $this->assertSame($expected, BookSearch::retryDelayMs($header, $remaining, 1250));
    }

    public function test_missing_or_invalid_retry_headers_use_a_bounded_random_delay(): void
    {
        foreach (['', '-1', '1.5', 'tomorrow', 'Thu, 32 Jan 1970 00:00:00 GMT'] as $header) {
            $delay = BookSearch::retryDelayMs($header, 3000, 1250);
            $this->assertGreaterThanOrEqual(300, $delay);
            $this->assertLessThanOrEqual(1000, $delay);
            $this->assertNull(BookSearch::retryDelayMs($header, 299, 1250));
        }
    }

    public static function results(): array
    {
        $book = [
            'title' => 'Zeta',
            'key' => '/works/OL1W',
            'first_publish_year' => 1990,
            'number_of_pages_median' => 288,
            'author_name' => ['Terry Pratchett', 'Neil Gaiman'],
            'first_sentence' => ['It was a nice day.'],
            'cover_i' => 123,
        ];
        $other = ['title' => 'Alpha', 'key' => '/works/OL2W'];
        $older = $other + ['first_publish_year' => 1965];
        $sameYear = $other + ['first_publish_year' => 1990];
        $duplicateTitles = [$book, ['key' => '/works/OL3W', 'title' => $book['title']]];
        $ten = array_map(fn ($id) => ['key' => "/works/OL{$id}W", 'title' => "Book {$id}"], range(1, 10));

        return [
            'newest first' => [[$book, $older], [$book, $older]],
            'same year' => [[$book, $sameYear], [$book, $sameYear]],
            'missing year' => [[$other, $book], [$other, $book]],
            'exactly ten' => [$ten, $ten],
            'same title, distinct keys' => [$duplicateTitles, $duplicateTitles],
            'oversized response' => [[...$ten, ['key' => '/works/OL11W', 'title' => 'Alpha']], $ten],
            'complete metadata' => [[$book], [$book]],
            'missing optional metadata' => [[$other], [$other]],
            'empty results' => [[], []],
            'missing results' => [null, []],
        ];
    }

    #[DataProvider('results')]
    public function test_keeps_the_first_ten_books_in_api_order_with_metadata(?array $books, array $expected): void
    {
        $this->assertSame($expected, BookSearch::limitedBooks($books));
    }
}
