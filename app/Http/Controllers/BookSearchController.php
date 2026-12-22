<?php

namespace App\Http\Controllers;

use App\BookSearch;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Inertia\Inertia;
use Throwable;

class BookSearchController extends Controller
{
    public function index()
    {
        return Inertia::render('BookSearch', [
            'books' => [],
            'title' => '',
        ]);
    }

    public function search(Request $request)
    {
        $search = BookSearch::parameters($request->validate([
            'title' => ['nullable', 'string'],
            'author' => ['nullable', 'string', 'prohibited'],
        ]));

        return Inertia::render('BookSearch', [
            'books' => $search ? $this->books($search) : [],
            'title' => $search['title'] ?? '',
        ]);
    }

    private function books(array $search): array
    {
        $key = BookSearch::cacheKey($search);
        try {
            $cached = Cache::get($key);
        } catch (Throwable) {
            Log::warning('Book search cache read failed.');

            return $this->fetchBooks($search) ?? [];
        }

        if ($cached !== null) {
            return $cached;
        }

        $books = $this->fetchBooks($search);
        if ($books === null) {
            return [];
        }

        try {
            $stored = Cache::put($key, $books, now()->addHours(3));
        } catch (Throwable) {
            $stored = false;
        }
        if (! $stored) {
            Log::warning('Book search cache write failed.');
        }

        return $books;
    }

    // A failed search must stay distinct from a cacheable empty list.
    private function fetchBooks(array $search): ?array
    {
        $client = $this->client();
        $remainingMs = 3000;

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $response = $client->get('https://openlibrary.org/search.json', $search);
            if ($response->status() !== 429 || $attempt === 3) {
                break;
            }

            $delay = BookSearch::retryDelayMs($response->header('Retry-After'), $remainingMs, now()->getTimestampMs());
            if ($delay === null) {
                return null;
            }
            if ($delay > 0) {
                Sleep::for($delay)->milliseconds();
                $remainingMs -= $delay;
            }
        }

        // Decode objects separately so an invalid docs object cannot look like an empty list.
        $docs = $response->successful() ? ($response->object()->docs ?? null) : null;
        if (! is_array($docs)) {
            return null;
        }

        $books = BookSearch::limitedBooks($docs);
        foreach ($books as $index => $book) {
            if (! is_object($book)) {
                return null;
            }
            $books[$index] = (array) $book;
        }

        return $books;
    }

    private function client(): PendingRequest
    {
        $userAgent = BookSearch::userAgent(
            config('services.open_library.app_name'),
            config('services.open_library.contact_email')
        );

        if ($userAgent !== null) {
            return Http::withUserAgent($userAgent);
        }

        Log::warning(
            'Open Library application name or contact email is missing or invalid. '
            .'Sending request without a User-Agent header.'
        );

        // Guzzle adds its own User-Agent when none is configured.
        return Http::withRequestMiddleware(fn ($request) => $request->withoutHeader('User-Agent'));
    }
}
