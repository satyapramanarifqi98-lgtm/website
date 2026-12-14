# CSRF Lab (PHP + HTML only)

Simulasi praktik CSRF: satu halaman rentan, satu halaman aman (token), dan dua halaman penyerang.

## File

| File | Fungsi |
|---|---|
| `config.php` | Bootstrap: session (`SameSite=Lax`), penyimpanan user JSON, helper |
| `login.php` | Login sederhana (`alice` / `password123`) |
| `index.php` | **Rentan**: ubah email tanpa token, menerima `GET` juga |
| `secure.php` | **Aman**: `POST` saja + token per-session (`hash_equals`) |
| `attacker.html` | Serangan cross-site `POST` (auto-submit form) |
| `attacker_get.html` | Serangan cross-site `GET` (top-level navigation, lolos `SameSite=Lax`) |
| `data/users.json` | Data user (dibuat otomatis saat pertama dijalankan) |

## Menjalankan

Butuh dua origin berbeda supaya benar-benar cross-site. Pakai hostname berbeda:

```bash
# terminal 1 - aplikasi korban
cd /home/user/Documents/test-simulasi/csrf
php -S localhost:8080

# terminal 2 - halaman penyerang
cd /home/user/Documents/test-simulasi/csrf
php -S 127.0.0.1:9090
```

`localhost` dan `127.0.0.1` dianggap **site** berbeda oleh browser, jadi cookie `Lax` tidak ikut pada request cross-site biasa.

## Skenario

1. Buka `http://localhost:8080/login.php`, login sebagai `alice` / `password123`.
2. Catat email saat ini: `alice@lab.local`.
3. Di tab yang sama (sudah login), buka `http://127.0.0.1:9090/attacker_get.html`.
4. Halaman attacker redirect ke `index.php?email=attacker@evil.test` → email berubah tanpa konfirmasi.
5. Refresh `http://localhost:8080/index.php` → email jadi `attacker@evil.test`.

Uji versi aman: login, buka `http://localhost:8080/secure.php`, lalu buka attacker lagi dengan target `secure.php`. Hasil: **403 Invalid CSRF token**.

## Kenapa `attacker_get.html` berhasil, `attacker.html` tidak

- `SameSite=Lax` (default browser modern) mengirim cookie pada **top-level navigation GET**, tapi tidak pada `POST` cross-site maupun subresource (`<img>`, `<iframe>`, `fetch`).
- `attacker.html` (POST) hanya berhasil jika cookie diset `SameSite=None; Secure` (butuh HTTPS) atau jika penyerang berada di site yang sama (mis. beda port saja).
- `index.php:17` menerima `$_REQUEST`, jadi aksi pengubah state bisa dipicu lewat `GET` — ini kesalahan desain yang membuat CSRF makin mudah.

## Perbaikan (sudah diterapkan di `secure.php`)

1. Aksi pengubah state hanya lewat `POST`.
2. Token acak per-session (`random_bytes(32)`) di hidden field.
3. Verifikasi `hash_equals()` → tolak dengan `403` jika tidak cocok.
4. Tambahan produksi: regenerasi token setelah login, cek header `Origin`/`Referer`, cookie `SameSite=Lax`/`Strict`, `Secure`, `HttpOnly`.

## Catatan

- Password disimpan plaintext dan form login tidak punya proteksi: **lab saja**, jangan dipakai produksi.
- Reset data: hapus `data/users.json`.
