<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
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
        $title = $request->input('title');
        $author = $request->input('author');
        $books = [];

        if ($title || $author) {
            $url = 'https://openlibrary.org/search.json?';

            if ($title) {
                $url .= 'title='.$title;
                if ($author) {
                    $url .= '&author='.$author;
                }
            } else {
                if ($author) {
                    $url .= 'author='.$author;
                }
            }

            // only grab what we need, the full response is huge
            $url .= '&fields=title,key&limit=10';

            $response = Http::get($url);

            if ($response->successful()) {
                $books = collect($response->json('docs'))
                    ->sortBy('title')
                    ->values()
                    ->all();
            }
        }

        return Inertia::render('BookSearch', [
            'books' => $books,
            'title' => $title,
        ]);
    }
}
