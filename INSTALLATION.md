# 🚀 Panduan Instalasi Forest Conservation Document Security System

## 📋 Persyaratan Sistem

### Minimum Requirements:
- **PHP**: 8.3 atau lebih tinggi
- **Composer**: 2.0 atau lebih tinggi
- **MySQL**: 8.0 atau lebih tinggi
- **Redis**: 7.0 atau lebih tinggi (opsional untuk development)
- **ClamAV**: Latest stable (opsional untuk development)

### Recommended:
- **Docker**: 20.10 atau lebih tinggi
- **Docker Compose**: 2.0 atau lebih tinggi

## 🛠️ Metode Instalasi

### Metode 1: Instalasi Otomatis (Windows)

1. **Jalankan script instalasi otomatis:**
```bash
# Double-click file install.bat
# Atau jalankan di Command Prompt:
install.bat
```

2. **Script akan otomatis:**
   - Install dependencies Composer
   - Setup environment file
   - Generate application key
   - Create storage directories
   - Run database migrations
   - Seed database dengan data default
   - Create storage links

### Metode 2: Instalasi Manual

#### Step 1: Install Dependencies
```bash
composer install
```

#### Step 2: Setup Environment
```bash
# Copy environment file
copy env.example .env

# Generate application key
php artisan key:generate
```

#### Step 3: Configure Database
Edit file `.env` dan sesuaikan konfigurasi database:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=forest_conservation_docs
DB_USERNAME=root
DB_PASSWORD=your_password
```

#### Step 4: Setup Storage
```bash
# Create storage directories
mkdir storage\app\documents
mkdir storage\app\encrypted
mkdir storage\app\thumbnails
mkdir storage\app\exports

# Set permissions (Windows)
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

# Create storage link
php artisan storage:link
```

#### Step 5: Database Setup
```bash
# Run migrations
php artisan migrate

# Seed database
php artisan db:seed
```

### Metode 3: Docker (Recommended)

#### Step 1: Setup Environment
```bash
copy env.example .env
php artisan key:generate
```

#### Step 2: Start Services
```bash
docker-compose up -d
```

#### Step 3: Setup Database
```bash
# Run migrations
docker-compose exec app php artisan migrate --seed

# Set permissions
docker-compose exec app chmod -R 775 storage
docker-compose exec app chmod -R 775 bootstrap/cache
```

## 🚀 Menjalankan Aplikasi

### Development Mode

#### Option 1: Laravel Development Server
```bash
# Jalankan script
start-dev.bat

# Atau manual
php artisan serve
```
Aplikasi akan tersedia di: http://localhost:8000

#### Option 2: Docker
```bash
docker-compose up -d
```
Aplikasi akan tersedia di: http://localhost

### Production Mode

#### Option 1: Docker (Recommended)
```bash
# Update environment untuk production
# Edit .env file:
APP_ENV=production
APP_DEBUG=false

# Start services
docker-compose up -d
```

#### Option 2: Manual Setup
```bash
# Install dependencies untuk production
composer install --optimize-autoloader --no-dev

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Start queue worker
php artisan queue:work --daemon
```

## 🔧 Konfigurasi Tambahan

### Redis Setup (Opsional)
```bash
# Install Redis
# Windows: Download dari https://github.com/microsoftarchive/redis/releases
# Linux: sudo apt-get install redis-server
# macOS: brew install redis

# Start Redis
redis-server

# Test connection
redis-cli ping
```

### ClamAV Setup (Opsional)
```bash
# Install ClamAV
# Windows: Download dari https://www.clamav.net/downloads
# Linux: sudo apt-get install clamav clamav-daemon
# macOS: brew install clamav

# Update virus definitions
sudo freshclam

# Start ClamAV daemon
sudo systemctl start clamav-daemon
```

### Queue Worker
```bash
# Start queue worker untuk processing dokumen
start-queue.bat

# Atau manual
php artisan queue:work --verbose --tries=3 --timeout=90
```

## 👥 User Default

Setelah instalasi, user default yang tersedia:

| Role | Email | Password | Deskripsi |
|------|-------|----------|-----------|
| **Admin** | admin@forest-conservation.com | admin123 | Full access ke semua fitur |
| **Researcher** | researcher@forest-conservation.com | researcher123 | Upload, view, download dokumen |
| **Auditor** | auditor@forest-conservation.com | auditor123 | View audit logs saja |

**⚠️ PENTING**: Ganti password default setelah instalasi pertama!

## 🔍 Troubleshooting

### Common Issues:

#### 1. Composer Install Failed
```bash
# Update Composer
composer self-update

# Clear cache
composer clear-cache

# Try again
composer install
```

#### 2. Database Connection Failed
```bash
# Check database service
# MySQL: net start mysql
# PostgreSQL: net start postgresql

# Verify credentials in .env file
# Test connection
php artisan tinker
>>> DB::connection()->getPdo();
```

#### 3. Permission Denied
```bash
# Windows
icacls storage /grant Everyone:F /T
icacls bootstrap\cache /grant Everyone:F /T

# Linux/macOS
sudo chown -R www-data:www-data storage
sudo chown -R www-data:www-data bootstrap/cache
sudo chmod -R 775 storage
sudo chmod -R 775 bootstrap/cache
```

#### 4. Storage Link Failed
```bash
# Remove existing link
rm public/storage

# Create new link
php artisan storage:link
```

#### 5. Queue Worker Not Processing
```bash
# Check Redis connection
redis-cli ping

# Restart queue worker
php artisan queue:restart
php artisan queue:work
```

#### 6. ClamAV Connection Failed
```bash
# Check if ClamAV is running
sudo systemctl status clamav-daemon

# Test connection
telnet localhost 3310
```

## 📊 Monitoring

### Health Checks
```bash
# Application health
curl http://localhost:8000/health

# Database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Redis connection
php artisan tinker
>>> Redis::ping();
```

### Logs
```bash
# Application logs
tail -f storage/logs/laravel.log

# Audit logs
tail -f storage/logs/audit.log

# Security logs
tail -f storage/logs/security.log
```

## 🔄 Maintenance

### Backup Database
```bash
# Manual backup
mysqldump -u root -p forest_conservation_docs > backup.sql

# Automated backup (add to crontab)
0 2 * * * mysqldump -u root -p forest_conservation_docs > /backups/backup_$(date +\%Y\%m\%d).sql
```

### Update Dependencies
```bash
# Update Composer packages
composer update

# Update Docker images
docker-compose pull
docker-compose up -d
```

### Clear Caches
```bash
# Clear all caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Optimize for production
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 📞 Support

Jika mengalami masalah:
1. Check logs di `storage/logs/`
2. Verify semua requirements terpenuhi
3. Pastikan database dan Redis berjalan
4. Check konfigurasi di file `.env`

---

**🎉 Selamat! Aplikasi Forest Conservation Document Security System siap digunakan!**
