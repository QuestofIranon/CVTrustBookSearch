<?php

namespace App\Http\Controllers;

use App\BookSearch;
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
        $search = BookSearch::parameters($request->validate([
            'title' => ['nullable', 'string'],
            'author' => ['nullable', 'string'],
        ]));
        $books = [];

        if ($search) {
            $response = Http::get('https://openlibrary.org/search.json', $search);

            if ($response->successful()) {
                $books = BookSearch::sortedBooks($response->json('docs'));
            }
        }

        return Inertia::render('BookSearch', [
            'books' => $books,
            'title' => $search['title'] ?? '',
        ]);
    }
}
