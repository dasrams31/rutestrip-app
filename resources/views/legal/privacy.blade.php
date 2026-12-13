@extends('layouts.app')

@section('title', __('Kebijakan Privasi'))
@section('meta_description', __('Data apa yang disimpan RuteStrip di situs, AI Chat, dan aplikasi Android, untuk apa, berapa lama, dan cara menghapusnya.'))

@php
    $email = config('services.contact.email');
    // Each section: id, title, optional lead, list of points. Keep in step with what the code stores
    // (users table, AccountDeletionService, TrackVisit, ActivityLogger, LiveShare, docs/API.md).
    $sections = [
        ['id' => 'akun', 'title' => __('Data akun'), 'lead' => __('Disimpan saat kamu mendaftar. Tanpa akun, kamu tetap bisa mencari dan membuka jalur.'), 'items' => [
            __('Nama, alamat email, dan kata sandi. Kata sandi disimpan dalam bentuk acak satu arah, jadi tidak bisa dibaca siapa pun, termasuk kami.'),
            __('Bio singkat kalau kamu mengisinya, dan pilihan bahasa.'),
            __('Kapan terakhir kamu masuk dan berapa kali kamu masuk.'),
        ]],
        ['id' => 'konten', 'title' => __('Yang kamu buat di RuteStrip'), 'lead' => __('Disimpan supaya fitur yang kamu pakai bisa berjalan, dan sebagian memang tampil untuk pendaki lain.'), 'items' => [
            __('Jalur yang kamu sukai dan riwayat pencarianmu saat sedang masuk.'),
            __('Ulasan dan rating jalur. Namamu tampil di samping ulasan.'),
            __('Pesan di Obrolan Pendaki. Semua yang sedang masuk bisa membacanya.'),
            __('Kiriman linimasa: tulisan, foto, rekaman jejak beserta jarak dan waktunya, titik lokasi yang kamu tandai, komentar, suka, simpanan, dan siapa yang kamu ikuti. Kiriman dan profil linimasa bisa dibuka lewat tautan.'),
            __('Pengajuan sertifikat pendakian: nama yang ditulis di sertifikat, jalur, tanggal, dan foto dirimu di gunung. Lokasi dan waktu pengambilan dibaca dari foto untuk membantu admin meninjau, lalu salinan foto yang disimpan tidak lagi memuatnya. Sertifikat yang sudah terbit bisa dibuka siapa pun yang memegang tautan atau kodenya, dan fotonya ikut tampil hanya kalau kamu mengizinkan.'),
            __('File GPX yang kamu unggah atau kirim dari aplikasi. Jalur yang sudah disetujui tampil untuk semua orang bersama nama pengunggahnya.'),
        ]],
        ['id' => 'lokasi', 'title' => __('Lokasi'), 'lead' => __('Aplikasi Android membaca GPS untuk menunjukkan posisimu di peta dan merekam pendakian. Rekaman disimpan di HP. Lokasi baru sampai ke server RuteStrip kalau kamu sendiri yang mengirimnya:'), 'items' => [
            __('Saat kamu mengirim rekaman sebagai jalur atau kiriman linimasa, jejak rekaman itu ikut terkirim.'),
            __('Saat kamu menyalakan Bagikan lokasi online, posisi terakhirmu, ketinggian, dan sisa baterai dikirim ke server dan bisa dilihat siapa pun yang memegang tautannya. Hanya posisi terakhir yang disimpan, tanpa riwayat. Posisi dihapus begitu berbagi berakhir, dan tautannya dihapus sehari kemudian.'),
            __('Chat, posisi, dan SOS antar anggota rombongan lewat Bluetooth dan Wi-Fi berpindah langsung dari HP ke HP di sekitar. Data ini tidak lewat server RuteStrip.'),
        ]],
        ['id' => 'izin', 'title' => __('Izin di aplikasi Android'), 'lead' => __('Aplikasi meminta izin hanya saat fiturnya dipakai. Semua izin bisa dicabut di pengaturan HP.'), 'items' => [
            __('Lokasi: menunjukkan posisi di peta, merekam pendakian (termasuk saat layar mati selama rekaman berjalan), dan berbagi lokasi.'),
            __('Perangkat di sekitar (Bluetooth dan Wi-Fi): menghubungkan HP anggota rombongan tanpa internet.'),
            __('Kamera: memindai kode QR dan mengambil foto untuk kiriman.'),
            __('Foto: memilih foto untuk kiriman dan menyimpan gambar ke galeri.'),
            __('Notifikasi: memberi tahu saat rekaman berjalan dan saat ada pesan atau SOS dari rombongan.'),
        ]],
        ['id' => 'asisten', 'title' => __('Asisten dan AI Chat'), 'items' => [
            __('Pertanyaan yang kamu ketik ke Asisten RuteStrip dan RuteStrip AI Chat dikirim ke Google Gemini untuk dibuatkan jawabannya. Jangan menulis data pribadi di sana.'),
            __('Percakapan dengan Asisten di situs hanya ada di browsermu selama tab terbuka.'),
            __('Percakapan di RuteStrip AI Chat disimpan di server supaya bisa kamu buka lagi. Kalau kamu sedang masuk, percakapan itu terhubung ke akunmu dan ikut terhapus saat akun dihapus.'),
        ]],
        ['id' => 'kunjungan', 'title' => __('Catatan kunjungan dan keamanan'), 'items' => [
            __('Jumlah kunjungan: halaman yang dibuka, situs asal, dan jenis perangkat (ponsel atau komputer). Pengunjung dikenali lewat kode acak yang berganti setiap hari. Alamat IP tidak disimpan di catatan ini.'),
            __('Catatan keamanan: masuk, keluar, unggahan, dan tindakan admin, bersama alamat IP yang sudah disamarkan dan jenis browser.'),
            __('Kalimat pencarian tamu dihitung per hari tanpa dikaitkan ke siapa pun.'),
            __('Cookie hanya yang dibutuhkan situs. Rinciannya ada di Kebijakan Cookie.'),
        ]],
        ['id' => 'pihak-lain', 'title' => __('Layanan luar yang dihubungi'), 'lead' => __('RuteStrip tidak menjual data, tidak memasang iklan, dan tidak memakai alat analitik atau pelacak dari perusahaan lain. Layanan luar yang ikut menerima data hanya ini:'), 'items' => [
            __('OpenStreetMap, OpenTopoMap, CyclOSM, dan Esri (peta satelit), untuk potongan peta sesuai jenis peta yang kamu pilih. Mereka menerima alamat IP-mu dan bagian peta yang kamu buka, seperti permintaan web biasa.'),
            __('Google, hanya kalau kamu memilih masuk dengan akun Google. RuteStrip menerima nama, alamat email, dan nomor pengenal akun Google-mu. Kata sandi Google-mu tidak pernah sampai ke RuteStrip.'),
            __('Google Gemini, untuk menjawab pertanyaan di Asisten dan AI Chat. Yang dikirim adalah teks pertanyaanmu.'),
        ]],
        ['id' => 'lama', 'title' => __('Berapa lama disimpan'), 'items' => [
            __('Data akun dan yang kamu buat: sampai kamu menghapusnya atau menghapus akunmu.'),
            __('Catatan kunjungan: 90 hari.'),
            __('Catatan keamanan: 180 hari.'),
            __('Posisi berbagi lokasi: sampai berbagi berakhir.'),
        ]],
    ];
