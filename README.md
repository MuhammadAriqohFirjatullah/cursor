# Forest Conservation Document Security System

Sistem pengamanan dokumen konservasi hutan tropis yang dibangun dengan Laravel 12 dan PHP 8.3. Sistem ini menyediakan fitur enkripsi dokumen, audit logging, role-based access control, dan integrasi ClamAV untuk scanning malware.

## 🚀 Fitur Utama

### 🔐 Autentikasi & Otorisasi
- **Laravel Breeze** untuk autentikasi dasar
- **Spatie Laravel Permission** untuk role-based access control
- **3 Role utama**: Admin, Researcher, Auditor
- **Sanctum** untuk API authentication

### 📄 Manajemen Dokumen
- Upload file: PDF, DOCX, JPG/PNG, CSV
- **Enkripsi AES-256-GCM** untuk keamanan maksimal
- **Versioning dokumen** dengan riwayat lengkap
- **Metadata lengkap**: judul, deskripsi, sensitivity level, hash SHA-256
- **Preview dengan watermark** dinamis
- **Integrasi ClamAV** untuk scanning malware

### 🔍 Audit & Logging
- **Audit trail lengkap** untuk semua aktivitas
- **Append-only logs** untuk integritas data
- **Export audit logs** ke CSV
- **Real-time monitoring** aktivitas user

### 🛡️ Keamanan
- **Enkripsi file** menggunakan AES-256-GCM
- **Hash SHA-256** untuk verifikasi integritas
- **ClamAV integration** untuk deteksi malware
- **Rate limiting** untuk API endpoints
- **Security headers** lengkap

## 📋 Persyaratan Sistem

- **PHP**: 8.3 atau lebih tinggi
- **Composer**: 2.0 atau lebih tinggi
- **MySQL**: 8.0 atau lebih tinggi
- **Redis**: 7.0 atau lebih tinggi
- **ClamAV**: Latest stable
- **Docker**: 20.10 atau lebih tinggi (opsional)

## 🛠️ Instalasi

### Metode 1: Instalasi Manual

1. **Clone repository**
```bash
git clone <repository-url>
cd forest-conservation-docs
```

2. **Install dependencies**
```bash
composer install
```

3. **Setup environment**
```bash
cp env.example .env
```

4. **Generate application key**
```bash
php artisan key:generate
```

5. **Generate document encryption key**
```bash
php artisan key:generate --show
# Copy key ke DOCUMENT_ENCRYPTION_KEY di .env
```

6. **Configure database**
Edit file `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=forest_conservation_docs
DB_USERNAME=root
DB_PASSWORD=your_password
```

7. **Run migrations**
```bash
php artisan migrate
```

8. **Seed database**
```bash
php artisan db:seed
```

9. **Setup storage permissions**
```bash
chmod -R 775 storage
chmod -R 775 bootstrap/cache
```

10. **Start queue worker**
```bash
php artisan queue:work
```

### Metode 2: Docker (Recommended)

1. **Clone repository**
```bash
git clone <repository-url>
cd forest-conservation-docs
```

2. **Setup environment**
```bash
cp env.example .env
```

3. **Generate application key**
```bash
php artisan key:generate
```

4. **Start services**
```bash
docker-compose up -d
```

5. **Run migrations dan seed**
```bash
docker-compose exec app php artisan migrate --seed
```

6. **Setup storage permissions**
```bash
docker-compose exec app chmod -R 775 storage
docker-compose exec app chmod -R 775 bootstrap/cache
```

## 🔧 Konfigurasi

### Environment Variables

Edit file `.env` untuk konfigurasi:

```env
# Application
APP_NAME="Forest Conservation Document Security System"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=forest_conservation_docs
DB_USERNAME=root
DB_PASSWORD=your_password

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Queue
QUEUE_CONNECTION=redis

# Cache
CACHE_STORE=redis

# Document Security
DOCUMENT_ENCRYPTION_KEY=your_encryption_key_here
DOCUMENT_STORAGE_PATH=documents
DOCUMENT_MAX_SIZE=10240
DOCUMENT_ALLOWED_TYPES=pdf,docx,jpg,jpeg,png,csv

# ClamAV
CLAMAV_HOST=127.0.0.1
CLAMAV_PORT=3310
CLAMAV_TIMEOUT=30

# Audit
AUDIT_LOG_RETENTION_DAYS=365
```

### ClamAV Setup

1. **Install ClamAV**
```bash
# Ubuntu/Debian
sudo apt-get install clamav clamav-daemon

# CentOS/RHEL
sudo yum install clamav clamav-update

# macOS
brew install clamav
```

2. **Update virus definitions**
```bash
sudo freshclam
```

3. **Start ClamAV daemon**
```bash
sudo systemctl start clamav-daemon
sudo systemctl enable clamav-daemon
```

## 👥 User Default

Setelah menjalankan seeder, user default yang tersedia:

| Role | Email | Password | Deskripsi |
|------|-------|----------|-----------|
| Admin | admin@forest-conservation.com | admin123 | Full access ke semua fitur |
| Researcher | researcher@forest-conservation.com | researcher123 | Upload, view, download dokumen |
| Auditor | auditor@forest-conservation.com | auditor123 | View audit logs saja |

