<?php

namespace App;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Arr;

class BookSearch
{
    private const RESULT_LIMIT = 10;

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

    private static function criteria(array $input): array
    {
        return array_map('trim', array_filter(Arr::only($input, ['title']), 'filled'));
    }

    public static function cacheKey(array $input): string
    {
        $criteria = self::criteria($input);
        ksort($criteria);

        return 'openlibrary:search:'.hash('sha256', json_encode($criteria, JSON_THROW_ON_ERROR));
    }

    public static function parameters(array $input): array
    {
        $filters = self::criteria($input);

        if (! $filters) {
            return [];
        }

        return $filters + [
            'fields' => 'title,key,first_publish_year,number_of_pages_median,author_name,first_sentence,cover_i',
            'limit' => self::RESULT_LIMIT,
            'sort' => 'new',
        ];
    }

    public static function retryDelayMs(string $retryAfter, int $remainingMs, int $nowMs): ?int
    {
        $retryAfter = trim($retryAfter);
        if (ctype_digit($retryAfter)) {
            $delay = (int) $retryAfter * 1000;
        } else {
            $date = DateTimeImmutable::createFromFormat(DATE_RFC7231, $retryAfter, new DateTimeZone('UTC'));
            $delay = $date && $date->format(DATE_RFC7231) === $retryAfter
                ? max(0, $date->getTimestamp() * 1000 - $nowMs)
                : random_int(300, 1000);
        }

        return $delay <= $remainingMs ? $delay : null;
    }

    public static function limitedBooks(?array $books): array
    {
        return array_slice($books ?? [], 0, self::RESULT_LIMIT);
    }
}
