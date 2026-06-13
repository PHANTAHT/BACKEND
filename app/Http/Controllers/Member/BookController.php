<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::orderBy('nama_kategori')->get();

        $books = Book::query()
            ->with('category')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->string('q');
                $query->where(fn ($sub) => $sub
                    ->where('judul', 'like', "%{$q}%")
                    ->orWhere('pengarang', 'like', "%{$q}%")
                    ->orWhere('isbn', 'like', "%{$q}%"));
            })
            ->when($request->filled('category'), fn ($query) =>
                $query->where('category_id', $request->integer('category')))
            ->when($request->boolean('available'), fn ($query) =>
                $query->where('stok', '>', 0))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('member.books', compact('books', 'categories'));
    }

    public function show(Book $book)
    {
        $book->load('category');
        return view('member.book-detail', compact('book'));
    }
}
