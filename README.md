
<div align="center">

# 🏍️ RIDEON BACKEND

### Ride Smart, Earn More.

REST API for Financial Management and Vehicle Maintenance
for Ride-Hailing Drivers.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![REST API](https://img.shields.io/badge/REST_API-v1-009688?style=for-the-badge)
![Status](https://img.shields.io/badge/Status-In_Development-F59E0B?style=for-the-badge)

</div>

---

## 📖 About RIDEON

RIDEON merupakan aplikasi mobile yang dirancang untuk membantu
driver ojek online dalam mengelola pendapatan, pengeluaran,
perawatan kendaraan, serta laporan keuangan secara terstruktur
dan efisien.

Repository ini merupakan bagian backend RIDEON yang bertanggung
jawab dalam pengelolaan database, business logic, authentication,
security, dan penyediaan REST API untuk aplikasi Flutter.

## ✨ Planned Features

- [ ] Authentication (Login & Register)
- [ ] Token-Based Authentication
- [ ] User Profile & Settings
- [ ] Dashboard Summary
- [ ] Income Tracker
- [ ] Customer Tip Tracker
- [ ] Expense Tracker
- [ ] Vehicle Management
- [ ] Service Reminder
- [ ] Financial Report
- [ ] Daily, Weekly, and Monthly Reports
- [ ] REST API Documentation
- [ ] Production Deployment

## 🛠️ Technology Stack

| Technology | Description |
|------------|-------------|
| Laravel 12 | Backend Framework |
| PHP 8.2+ | Programming Language |
| MySQL | Relational Database |
| Laravel Sanctum | Planned API Authentication |
| REST API | Communication Architecture |
| Composer | Dependency Management |
| Postman | API Testing |
| Git & GitHub | Version Control |
| Railway | Planned Cloud Deployment |

## 🏗️ System Architecture

```mermaid
flowchart TD
    A[Flutter Mobile Application] <-->|HTTP / JSON| B[Laravel REST API v1]
    B --> C[Authentication Middleware]
    C --> D[Controller]
    D --> E[Business Logic]
    E --> F[Eloquent ORM]
    F <--> G[(MySQL Database)]
```

## 📂 Project Structure

```text
RIDEON-Backend/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   ├── Models/
│   └── Providers/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
└── README.md
```

## ⚙️ Installation & Setup

### 1. Clone Repository

```bash
git clone https://github.com/Sams-Yd/RIDEON-Backend.git
cd RIDEON-Backend
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Linux / macOS:

```bash
cp .env.example .env
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Configure Database

Create a MySQL database named `rideon_db`.

Update the database configuration in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rideon_db
DB_USERNAME=root
DB_PASSWORD=
```

Adjust the database credentials according to your environment.

### 6. Run Database Migration

After the database schema has been implemented:

```bash
php artisan migrate
```

### 7. Run Development Server

```bash
php artisan serve
```

Development server:

```text
http://127.0.0.1:8000
```

## 🔌 API Configuration

| Environment | Base URL |
|-------------|----------|
| Local | http://127.0.0.1:8000/api/v1 |
| Production | Coming Soon |

API Version: `v1`

Data Format: `JSON`

Planned Authentication: `Bearer Token`

### Available System Endpoint

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | /up | Laravel Health Check |

## 📡 Planned API Modules

| Module | Planned Endpoint | Status |
|--------|------------------|--------|
| System | /api/v1/health | Planned |
| Authentication | /api/v1/auth | Planned |
| Profile | /api/v1/profile | Planned |
| Dashboard | /api/v1/dashboard | Planned |
| Income | /api/v1/incomes | Planned |
| Expense | /api/v1/expenses | Planned |
| Vehicle | /api/v1/vehicles | Planned |
| Service Reminder | /api/v1/service-reminders | Planned |
| Financial Report | /api/v1/reports | Planned |

## 🛵 Service Reminder

Service Reminder dirancang berdasarkan tanggal servis terakhir
dan interval servis dalam satuan bulan.

Sistem akan menghitung jadwal servis berikutnya berdasarkan
tanggal dan interval yang ditentukan oleh pengguna.

## 🧪 Testing

Run Laravel automated tests:

```bash
php artisan test
```

Manual API testing is performed using Postman.

Postman Collection:

- RIDEON REST API v1

Environments:

- RIDEON Local
- RIDEON Production

## 🌿 Git Branch Strategy

| Branch | Purpose |
|--------|---------|
| main | Stable source code |
| develop | Active development |
| feature/* | New feature development |
| fix/* | Bug fixes |
| hotfix/* | Critical production fixes |

## 📝 Commit Convention

```text
feat: add new feature
fix: resolve application bug
docs: update documentation
refactor: improve code structure
test: add automated tests
chore: update project configuration
```

## 🗺️ Development Roadmap

- [ ] Phase 1 - Project Foundation
- [ ] Phase 2 - Database & Security
- [ ] Phase 3 - Core Features
- [ ] Phase 4 - API Finalization & Integration
- [ ] Phase 5 - Testing & Deployment

## 🔒 Security

- Environment variables must not be committed.
- Database credentials must remain confidential.
- API authentication will use Laravel Sanctum.
- Sensitive endpoints will require authentication.
- Production debug mode must be disabled.
- Request validation will be implemented.

## 👨‍💻 Development Team

| Role | Developer |
|------|-----------|
| Backend Developer | Samshi Yudha Pratama |
| Frontend Developer | Dzakwan Arya |

## 🎓 Academic Project

Universitas Logistik dan Bisnis Internasional (ULBI)

D4 Teknik Informatika

Pemrograman 4

## 📄 License

This project is currently developed for academic purposes.

---

<div align="center">

### 🏍️ RIDEON

**Ride Smart, Earn More.**

Made with ❤️ by RIDEON Development Team

</div>

## Production Deployment

RIDEON Backend is deployed on Railway and ready for frontend integration.

| Information | Value |
|---|---|
| API Version | v1 |
| Documentation Revision | 1.0.0-production |
| Production URL | https://rideon-backend-production.up.railway.app/api/v1 |
| Hosting | Railway |
| PHP Production | 8.3.38 |
| Framework | Laravel 12 |
| Database | MySQL |
| Authentication | Laravel Sanctum |
| Local Automated Tests | 75/75 PASS |
| Production Smoke Tests | 20/20 PASS |
| Frontend Integration | Pending |

### Production Endpoints

- API Base URL: https://rideon-backend-production.up.railway.app/api/v1
- System Health Check: https://rideon-backend-production.up.railway.app/api/v1/health
- Laravel Health Check: https://rideon-backend-production.up.railway.app/up

### API Documentation

- [API Contract](docs/API_CONTRACT.md)
- [Database Schema](docs/DATABASE_SCHEMA.md)
- [OpenAPI Specification](docs/openapi.yaml)
- [Postman Collection](docs/postman/RIDEON.postman_collection.json)
- [Local Environment](docs/postman/RIDEON_Local.postman_environment.json)
- [Production Environment](docs/postman/RIDEON_Production.postman_environment.json)

Production credentials and tokens are not included in the repository.
Use dedicated development accounts for integration testing.

Primary vehicle and offline write are not implemented in the current API.
Frontend integration and device notification testing remain pending.
