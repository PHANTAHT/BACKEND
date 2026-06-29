<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class LoanController extends Controller
{
    public function index()
    {
        $loans = Auth::user()->loans()
            ->with(['items.book', 'fine'])
            ->latest()
            ->get();

        return response()->json([
            'loans' => $loans
        ]);
    }
}
