@extends('layouts.member')
@section('title', $book->judul . ' — Pustaka')
@section('content')

<a href="{{ route('member.books') }}" class="mb-6 inline-flex items-center gap-1.5 text-sm font-medium text-burgundy hover:underline">
  <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
  Kembali ke katalog
</a>

<div class="grid gap-8 lg:grid-cols-12">
  {{-- cover --}}
  <div class="lg:col-span-4">
    <div class="overflow-hidden rounded-2xl bg-sand/40 shadow-card ring-1 ring-black/5">
      <img src="{{ $book->coverUrl() }}" alt="{{ $book->judul }}" class="aspect-[2/3] w-full object-cover">
    </div>
  </div>

  {{-- info --}}
  <div class="lg:col-span-8">
    @if($book->category)
      <span class="text-xs font-semibold uppercase tracking-[0.18em] text-gold">{{ $book->category->nama_kategori }}</span>
    @endif
    <h1 class="mt-2 font-display text-4xl font-semibold leading-tight text-maroon">{{ $book->judul }}</h1>
    <p class="mt-2 text-lg text-ink/60">{{ $book->pengarang ?? 'Pengarang tidak diketahui' }}</p>

    <dl class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
      @foreach([
        'Penerbit' => $book->penerbit ?? '—',
        'Tahun' => $book->tahun_terbit ?? '—',
        'Halaman' => $book->jumlah_halaman ?? '—',
        'ISBN' => $book->isbn ?? '—',
      ] as $label => $val)
        <div class="rounded-xl border border-sand/70 bg-white p-3.5">
          <dt class="text-xs text-ink/40">{{ $label }}</dt>
          <dd class="mt-0.5 text-sm font-semibold text-maroon">{{ $val }}</dd>
        </div>
      @endforeach
    </dl>

    @if($book->sinopsis)
      <div class="mt-6">
        <h2 class="font-display text-lg font-semibold text-maroon">Sinopsis</h2>
        <p class="mt-2 leading-relaxed text-ink/70">{{ $book->sinopsis }}</p>
      </div>
    @endif

    {{-- booking form --}}
    <div class="mt-8 rounded-2xl border border-sand bg-cream-100 p-6 shadow-card">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-sm font-semibold text-maroon">Booking buku ini</p>
          <p class="text-xs text-ink/50">{{ $book->availableStock() }} dari {{ $book->stok }} eksemplar tersedia</p>
        </div>
        @if($book->availableStock() > 0)
          <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Bisa dibooking</span>
        @else
          <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-600">Stok habis</span>
        @endif
      </div>

      @if($book->availableStock() > 0)
        <form method="POST" action="{{ route('member.booking.store', $book) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
          @csrf
          <div class="flex-1">
            <label class="mb-1.5 block text-sm font-medium text-maroon">Tanggal rencana pengambilan</label>
            <input type="date" name="tanggal_booking" required min="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}"
                   class="w-full rounded-xl border border-maroon/15 bg-white px-4 py-2.5 text-sm focus:border-burgundy focus:ring-2 focus:ring-burgundy/20 focus:outline-none">
            @error('tanggal_booking')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
          </div>
          <button class="rounded-xl bg-burgundy px-6 py-2.5 text-sm font-semibold text-cream shadow-card hover:bg-burgundy-700 transition">
            Booking sekarang
          </button>
        </form>
      @else
        <p class="mt-4 rounded-xl bg-white px-4 py-3 text-sm text-ink/50">Booking dinonaktifkan karena stok tidak tersedia.</p>
      @endif
    </div>
  </div>
</div>

@endsection
