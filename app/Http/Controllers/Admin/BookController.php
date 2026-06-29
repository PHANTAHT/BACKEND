<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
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

        return response()->json([
            'books' => $books
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['foto_sampul'] = $this->handleCover($request, $data['foto_sampul'] ?? null);
        $book = Book::create($data);
        return response()->json([
            'status' => 'success',
            'book' => $book,
            'message' => 'Buku ditambahkan.'
        ]);
    }

    public function update(Request $request, $id)
    {
        $book = Book::findOrFail($id);
        $data = $this->validateData($request);
        $data['foto_sampul'] = $this->handleCover($request, $book->foto_sampul);
        $book->update($data);
        return response()->json([
            'status' => 'success',
            'book' => $book,
            'message' => 'Buku diperbarui.'
        ]);
    }

    public function destroy($id)
    {
        $book = Book::findOrFail($id);
        $book->delete();
        return response()->json([
            'status' => 'success',
            'message' => 'Buku dihapus.'
        ]);
    }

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
        return $request->input('foto_sampul') ?: $current;
    }
}
