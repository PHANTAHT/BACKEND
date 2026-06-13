<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------------- Akun Admin ----------------
        User::updateOrCreate(
            ['email' => 'admin@pustaka.test'],
            [
                'nama_lengkap' => 'Admin Pustaka',
                'no_telp' => '081200000000',
                'alamat' => 'Perpustakaan Pusat',
                'role' => 'admin',
                'status_keanggotaan' => 'aktif',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // ---------------- Akun Anggota contoh ----------------
        $anggota = [
            ['Sean Vandana Sanjaya', 'sean@pustaka.test', '081211111111'],
            ['Robert Leonardo Sanjaya', 'robert@pustaka.test', '081222222222'],
            ['Nelson Susanto', 'nelson@pustaka.test', '081233333333'],
        ];
        foreach ($anggota as [$nama, $email, $telp]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'nama_lengkap' => $nama,
                    'no_telp' => $telp,
                    'alamat' => 'Surabaya',
                    'role' => 'anggota',
                    'status_keanggotaan' => 'aktif',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ]
            );
        }

        // ---------------- Kategori ----------------
        $kategori = [
            'Fiksi' => 'Novel dan cerita rekaan',
            'Non-Fiksi' => 'Buku berbasis fakta',
            'Sains' => 'Ilmu pengetahuan & teknologi',
            'Sejarah' => 'Peristiwa masa lampau',
            'Anak' => 'Bacaan untuk anak-anak',
        ];
        $cats = [];
        foreach ($kategori as $nama => $desk) {
            $cats[$nama] = Category::updateOrCreate(
                ['nama_kategori' => $nama],
                ['deskripsi' => $desk]
            );
        }

        // ---------------- Buku ----------------
        // Cover diambil otomatis dari Open Library berdasarkan ISBN.
        $cover = fn ($isbn) => "https://covers.openlibrary.org/b/isbn/{$isbn}-L.jpg";
        $books = [
            ['Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, '9789793062792', 'Fiksi', 529, 'Kisah inspiratif sepuluh anak dari keluarga miskin di Belitung yang berjuang untuk mendapatkan pendidikan.'],
            ['Bumi Manusia', 'Pramoedya Ananta Toer', 'Lentera Dipantara', 1980, '9789799731234', 'Fiksi', 535, 'Roman sejarah tentang Minke, pemuda pribumi di masa kolonial Hindia Belanda.'],
            ['Atomic Habits', 'James Clear', 'Avery', 2018, '9780735211292', 'Non-Fiksi', 320, 'Panduan praktis membangun kebiasaan baik dan menghilangkan kebiasaan buruk lewat perubahan kecil.'],
            ['Sapiens', 'Yuval Noah Harari', 'Harper', 2015, '9780062316097', 'Sejarah', 443, 'Sejarah singkat umat manusia dari zaman batu hingga era modern.'],
            ['A Brief History of Time', 'Stephen Hawking', 'Bantam', 1988, '9780553380163', 'Sains', 212, 'Penjelasan tentang kosmologi, lubang hitam, dan asal usul alam semesta untuk pembaca awam.'],
            ['Cosmos', 'Carl Sagan', 'Random House', 1980, '9780345539434', 'Sains', 396, 'Perjalanan menjelajahi alam semesta dan tempat manusia di dalamnya.'],
            ['Filosofi Teras', 'Henry Manampiring', 'Kompas', 2018, '9786024812583', 'Non-Fiksi', 320, 'Pengantar filsafat Stoa untuk mengelola emosi dan hidup lebih tenang.'],
            ['The Little Prince', 'Antoine de Saint-Exupery', 'Gallimard', 1943, '9780156012195', 'Anak', 96, 'Dongeng filosofis tentang seorang pangeran kecil dari planet lain.'],
            ['Harry Potter and the Philosophers Stone', 'J.K. Rowling', 'Bloomsbury', 1997, '9780747532699', 'Fiksi', 223, 'Petualangan Harry Potter di tahun pertamanya di sekolah sihir Hogwarts.'],
            ['Educated', 'Tara Westover', 'Random House', 2018, '9780399590504', 'Non-Fiksi', 334, 'Memoar tentang perjuangan meraih pendidikan dari keluarga yang menolak sekolah formal.'],
            ['The Pragmatic Programmer', 'Andrew Hunt', 'Addison-Wesley', 1999, '9780201616224', 'Sains', 352, 'Kumpulan praktik terbaik dalam pengembangan perangkat lunak.'],
            ['Pulang', 'Tere Liye', 'Republika', 2015, '9786020822129', 'Fiksi', 400, 'Kisah Bujang, seorang tukang pukul yang mencari arti pulang.'],
        ];

        foreach ($books as [$judul, $pengarang, $penerbit, $tahun, $isbn, $kat, $hal, $sinopsis]) {
            Book::updateOrCreate(
                ['isbn' => $isbn],
                [
                    'judul' => $judul,
                    'pengarang' => $pengarang,
                    'penerbit' => $penerbit,
                    'tahun_terbit' => $tahun,
                    'stok' => rand(2, 6),
                    'jumlah_halaman' => $hal,
                    'sinopsis' => $sinopsis,
                    'category_id' => $cats[$kat]->id ?? null,
                    'foto_sampul' => $cover($isbn),
                ]
            );
        }
    }
}