**⚠️ PENTING**: Ganti password default setelah instalasi pertama!

## 🚀 Menjalankan Server

### Development Server
```bash
php artisan serve
```

### Production dengan Docker
```bash
docker-compose up -d
```

### Queue Worker
```bash
php artisan queue:work --verbose --tries=3 --timeout=90
```

### Scheduler (untuk maintenance tasks)
```bash
php artisan schedule:work
```

## 📚 API Documentation

### Authentication
Semua API endpoints memerlukan authentication menggunakan Laravel Sanctum.

```bash
# Login
POST /api/login
{
    "email": "user@example.com",
    "password": "password"
}

# Response
{
    "token": "1|abc123...",
    "user": { ... }
}
```

### Document Endpoints

```bash
# List documents
GET /api/documents

# Upload document
POST /api/documents
Content-Type: multipart/form-data
{
    "title": "Document Title",
    "description": "Document Description",
    "file": <file>,
    "sensitivity_level": "internal"
}

# Download document
GET /api/documents/{id}/download

# Get document details
GET /api/documents/{id}

# Update document
PUT /api/documents/{id}

# Delete document
DELETE /api/documents/{id}
```

### Audit Log Endpoints

```bash
# List audit logs
GET /api/audit-logs

# Get audit statistics
GET /api/audit-logs/statistics/overview

# Export audit logs
GET /api/audit-logs/export/csv

# Get logs for specific document
GET /api/audit-logs/document/{documentId}
```

### Shared Link Endpoints

```bash
# Create shared link
POST /api/documents/{documentId}/shared-links
{
    "password": "optional_password",
    "max_downloads": 10,
    "expires_at": "2024-12-31 23:59:59",
    "permissions": ["view", "download"]
}

# Access shared document
GET /api/shared/{token}

# Download shared document
GET /api/shared/{token}/download
```

## 🔒 Keamanan

### Enkripsi Dokumen
- Menggunakan **AES-256-GCM** untuk enkripsi file
- **IV (Initialization Vector)** unik untuk setiap file
- **Authentication tag** untuk verifikasi integritas
- **Key management** terpusat

### Audit Trail
- **Append-only logs** untuk mencegah modifikasi
- **IP tracking** dan user agent logging
- **Session tracking** untuk analisis keamanan
- **Metadata logging** untuk konteks lengkap

### Access Control
- **Role-based permissions** dengan Spatie Laravel Permission
- **Policy-based authorization** untuk fine-grained control
- **Rate limiting** untuk mencegah abuse
- **CSRF protection** untuk web endpoints

## 🐳 Docker Services

| Service | Port | Description |
|---------|------|-------------|
| nginx | 80, 443 | Web server |
| app | 9000 | PHP-FPM application |
| mysql | 3306 | Database |
| redis | 6379 | Cache & Queue |
| clamav | 3310 | Antivirus scanning |
| queue | - | Background job processor |
| scheduler | - | Cron job processor |

## 📊 Monitoring

### Health Checks
```bash
# Application health
GET /health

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

# Nginx logs
docker-compose logs nginx

# Queue logs
docker-compose logs queue
```

## 🔧 Maintenance

### Backup Database
```bash
# Manual backup
mysqldump -u root -p forest_conservation_docs > backup.sql

# Automated backup (add to crontab)
0 2 * * * mysqldump -u root -p forest_conservation_docs > /backups/backup_$(date +\%Y\%m\%d).sql
```

### Cleanup Old Logs
```bash
# Clean audit logs older than 1 year
php artisan audit:cleanup --days=365

# Clean failed jobs
php artisan queue:flush
```

### Update Dependencies
```bash
# Update Composer packages
composer update

# Update Docker images
docker-compose pull
docker-compose up -d
```

## 🐛 Troubleshooting

### Common Issues

1. **Permission denied errors**
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

2. **ClamAV connection failed**
```bash
# Check if ClamAV is running
sudo systemctl status clamav-daemon

# Test connection
telnet localhost 3310
```

3. **Queue jobs not processing**
```bash
# Check queue worker
php artisan queue:work --verbose

# Restart queue worker
php artisan queue:restart
```

4. **File upload errors**
```bash
# Check PHP upload limits
php -i | grep upload

# Check nginx client_max_body_size
grep client_max_body_size docker/nginx/nginx.conf
```

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📞 Support

Untuk bantuan dan dukungan:
- Email: support@forest-conservation.com
- Documentation: [Wiki](https://github.com/your-repo/wiki)
- Issues: [GitHub Issues](https://github.com/your-repo/issues)

## 🔄 Changelog

### v1.0.0 (2024-01-01)
- Initial release
- Document upload and encryption
- Role-based access control
- Audit logging
- ClamAV integration
- Docker support

---

**⚠️ Disclaimer**: Sistem ini dirancang untuk keamanan dokumen konservasi hutan. Pastikan untuk melakukan backup reguler dan mengikuti best practices keamanan.
