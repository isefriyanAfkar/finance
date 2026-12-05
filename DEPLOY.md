# Deploy ke Hostinger (shared / cloud hosting, via SSH)

Contoh di bawah memakai domain `keuangan.domainanda.com`. Ganti sesuai milik Anda.

## 1. Persiapan di hPanel
1. **Websites → (domain) → Advanced → PHP Configuration**: pastikan PHP **8.4**.
2. **Databases → MySQL Databases**: buat database dan user, lalu catat nama DB, user, dan password.
3. **Advanced → SSH Access**: aktifkan, lalu catat host, port, dan username.
4. Pastikan SSL aktif (**Security → SSL**). Telegram mewajibkan HTTPS.

## 2. Ambil kode dari GitHub
Repo Anda private, jadi server butuh *deploy key*:

```bash
ssh -p PORT uXXXX@HOST
ssh-keygen -t ed25519 -C "hostinger-keuangan" -f ~/.ssh/github_keuangan -N ""
cat ~/.ssh/github_keuangan.pub
```

Salin hasilnya ke GitHub: **repo `finance` → Settings → Deploy keys → Add deploy key** (cukup read-only). Lalu:

```bash
cat >> ~/.ssh/config <<'CFG'
Host github.com
  IdentityFile ~/.ssh/github_keuangan
CFG

cd ~/domains/keuangan.domainanda.com
git clone git@github.com:isefriyanAfkar/finance.git app
```

## 3. Arahkan domain ke folder `public`
Laravel hanya boleh diakses dari folder `public`:

```bash
cd ~/domains/keuangan.domainanda.com
mv public_html public_html_lama      # cadangan
ln -s app/public public_html
```

## 4. Instal dan konfigurasi

```bash
cd ~/domains/keuangan.domainanda.com/app
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php -r "echo bin2hex(random_bytes(24)).PHP_EOL;"   # untuk FINANCE_ACCESS_KEY
php -r "echo bin2hex(random_bytes(24)).PHP_EOL;"   # untuk TELEGRAM_WEBHOOK_SECRET
nano .env
```

Ubah baris yang **sudah ada** di `.env` (jangan menambah baris baru dengan nama yang sama; kalau ganda, Laravel memakai yang paling bawah):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://keuangan.domainanda.com

DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=uXXXX_keuangan
DB_USERNAME=uXXXX_keuangan
DB_PASSWORD=...

SESSION_SECURE_COOKIE=true

FINANCE_ACCESS_KEY=...hasil acak pertama...
TELEGRAM_BOT_TOKEN=...dari @BotFather...
TELEGRAM_WEBHOOK_SECRET=...hasil acak kedua...
TELEGRAM_OWNER_ID=
```

Lalu:

```bash
php artisan migrate --seed --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan telegram:webhook
```

## 5. Kunci bot ke akun Anda
1. Buka bot Anda di Telegram dan kirim `/start`. Bot membalas dengan **ID Telegram Anda**.
2. Isi `TELEGRAM_OWNER_ID=` dengan ID itu di `.env`, lalu jalankan `php artisan config:cache`.
3. Kirim `/menu`. Bot sekarang hanya melayani Anda.

## 6. Buka dashboard
Kunjungi sekali `https://keuangan.domainanda.com/masuk/FINANCE_ACCESS_KEY` di setiap perangkat (HP, laptop). Setelah itu cukup buka `https://keuangan.domainanda.com`.

> Jangan bagikan link `/masuk/...`. Kalau bocor, ganti `FINANCE_ACCESS_KEY`, lalu jalankan `php artisan config:cache`. Semua perangkat lama otomatis keluar.

## 7. Cron untuk ringkasan otomatis
Di **hPanel → Advanced → Cron Jobs**, tambahkan dengan jadwal *every minute*:

```
/usr/bin/php /home/uXXXX/domains/keuangan.domainanda.com/app/artisan schedule:run
```

Tes manual: `php artisan finance:ringkasan hari`

## Update setelah ada perubahan kode

```bash
cd ~/domains/keuangan.domainanda.com/app
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Aset CSS/JS (`public/build`) sudah ikut di-commit, jadi server tidak butuh Node.js. Kalau mengubah tampilan, jalankan `npm run build` di komputer sebelum commit.

## Kalau bot tidak membalas
- `php artisan telegram:webhook --info`, lalu lihat `last_error_message`.
- `tail -50 storage/logs/laravel.log`
- Pastikan `APP_URL` memakai `https://` dan sama persis dengan domain.
