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

        return response()->json([
            'books' => $books,
            'categories' => $categories
        ]);
    }

    public function show($id)
    {
        $book = Book::with('category')->findOrFail($id);
        
        // Expose availableStock and reservedCount dynamically in JSON
        $book->reserved_count = $book->reservedCount();
        $book->available_stock = $book->availableStock();

        return response()->json($book);
    }
}
