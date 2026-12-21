<?php

namespace App;

use Illuminate\Support\Arr;

class BookSearch
{
    public static function userAgent(mixed $appName, mixed $email): ?string
    {
        if (
            ! is_string($appName)
            || trim($appName) === ''
            || preg_match('/[\x00-\x1F\x7F]/', $appName)
            || ! is_string($email)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return null;
        }

        return trim($appName)." ({$email})";
    }

    public static function parameters(array $input): array
    {
        $filters = array_filter(Arr::only($input, ['title', 'author']), 'filled');

        if (! $filters) {
            return [];
        }

        return $filters + [
            'fields' => 'title,key,first_publish_year,number_of_pages_median,author_name,first_sentence,cover_i',
            'limit' => 10,
        ];
    }

    public static function sortedBooks(?array $books): array
    {
        return collect($books)->sortBy('title')->values()->all();
    }
}
