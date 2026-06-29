<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Category;

class LandingController extends Controller
{
    public function index()
    {
        $popularBooks = Book::query()
            ->withCount('loanItems')
            ->orderByDesc('loan_items_count')
            ->take(8)
            ->get();

        if ($popularBooks->isEmpty()) {
            $popularBooks = Book::latest()->take(8)->get();
        }

        $stats = [
            'buku' => Book::count(),
            'judul' => Book::distinct('judul')->count('judul'),
            'kategori' => Category::count(),
        ];

        return response()->json([
            'popularBooks' => $popularBooks,
            'stats' => $stats
        ]);
    }
}
