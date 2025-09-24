# ⚡ Quick Start Guide

## 🚀 Instalasi Cepat (5 Menit)

### Option 1: Instalasi Otomatis
```bash
# 1. Double-click file install.bat
# 2. Tunggu instalasi selesai
# 3. Buka http://localhost:8000
```

### Option 2: Docker (Recommended)
```bash
# 1. Copy environment
copy env.example .env

# 2. Generate key
php artisan key:generate

# 3. Start dengan Docker
docker-compose up -d

# 4. Setup database
docker-compose exec app php artisan migrate --seed

# 5. Buka http://localhost
```

### Option 3: Manual
```bash
# 1. Install dependencies
composer install

# 2. Setup environment
copy env.example .env
php artisan key:generate

# 3. Configure database di .env file

# 4. Run migrations
php artisan migrate --seed

# 5. Start server
php artisan serve

# 6. Buka http://localhost:8000
```

## 👥 Login Default

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@forest-conservation.com | admin123 |
| Researcher | researcher@forest-conservation.com | researcher123 |
| Auditor | auditor@forest-conservation.com | auditor123 |

## 🔧 Services

### Start Development Server
```bash
start-dev.bat
# atau
php artisan serve
```

### Start Queue Worker
```bash
start-queue.bat
# atau
php artisan queue:work
```

### Start dengan Docker
```bash
docker-compose up -d
```

## 📱 API Endpoints

### Authentication
```bash
POST /api/login
{
    "email": "admin@forest-conservation.com",
    "password": "admin123"
}
```

### Documents
```bash
# List documents
GET /api/documents

# Upload document
POST /api/documents
Content-Type: multipart/form-data

# Download document
GET /api/documents/{id}/download
```

### Audit Logs
```bash
# List audit logs
GET /api/audit-logs

# Export audit logs
GET /api/audit-logs/export/csv
```

## 🛡️ Fitur Keamanan

- ✅ **Enkripsi AES-256-GCM** untuk semua dokumen
- ✅ **ClamAV malware scanning** otomatis
- ✅ **Role-based access control** (Admin, Researcher, Auditor)
- ✅ **Audit logging** lengkap untuk semua aktivitas
- ✅ **Document versioning** dengan riwayat lengkap
- ✅ **Shared links** dengan password protection

## 🔍 Troubleshooting

### Database Connection Error
```bash
# Check MySQL service
net start mysql

# Verify .env configuration
DB_HOST=127.0.0.1
DB_DATABASE=forest_conservation_docs
DB_USERNAME=root
DB_PASSWORD=your_password
```

### Permission Denied
```bash
# Windows
icacls storage /grant Everyone:F /T

# Linux/macOS
sudo chmod -R 775 storage
```

### Queue Not Working
```bash
# Check Redis
redis-cli ping

# Restart queue
php artisan queue:restart
```

## 📊 Monitoring

### Health Check
```bash
curl http://localhost:8000/health
```

### Logs
```bash
# Application logs
tail -f storage/logs/laravel.log

# Audit logs
tail -f storage/logs/audit.log
```

---

**🎯 Aplikasi siap digunakan dalam 5 menit!**
