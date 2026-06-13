<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Services\GoogleBooksService;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $books = Book::query()
            ->with('category')
            ->when($request->filled('q'), fn ($q) =>
                $q->where('judul', 'like', "%{$request->q}%")
                  ->orWhere('pengarang', 'like', "%{$request->q}%")
                  ->orWhere('isbn', 'like', "%{$request->q}%"))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.books.index', compact('books'));
    }

    public function create()
    {
        return view('admin.books.form', [
            'book' => new Book(),
            'categories' => Category::orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['foto_sampul'] = $this->handleCover($request, $data['foto_sampul'] ?? null);
        Book::create($data);
        return redirect()->route('admin.books.index')->with('status', 'Buku ditambahkan.');
    }

    public function edit(Book $book)
    {
        return view('admin.books.form', [
            'book' => $book,
            'categories' => Category::orderBy('nama_kategori')->get(),
        ]);
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validateData($request);
        $data['foto_sampul'] = $this->handleCover($request, $book->foto_sampul);
        $book->update($data);
        return redirect()->route('admin.books.index')->with('status', 'Buku diperbarui.');
    }

    public function destroy(Book $book)
    {
        $book->delete();
        return back()->with('status', 'Buku dihapus.');
    }

    /**
     * Endpoint AJAX: ambil metadata dari Google Books API berdasarkan ISBN.
     */
    public function lookupIsbn(Request $request, GoogleBooksService $service)
    {
        $request->validate(['isbn' => ['required', 'string']]);
        $data = $service->findByIsbn($request->string('isbn'));

        return $data
            ? response()->json(['found' => true, 'data' => $data])
            : response()->json(['found' => false], 404);
    }

    protected function validateData(Request $request): array
    {
        return $request->validate([
            'judul' => ['required', 'string', 'max:255'],
            'pengarang' => ['nullable', 'string', 'max:255'],
            'penerbit' => ['nullable', 'string', 'max:255'],
            'tahun_terbit' => ['nullable', 'integer', 'min:0', 'max:' . (date('Y') + 1)],
            'isbn' => ['nullable', 'string', 'max:30'],
            'stok' => ['required', 'integer', 'min:0'],
            'jumlah_halaman' => ['nullable', 'integer', 'min:0'],
            'sinopsis' => ['nullable', 'string'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'foto_sampul' => ['nullable', 'string', 'max:1000'],
            'cover_file' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    protected function handleCover(Request $request, ?string $current): ?string
    {
        if ($request->hasFile('cover_file')) {
            return $request->file('cover_file')->store('covers', 'public');
        }
        // Bisa juga berupa URL dari Google Books
        return $request->input('foto_sampul') ?: $current;
    }
}
