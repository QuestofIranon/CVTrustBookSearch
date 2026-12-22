<?php

namespace App\Http\Controllers;

use App\BookSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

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
            'author' => ['nullable', 'string'],
        ]));
        $books = [];

        if ($search) {
            $userAgent = BookSearch::userAgent(
                config('services.open_library.app_name'),
                config('services.open_library.contact_email')
            );

            if ($userAgent === null) {
                Log::warning(
                    'Open Library application name or contact email is missing or invalid. '
                    .'Sending request without a User-Agent header.'
                );

                // Guzzle adds its own User-Agent when none is configured.
                $client = Http::withRequestMiddleware(fn ($request) => $request->withoutHeader('User-Agent'));
            } else {
                $client = Http::withUserAgent($userAgent);
            }

            $response = $client->get('https://openlibrary.org/search.json', $search);

            if ($response->successful()) {
                $books = BookSearch::limitedBooks($response->json('docs'));
            }
        }

        return Inertia::render('BookSearch', [
            'books' => $books,
            'title' => $search['title'] ?? '',
        ]);
    }
}
