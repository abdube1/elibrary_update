<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookInteractionController extends Controller
{
    public function storeReview(Request $request, Book $book): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review' => ['nullable', 'string', 'max:2000'],
        ]);

        $book->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'review' => $data['review'] ?? null],
        );

        return redirect()->route('books.show', $book)->with('success', 'Your review was saved.');
    }

    public function destroyReview(Request $request, Book $book): RedirectResponse
    {
        $book->reviews()->where('user_id', $request->user()->id)->delete();

        return redirect()->route('books.show', $book)->with('success', 'Your review was removed.');
    }

    public function toggleFavorite(Request $request, Book $book): RedirectResponse
    {
        $favorites = $request->user()->favoriteBooks();
        $isFavorite = $favorites->whereKey($book->id)->exists();

        if ($isFavorite) {
            $favorites->detach($book->id);
        } else {
            $favorites->syncWithoutDetaching([$book->id]);
        }

        return back()->with('success', $isFavorite ? 'Book removed from favorites.' : 'Book added to favorites.');
    }
}
