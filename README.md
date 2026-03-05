# EMS – Employee Management System

> **Ứng dụng demo kiểm thử bảo mật tĩnh (SAST)**  
> Chuyên đề: *"Ứng dụng kiểm thử bảo mật tĩnh (SAST) trong phát hiện lỗ hổng bảo mật ứng dụng Web"*

---

## Mục lục

- [Tổng quan](#tổng-quan)
- [Cài đặt & Chạy local](#cài-đặt--chạy-local)
- [Tài khoản test](#tài-khoản-test)
- [Cấu trúc thư mục](#cấu-trúc-thư-mục)
- [Danh sách lỗ hổng](#danh-sách-lỗ-hổng)

---

## Tổng quan

EMS là hệ thống quản lý nhân sự nội bộ doanh nghiệp, được xây dựng **có chủ đích** chứa nhiều lỗ hổng bảo mật phổ biến để phục vụ demo quét SAST bằng **Semgrep** hoặc **SonarQube**.

**Stack công nghệ:**

| Tầng | Công nghệ |
|------|-----------|
| Backend | PHP (thuần, không framework) |
| Database | MySQL 5.7+ / MariaDB 10+ |
| Frontend | HTML5 + Bootstrap 5.3 |
| Auth | Session-based (PHP session) |

---

## Cài đặt & Chạy local

### Yêu cầu

- **PHP** 7.4+ hoặc 8.x
- **MySQL** 5.7+ hoặc **MariaDB** 10.3+
- **XAMPP** / **WAMP** / **Laragon** (khuyến nghị)

### Bước 1 – Clone / Đặt project

```
D:\xampp\htdocs\webSAST\      (XAMPP)
C:\wamp64\www\webSAST\        (WAMP)
hoặc thư mục www của Laragon
```

### Bước 2 – Tạo database

Mở **phpMyAdmin** hoặc chạy lệnh MySQL:

```bash
mysql -u root -p < database.sql
```

Hoặc trong phpMyAdmin:
1. Tạo database `ems_db`
2. Import file `database.sql`

### Bước 3 – Cấu hình DB

Mở file `config/db.php` và chỉnh sửa thông tin kết nối nếu cần:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root123');   // <-- đổi theo mật khẩu MySQL của bạn
define('DB_NAME', 'ems_db');
```

### Bước 4 – Chạy ứng dụng

Khởi động Apache + MySQL trong XAMPP rồi truy cập:

```
http://localhost/webSAST/
```

---

## Tài khoản test

| Username | Password | Role | Ghi chú |
|----------|----------|------|---------|
| `admin` | `admin123` | Admin | Toàn quyền |
| `user` | `user123` | Employee | Hạn chế quyền |
| `hrmanager` | `hr123pass` | Admin | Mật khẩu lưu plaintext trong DB |

---

## Cấu trúc thư mục

```
webSAST/
├── index.html                      # Redirect đến login
├── database.sql                    # Schema + seed data
├── README.md                       # Hướng dẫn này
├── VULNERABILITIES.md              # Báo cáo lỗ hổng chi tiết
│
├── config/
│   └── db.php                      # [VULN] Hardcoded credentials
│
├── auth/
│   ├── login.php                   # [VULN] SQL Injection + Session fixation
│   └── logout.php                  # [VULN] No CSRF on logout
│
├── admin/
│   ├── dashboard.php               # [VULN] Broken Access Control
│   ├── users.php                   # [VULN] BAC + SQL Injection + Info Disclosure
│   ├── audit_log.php               # [VULN] BAC + XSS
│   └── employees/
│       ├── list.php                # [VULN] SQL Injection (filter) + XSS
│       ├── add.php                 # [VULN] SQL Injection + No Validation
│       ├── edit.php                # [VULN] SQL Injection + XSS Reflected
│       ├── view.php                # [VULN] SQL Injection + XSS Stored
│       ├── delete.php              # [VULN] SQL Injection + No CSRF
│       └── search.php              # [VULN] SQL Injection (nguy hiểm nhất) + XSS
│
├── user/
│   └── profile.php                 # [VULN] IDOR + Broken Access Control
│
├── includes/
│   ├── header.php                  # [VULN] XSS + Weak session check
│   └── footer.php                  # [VULN] PHP version disclosure
│
└── assets/
    ├── css/style.css
    └── js/main.js                  # [VULN] DOM XSS
```

---

## Danh sách lỗ hổng

Xem chi tiết trong file **[VULNERABILITIES.md](VULNERABILITIES.md)**

| # | Loại | File | CWE |
|---|------|------|-----|
| V-01 | SQL Injection | `auth/login.php` | CWE-89 |
| V-02 | SQL Injection | `admin/employees/search.php` | CWE-89 |
| V-03 | SQL Injection | `admin/employees/edit.php` | CWE-89 |
| V-04 | SQL Injection | `admin/employees/delete.php` | CWE-89 |
| V-05 | SQL Injection | `admin/employees/view.php` | CWE-89 |
| V-06 | SQL Injection | `admin/employees/list.php` | CWE-89 |
| V-07 | XSS Reflected | `admin/employees/search.php` | CWE-79 |
| V-08 | XSS Stored | `admin/employees/view.php` | CWE-79 |
| V-09 | XSS Reflected | `auth/login.php` | CWE-79 |
| V-10 | DOM XSS | `assets/js/main.js` | CWE-79 |
| V-11 | Hardcoded Credentials | `config/db.php` | CWE-798 |
| V-12 | Broken Access Control | `admin/dashboard.php` | CWE-284 |
| V-13 | Broken Access Control | `admin/users.php` | CWE-284 |
| V-14 | IDOR | `user/profile.php` | CWE-284 |
| V-15 | No CSRF Protection | Multiple files | CWE-352 |
| V-16 | No Input Validation | `admin/employees/add.php` | CWE-20 |
| V-17 | Information Disclosure | `config/db.php` | CWE-200 |
| V-18 | Weak Password Hashing | `admin/users.php` | CWE-916 |
| V-19 | Session Fixation | `auth/login.php` | CWE-384 |
| V-20 | Debug Mode ON | `config/db.php` | CWE-489 |

---

## Chạy SAST với Semgrep

```bash
# Cài đặt Semgrep
pip install semgrep

# Quét toàn bộ project
semgrep --config=auto ./

# Quét lỗi bảo mật PHP
semgrep --config=p/php ./

# Quét SQL Injection
semgrep --config=p/sql-injection ./

# Quét XSS
semgrep --config=p/xss ./
```

## Chạy SAST với SonarQube (Docker)

```bash
docker run -d --name sonarqube -p 9000:9000 sonarqube:community
# Truy cập http://localhost:9000
# Admin: admin / admin
# Tạo project → Upload source code
```

---

> ⚠️ **CẢNH BÁO**: Ứng dụng này chứa lỗ hổng bảo mật **có chủ đích**.  
> **KHÔNG** deploy lên môi trường production.  
> Chỉ dùng cho mục đích học tập và demo SAST.

$env:PYTHONUTF8=1; semgrep --config=auto ./   