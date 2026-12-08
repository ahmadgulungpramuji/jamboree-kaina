# Panduan Setup Google Cloud OAuth Credentials

Panduan ini menjelaskan langkah-langkah membuat Google OAuth Client ID & Secret untuk fitur "Masuk dengan Google" pada portal pendaftar.

> [!NOTE]
> Anda membutuhkan akun Google dan akses ke [Google Cloud Console](https://console.cloud.google.com/).
> Fitur Google OAuth ini **khusus untuk pendaftar sekolah (`registrant`)**. Akun panitia/admin (`super_admin` dan `committee`) masuk terpisah melalui panel admin (`/{ADMIN_PANEL_PATH}`, default `/admin-jambore`) dan otomatis ditolak jika mencoba masuk lewat Google OAuth.

---

## 1. Buat Google Cloud Project

1. Buka [Google Cloud Console](https://console.cloud.google.com/)
2. Klik dropdown project di pojok kiri atas → **New Project**
3. Isi nama project, misal: `Jamboree Kaina 2027`
4. Klik **Create**
5. Pastikan project yang baru dibuat sudah terpilih di dropdown

## 2. Aktifkan Google+ API (opsional, biasanya sudah aktif)

1. Buka **APIs & Services** → **Library**
2. Cari "Google+ API" atau "Google People API"
3. Klik **Enable** jika belum aktif

## 3. Buat OAuth Consent Screen

1. Buka **APIs & Services** → **OAuth consent screen**
2. Pilih **User Type: External** → klik **Create**
3. Isi form:
   - **App name:** `Basketball Jamboree Kaina Indonesia`
   - **User support email:** email Anda
   - **Developer contact email:** email Anda
4. Klik **Save and Continue**
5. Di halaman **Scopes**, klik **Add or Remove Scopes**:
   - Centang: `email`, `profile`, `openid`
   - Klik **Update** → **Save and Continue**
6. Di halaman **Test users** (saat masih mode Testing):
   - Tambahkan email Google yang akan digunakan untuk testing
   - Klik **Save and Continue**
7. Klik **Back to Dashboard**

> [!IMPORTANT]
> Saat development, app dalam mode **Testing** dan hanya bisa diakses oleh test users yang ditambahkan.
> Sebelum go-live, Anda perlu mengubah status ke **In Production** (tidak perlu verifikasi Google karena scope yang dipakai hanya basic profile).

## 4. Buat OAuth 2.0 Client ID

1. Buka **APIs & Services** → **Credentials**
2. Klik **+ Create Credentials** → **OAuth client ID**
3. Isi form:
   - **Application type:** Web application
   - **Name:** `Jamboree Kaina Portal`
   - **Authorized JavaScript origins:**
     - `http://localhost:8000` (untuk development)
     - `https://your-domain.com` (untuk production, nanti)
   - **Authorized redirect URIs:**
     - `http://localhost:8000/auth/google/callback` (untuk development)
     - `https://your-domain.com/auth/google/callback` (untuk production, nanti)
4. Klik **Create**
5. Catat **Client ID** dan **Client Secret** yang muncul

## 5. Isi `.env`

Buka file `.env` di root proyek dan isi:

```env
GOOGLE_CLIENT_ID=your-client-id-here.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=your-client-secret-here
GOOGLE_REDIRECT_URI=http://localhost:8000/auth/google/callback
```

> [!CAUTION]
> Jangan commit file `.env` ke Git. File ini sudah ada di `.gitignore`.
> Untuk production, gunakan credentials yang berbeda dengan redirect URI domain production.

## 6. Test

1. Jalankan `php artisan serve`
2. Buka `http://localhost:8000/login`
3. Klik tombol **"Masuk dengan Google"**
4. Pilih akun Google (harus yang sudah ditambahkan sebagai test user)
5. Anda akan diarahkan kembali ke portal

---

## Troubleshooting

| Masalah | Solusi |
|---|---|
| "Error 403: access_denied" | Email belum ditambahkan sebagai test user di OAuth consent screen |
| "Error 400: redirect_uri_mismatch" | URI di `.env` tidak sama persis dengan yang didaftarkan di Google Cloud Console |
| "Error: invalid_client" | Client ID atau Secret salah — periksa ulang di `.env` |
| Redirect loop | Pastikan `APP_URL` di `.env` sesuai (`http://localhost:8000`) |
