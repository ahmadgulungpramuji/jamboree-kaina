# Panduan Deployment & Operasional Produksi
Basketball Jamboree Kaina Indonesia 2027

Dokumen ini berisi panduan konfigurasi server, keamanan, cron job, pencadangan (backup), dan pemeriksaan berkala untuk operasional produksi.

---

## 1. Kebutuhan Sistem Server
- **PHP**: 8.3 atau lebih baru (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`/`imagick`, `curl`, `intl`).
- **Database**: MySQL 8.0+.
- **Web Server**: Nginx atau Apache (dengan reverse proxy HTTPS via Let's Encrypt).
- **Node.js**: LTS (untuk kompilasi aset frontend via Vite).
- **Composer**: Versi 2.x.

---

## 2. Langkah Instalasi Awal di Server
```bash
# 1. Clone repository
git clone <URL_REPO> /var/www/jamboree-kaina
cd /var/www/jamboree-kaina

# 2. Salin .env dan atur kredensial
cp .env.example .env
nano .env

# Pastikan konfigurasi utama:
# APP_ENV=production
# APP_DEBUG=false
# APP_URL=https://jamboreekaina.id
# DB_CONNECTION=mysql
# DB_DATABASE=jamboree_prod
# QUEUE_CONNECTION=database
# SESSION_SECURE_COOKIE=true

# 3. Pasang dependensi PHP dan build aset
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 4. Generate App Key dan Jalankan Migrasi
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan db:seed --class=SettingSeeder --force

# 5. Atur izin direktori storage (khusus disk privat & logs)
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 6. Jalankan Health Check
php artisan jamboree:health-check
```

---

## 3. Cron Job (Task Scheduler)
Jadwalkan task runner Laravel setiap menit pada crontab pengguna web server (`crontab -e -u www-data`):
```bash
* * * * * cd /var/www/jamboree-kaina && php artisan schedule:run >> /dev/null 2>&1
```
Tugas terjadwal mencakup:
- `php artisan jamboree:purge-player-files` (dieksekusi setiap hari secara otomatis untuk membersihkan berkas anak/peserta setelah melewati masa retensi sesuai UU PDP).

---

## 4. Queue Worker (Supervisor)
Jalankan antrian via Supervisor (`/etc/supervisor/conf.d/jamboree-worker.conf`):
```ini
[program:jamboree-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/jamboree-kaina/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/jamboree-kaina/storage/logs/worker.log
stopwaitsecs=3600
```

---

## 5. Prosedur Pencadangan (Backup)
Jalankan pencadangan harian basis data dan berkas:
```bash
# Backup Basis Data MySQL
mysqldump -u jamboree_user -p jamboree_prod | gzip > /var/backups/jamboree_db_$(date +\%Y\%m\%d).sql.gz

# Backup Berkas Disk Privat (Sebelum di-purge)
tar -czf /var/backups/jamboree_storage_$(date +\%Y\%m\%d).tar.gz /var/www/jamboree-kaina/storage/app/private
```

---

## 6. Kepatuhan Privasi & UU PDP
1. Berkas akta kelahiran, kartu keluarga, dan NISN disimpan di `storage/app/private` dan **tidak dapat diakses publik langsung**.
2. Setiap akses berkas diverifikasi oleh `DocumentPolicy` (hanya admin dan pendaftar sekolah bersangkutan yang berhak).
3. Setiap pengunduhan berkas tercatat di tabel `activity_log`.
4. Pembersihan otomatis dan pengaburan (masking) NISN dapat dijalankan secara manual atau via cron:
   ```bash
   # Simulasi
   php artisan jamboree:purge-player-files --dry-run

   # Eksekusi pembersihan
   php artisan jamboree:purge-player-files --force
   ```
