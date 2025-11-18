# Scholarship Management System Deployment Guide

## Prerequisites

1. Web server with PHP 7.4+ support (Apache, Nginx, etc.)
2. MySQL 5.7+ database server
3. Composer (optional, for future enhancements)

## Deployment Steps

### 1. Database Setup

1. Create a new MySQL database:
   ```sql
   CREATE DATABASE scholarship;
   ```

2. Import the database schema:
   ```bash
   mysql -u [username] -p scholarship < database/schema.sql
   ```

### 2. Configuration

1. Update the database configuration in `backend/config.php`:
   ```php
   define('DB_HOST', 'your_database_host');
   define('DB_USER', 'your_database_username');
   define('DB_PASS', 'your_database_password');
   define('DB_NAME', 'scholarship');
   ```

### 3. Web Server Configuration

1. Point your web server's document root to the project directory
2. Ensure the following URL mappings work:
   - Login: `/frontend/login.html`
   - Admin Dashboard: `/frontend/admin/dashboard.html`
   - Sponsor Dashboard: `/frontend/sponsor/dashboard.html`

### 4. File Permissions

Set appropriate file permissions:
- Directories: 755
- Files: 644
- Config files: 600 (for sensitive data)

### 5. Security Considerations

1. Change the default admin password after first login
2. Use HTTPS in production
3. Regularly update dependencies
4. Implement backup procedures for the database

## Default Credentials

- Admin: admin / admin
- Sponsor: sponsor / sponsor

## API Endpoints

### Students
- GET `/backend/api/students.php` - Get all students
- GET `/backend/api/students.php?id={id}` - Get specific student
- POST `/backend/api/students.php` - Create new student
- POST `/backend/api/students.php?id={id}` - Update student
- DELETE `/backend/api/students.php?id={id}` - Delete student

### Sponsors
- GET `/backend/api/sponsors.php` - Get all sponsors
- GET `/backend/api/sponsors.php?id={id}` - Get specific sponsor
- POST `/backend/api/sponsors.php` - Create new sponsor
- POST `/backend/api/sponsors.php?id={id}` - Update sponsor
- DELETE `/backend/api/sponsors.php?id={id}` - Delete sponsor

### Guardians
- GET `/backend/api/guardians.php` - Get all guardians
- GET `/backend/api/guardians.php?id={id}` - Get specific guardian
- POST `/backend/api/guardians.php` - Create new guardian
- POST `/backend/api/guardians.php?id={id}` - Update guardian
- DELETE `/backend/api/guardians.php?id={id}` - Delete guardian

### Education Progress
- GET `/backend/api/progress.php` - Get all progress records
- GET `/backend/api/progress.php?id={id}` - Get specific progress record
- POST `/backend/api/progress.php` - Create new progress record
- POST `/backend/api/progress.php?id={id}` - Update progress record
- DELETE `/backend/api/progress.php?id={id}` - Delete progress record

### Users (Admin only)
- GET `/backend/includes/userdataprocess.php?action=fetch` - Get all users
- POST `/backend/includes/userdataprocess.php` with `action=save` - Create/update user
- GET `/backend/includes/userdataprocess.php?action=delete&id={id}` - Delete user

## Troubleshooting

1. If you get database connection errors, verify your database credentials in `config.php`
2. If pages don't load, check web server error logs
3. If API calls fail, ensure the backend directory has proper permissions