@endphp

@include('partials.rs-kit')

@section('content')
<div class="rs-app">
    @include('partials.rs-head', [
        'eyebrow' => __('Diperbarui 12 Desember 2026'),
        'title' => __('Kebijakan Privasi'),
        'lead' => __('Halaman ini menjelaskan data apa yang disimpan RuteStrip di situs rutestrip.ai.id, RuteStrip AI Chat, dan aplikasi Android, untuk apa, dan cara menghapusnya.'),
        'seed' => 23,
        'width' => 'max-w-4xl',
    ])

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-10">
        @foreach($sections as $section)
        <section aria-labelledby="{{ $section['id'] }}-title">
            <h2 id="{{ $section['id'] }}-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ $section['title'] }}</h2>
            @isset($section['lead'])
            <p class="mt-3 text-rs-ink leading-relaxed">{{ $section['lead'] }}</p>
            @endisset
            <ul class="mt-3 space-y-2 text-rs-ink leading-relaxed list-disc pl-5">
                @foreach($section['items'] as $item)
                <li>{{ $item }}</li>
                @endforeach
            </ul>
            @if($section['id'] === 'kunjungan')
            <p class="mt-3"><a href="{{ route('cookies.policy') }}" class="inline-flex items-center min-h-[44px] font-semibold text-rs-z7 underline underline-offset-4">{{ __('Buka Kebijakan Cookie') }}</a></p>
            @endif
        </section>
        @endforeach

        <section aria-labelledby="hapus-title">
            <h2 id="hapus-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Melihat, mengubah, dan menghapus datamu') }}</h2>
            <ul class="mt-3 space-y-2 text-rs-ink leading-relaxed list-disc pl-5">
                <li>{{ __('Nama, email, bio, kata sandi, dan bahasa bisa diubah di Pengaturan akun.') }}</li>
                <li>{{ __('Ulasan, pesan obrolan, kiriman linimasa, dan komentar bisa kamu hapus sendiri satu per satu.') }}</li>
                <li>{{ __('Akun beserta isinya bisa dihapus kapan saja, tanpa perlu menghubungi kami.') }}</li>
            </ul>
            <p class="mt-4"><a href="{{ route('account.delete') }}" class="rs-btn-ghost w-full sm:w-auto">{{ __('Cara menghapus akun') }}</a></p>
        </section>

        <section aria-labelledby="anak-title">
            <h2 id="anak-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Anak-anak') }}</h2>
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('RuteStrip tidak ditujukan untuk anak di bawah 13 tahun. Kalau kamu tahu ada anak yang membuat akun, kabari kami supaya akunnya dihapus.') }}</p>
        </section>

        <section aria-labelledby="kontak-title">
            <h2 id="kontak-title" class="rs-display uppercase text-3xl text-rs-z9 leading-none">{{ __('Kontak dan perubahan') }}</h2>
            <p class="mt-3 text-rs-ink leading-relaxed">
                {{ __('RuteStrip dikelola oleh Aeternum Kreasikan Bersama. Untuk pertanyaan soal privasi, hubungi kami lewat') }}
                @if($email)
                <a href="mailto:{{ $email }}" class="font-semibold text-rs-z7 underline underline-offset-4 break-all">{{ $email }}</a>.
                @else
                <a href="https://www.instagram.com/rutestrip.ai.id/" target="_blank" rel="noopener" class="font-semibold text-rs-z7 underline underline-offset-4">Instagram @rutestrip.ai.id</a>.
                @endif
            </p>
            <p class="mt-3 text-rs-ink leading-relaxed">{{ __('Kalau isi halaman ini berubah, tanggal di bagian atas ikut diperbarui.') }}</p>
        </section>
    </div>
</div>
@endsection
