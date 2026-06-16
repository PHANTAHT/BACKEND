@extends('layouts.member')
@section('title','Booking Saya — Pustaka')
@section('content')

<h1 class="mb-6 font-display text-3xl font-semibold text-maroon">Booking saya</h1>

<div class="space-y-3">
  @forelse($bookings as $booking)
    <div class="flex flex-col gap-4 rounded-2xl border border-sand/70 bg-white p-5 shadow-card sm:flex-row sm:items-center">
      <div class="h-20 w-14 shrink-0 overflow-hidden rounded-lg bg-sand/40">
        <img src="{{ $booking->book->coverUrl() }}" alt="" class="h-full w-full object-cover">
      </div>
      <div class="flex-1">
        <p class="font-semibold text-maroon">{{ $booking->book->judul }}</p>
        <p class="text-sm text-ink/50">{{ $booking->book->pengarang }}</p>
        <p class="mt-1 text-xs text-ink/40">Booking: {{ $booking->tanggal_booking->translatedFormat('d M Y') }} · Berlaku s/d {{ $booking->tanggal_expired->translatedFormat('d M Y') }}</p>
      </div>
      <div class="text-center">
        <p class="text-xs text-ink/40">Kode booking</p>
        <p class="font-display text-2xl font-semibold tracking-wider text-burgundy">{{ $booking->kode_booking }}</p>
      </div>
      <div class="flex items-center gap-3">
        @php
          $bmap = [
            'pending_payment' => ['Menunggu Pembayaran', 'bg-yellow-100 text-yellow-700'],
            'reserved'=>['Aktif','bg-amber-100 text-amber-700'],
            'completed'=>['Selesai','bg-green-100 text-green-700'],
            'cancelled'=>['Dibatalkan','bg-gray-100 text-gray-600'],
            'expired'=>['Hangus','bg-red-100 text-red-600'],
          ];
          [$lbl,$cls] = $bmap[$booking->status];
        @endphp
        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $cls }}">{{ $lbl }}</span>
        @if($booking->status === 'pending_payment')
            <a href="{{ route('member.booking.pay', $booking) }}"
              class="rounded-lg border border-burgundy bg-burgundy px-3 py-1.5 text-xs font-semibold text-white hover:bg-maroon transition">
                Bayar Sekarang
            </a>
        @endif
        @if($booking->status === 'reserved')
          <form method="POST" action="{{ route('member.booking.cancel', $booking) }}">
            @csrf @method('PATCH')
            <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 transition">Batalkan</button>
          </form>
        @endif
      </div>
    </div>
  @empty
    <p class="rounded-2xl border border-dashed border-sand bg-cream-100 p-10 text-center text-sm text-ink/50">
      Belum ada booking. <a href="{{ route('member.books') }}" class="font-semibold text-burgundy hover:underline">Jelajahi katalog</a> untuk mulai booking.
    </p>
  @endforelse
</div>

@endsection
