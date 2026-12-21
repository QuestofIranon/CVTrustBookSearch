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
        $search = array_filter($request->validate([
            'title' => ['nullable', 'string'],
            'author' => ['nullable', 'string'],
        ]), 'filled');
        $books = [];

        if ($search) {
            $response = Http::get('https://openlibrary.org/search.json', $search + [
                'fields' => 'title,key,first_publish_year,number_of_pages_median,author_name,first_sentence,cover_i',
                'limit' => 10,
            ]);

            if ($response->successful()) {
                $books = collect($response->json('docs'))
                    ->sortBy('title')
                    ->values()
                    ->all();
            }
        }

        return Inertia::render('BookSearch', [
            'books' => $books,
            'title' => $search['title'] ?? '',
        ]);
    }
}
