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
            'author only' => [['author' => 'Frank Herbert']],
            'title and author' => [['title' => 'Dune', 'author' => 'Frank Herbert']],
        ];
    }

    #[DataProvider('filters')]
    public function test_preserves_search_filters(array $filters): void
    {
        $query = BookSearch::parameters($filters);

        $this->assertSame($filters, Arr::except($query, ['fields', 'limit']));
    }

    public function test_blank_filters_produce_no_query(): void
    {
        $this->assertSame([], BookSearch::parameters(['title' => '  ', 'author' => '']));
    }

    public function test_requests_only_the_seven_book_fields(): void
    {
        $query = BookSearch::parameters(['title' => 'dune']);

        $this->assertEqualsCanonicalizing([
            'title', 'key', 'first_publish_year', 'number_of_pages_median',
            'author_name', 'first_sentence', 'cover_i',
        ], explode(',', $query['fields']));
    }

    public function test_limits_results_to_ten_books(): void
    {
        $this->assertSame(10, BookSearch::parameters(['title' => 'dune'])['limit']);
    }

    public function test_extra_input_cannot_request_additional_fields(): void
    {
        $input = ['title' => 'dune'];

        $this->assertSame(BookSearch::parameters($input), BookSearch::parameters($input + ['fields' => '*']));
    }

    public static function results(): array
    {
        $book = [
            'title' => 'Good Omens',
            'key' => '/works/OL1W',
            'first_publish_year' => 1990,
            'number_of_pages_median' => 288,
            'author_name' => ['Terry Pratchett', 'Neil Gaiman'],
            'first_sentence' => ['It was a nice day.'],
            'cover_i' => 123,
        ];
        $other = ['title' => 'Dune', 'key' => '/works/OL2W'];

        return [
            'alphabetical order' => [[$book, $other], [$other, $book]],
            'complete metadata' => [[$book], [$book]],
            'missing optional metadata' => [[$other], [$other]],
            'empty results' => [[], []],
        ];
    }

    #[DataProvider('results')]
    public function test_sorts_books_without_changing_metadata(array $books, array $expected): void
    {
        $this->assertSame($expected, BookSearch::sortedBooks($books));
    }
}
