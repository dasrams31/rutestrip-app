# Masuk dan daftar dengan Google

Kodenya sudah ada di `app/Http/Controllers/GoogleAuthController.php`. Fiturnya mati
sampai dua kunci di bawah diisi di `.env` server: tombol Google tidak tampil, dan
`/auth/google` menjawab 404. Kunci dibuat oleh pemilik proyek di Google Cloud; jangan
pernah menaruhnya di repo atau mengirimnya lewat chat.

## Cara kerjanya

1. Tombol "Masuk dengan Google" (halaman `/login`) atau "Daftar dengan Google"
   (`/register`) membuka `/auth/google`.
2. Pengunjung memilih akun di halaman Google, lalu Google mengembalikannya ke
   `/auth/google/callback` di host yang sama.
3. RuteStrip mencocokkan akun itu: pertama lewat nomor pengenal Google (`users.google_id`),
   lalu lewat alamat email yang sudah diverifikasi Google. Kalau belum ada, akun baru
   dibuat dengan peran `user`.
4. Akun admin tidak bisa masuk lewat Google. Admin tetap memakai email dan kata sandi.

Yang diterima dari Google hanya nama, alamat email, dan nomor pengenal akun.

## Langkah di Google Cloud (sekali saja)

1. Buka <https://console.cloud.google.com/> dan buat proyek, misalnya `RuteStrip`.
2. Menu **APIs & Services > OAuth consent screen** (atau **Google Auth Platform >
   Branding**): pilih jenis pengguna **External**, isi nama aplikasi `RuteStrip`, email
   dukungan, dan domain resmi `rutestrip.ai.id` serta `rutestrip.com`. Tautan kebijakan
   privasi: `https://rutestrip.ai.id/kebijakan-privasi`.
3. Di bagian cakupan (**Data Access / Scopes**) cukup tiga cakupan dasar: `openid`,
   `.../auth/userinfo.email`, `.../auth/userinfo.profile`. Tiga cakupan ini tidak butuh
   peninjauan Google.
4. Menu **Credentials > Create credentials > OAuth client ID**, jenis **Web application**.
5. Isi **Authorized redirect URIs** dengan alamat persis berikut, satu per host tempat
   orang bisa masuk:

   ```text
   https://rutestrip.ai.id/auth/google/callback
   https://rutestrip.com/auth/google/callback
   https://certificate.rutestrip.ai.id/auth/google/callback
   ```

   Untuk uji lokal tambahkan alamat lokalmu, misalnya
   `http://localhost:8000/auth/google/callback`.
6. Simpan. Google menampilkan **Client ID** dan **Client secret**.
7. Selama layar persetujuan masih berstatus **Testing**, hanya akun di daftar
   **Test users** yang bisa masuk. Tekan **Publish app** supaya semua orang bisa.

## Langkah di server

Tambahkan ke `/var/www/rutestrip-final/.env` (lewat SSH, bukan lewat git):

```dotenv
GOOGLE_CLIENT_ID=isi-dari-google
GOOGLE_CLIENT_SECRET=isi-dari-google
```

Lalu muat ulang PHP supaya nilai baru terbaca:

```bash
systemctl reload php8.4-fpm
```

Jangan menjalankan `php artisan config:cache`.

## Cara memeriksa

- Buka `https://rutestrip.ai.id/login`: tombol "Masuk dengan Google" tampil.
- Tekan tombolnya, pilih akun, dan kamu kembali ke dasbor dalam keadaan masuk.
- Pesan `redirect_uri_mismatch` dari Google berarti alamat di langkah 5 belum sama
  persis dengan host yang dipakai (perhatikan `https` dan tidak ada garis miring di akhir).

## Batasan

- Akun yang dibuat lewat Google tidak punya kata sandi yang diketahui pemiliknya, jadi
  masuknya selalu lewat Google.

## Aplikasi Android (mulai versi 1.5.1)

Tombol Google di layar Masuk dan Daftar aplikasi tampil sendiri begitu kunci di atas
terpasang di server (`GET /api/v1/auth/google` menjawab `{"enabled": true}`). Tidak ada
kunci Google di dalam aplikasi, dan tidak perlu membuat klien OAuth jenis Android.

1. Aplikasi membuat rahasia acak (verifier), menyimpannya di HP, lalu membuka
   `https://rutestrip.ai.id/auth/google?app=<challenge>` di browser HP. Challenge adalah
   SHA-256 dari verifier.
2. Pengguna memilih akun Google di browser. Setelah berhasil, halaman
   "Kembali ke aplikasi" membuka `rutestrip://auth/google?code=...`. Browser itu sendiri
   tidak ikut masuk ke akun RuteStrip.
3. Aplikasi menukar kode itu bersama verifier lewat `POST /api/v1/auth/google` dan
   menerima token yang sama dengan masuk lewat email. Kode berlaku 2 menit, sekali pakai,
   dan tidak berguna tanpa verifier yang hanya ada di HP itu.

Alur ini memakai alamat callback `https://rutestrip.ai.id/auth/google/callback` yang
sudah ada di langkah 5, jadi tidak ada yang perlu ditambah di Google Cloud.
