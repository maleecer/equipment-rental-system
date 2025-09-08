# 🛠️ Development Setup Guide

This guide will help you set up the Equipment Rental Management System for development or production use.

## 📋 Prerequisites

### Required Software
- **PHP 8.0+** with the following extensions:
  - PDO (PHP Data Objects)
  - PDO MySQL driver
  - mbstring
  - openssl
  - curl
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Web Server** (Apache, Nginx, or PHP built-in server for development)

### Recommended Tools
- **Git** for version control
- **Composer** for PHP dependency management (if using external libraries)
- **Code Editor** (VS Code, PhpStorm, etc.)

## 🚀 Quick Setup (Development)

### 1. Clone the Repository
```bash
git clone https://github.com/yourusername/equipment-rental-system.git
cd equipment-rental-system
```

### 2. Configure Database Connection
```bash
# Copy the example configuration files
cp config/config.php.example config/config.php
cp config/db_connection.php.example config/db_connection.php

# Edit the configuration files with your database credentials
# config/config.php - Update DB_HOST, DB_NAME, DB_USER, DB_PASS
# config/db_connection.php - Usually no changes needed
```

### 3. Set Up Database
```bash
# Create database and import schema
mysql -u your_username -p
CREATE DATABASE equipment_rental;
USE equipment_rental;
SOURCE database_schema.sql;
EXIT;
```

### 4. Start Development Server
```bash
# Using PHP built-in server (for development only)
php -S localhost:8000

# Or using XAMPP/WAMP/MAMP
# Place the project in htdocs/www folder and access via http://localhost/equipment-rental-system
```

### 5. Access the Application
- Open your browser and go to `http://localhost:8000`
- The system should load with the dashboard

## 🌐 Production Setup

### 1. Web Server Configuration

#### Apache (.htaccess)
```apache
# Already included in the project
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"
```

#### Nginx
```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /path/to/equipment-rental-system;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Security
    location ~ /\. {
        deny all;
    }
}
```

### 2. File Permissions
```bash
# Set proper permissions
chmod 755 -R /path/to/equipment-rental-system
chmod 644 -R /path/to/equipment-rental-system/config
chmod 600 /path/to/equipment-rental-system/config/config.php
chmod 600 /path/to/equipment-rental-system/config/db_connection.php

# If using uploads folder
mkdir uploads
chmod 755 uploads
```

### 3. Security Hardening

#### Environment Variables (Recommended)
Create a `.env` file (ignored by git):
```env
DB_HOST=localhost
DB_NAME=equipment_rental
DB_USER=your_username
DB_PASS=your_secure_password
APP_URL=https://your-domain.com
DEBUG_MODE=false
```

#### Hide Sensitive Files
Add to your web server configuration:
```apache
# Apache
<Files "config.php">
    Order deny,allow
    Deny from all
</Files>

<Files "db_connection.php">
    Order deny,allow
    Deny from all
</Files>
```

## 🔧 Configuration Options

### Database Settings
- **DB_HOST**: Database server hostname (usually 'localhost')
- **DB_NAME**: Database name ('equipment_rental' by default)
- **DB_USER**: MySQL username
- **DB_PASS**: MySQL password

### Application Settings
- **APP_URL**: Your domain URL
- **APP_TIMEZONE**: Timezone for date/time operations
- **CURRENCY_SYMBOL**: Currency symbol ('Rs.' for Sri Lankan Rupees)
- **DEBUG_MODE**: Enable/disable debug mode

### Email Configuration (Optional)
For automatic notifications:
- **SMTP_HOST**: Email server hostname
- **SMTP_USERNAME**: Email username
- **SMTP_PASSWORD**: Email password or app password

## 🐛 Troubleshooting

### Common Issues

#### Database Connection Error
```
Error: Database connection failed
```
**Solution**: Check your database credentials in `config/config.php`

#### Permission Denied Errors
```
Error: Permission denied
```
**Solution**: Check file permissions and ensure web server can read files

#### PHP Extension Missing
```
Error: PDO extension not found
```
**Solution**: Install required PHP extensions

### Debug Mode
Enable debug mode in `config/config.php`:
```php
define('DEBUG_MODE', true);
```

This will show detailed error messages to help identify issues.

## 🔄 Updates and Maintenance

### Updating the System
```bash
# Backup your database first
mysqldump -u username -p equipment_rental > backup_$(date +%Y%m%d).sql

# Pull latest changes
git pull origin main

# Check for any database schema updates
# Apply new migrations if any

# Clear any cached files
rm -rf cache/*
```

### Regular Maintenance
- **Database Backups**: Set up automated daily backups
- **Log Monitoring**: Check error logs regularly
- **Security Updates**: Keep PHP and MySQL updated
- **Performance Monitoring**: Monitor application performance

## 📊 Performance Optimization

### Database Optimization
```sql
-- Add indexes for better performance
CREATE INDEX idx_rentals_status ON rentals(status);
CREATE INDEX idx_rentals_dates ON rentals(rental_date, return_due_date);
CREATE INDEX idx_equipment_status ON equipment(availability_status);
```

### PHP Optimization
- Enable **OPcache** for better PHP performance
- Use **APCu** for user data caching
- Optimize **php.ini** settings for your server

### Web Server Optimization
- Enable **gzip compression**
- Set proper **cache headers**
- Use **HTTP/2** if available

## 📱 Mobile Development

The system is already responsive, but for mobile app development:
- **API Endpoints**: Can be added for mobile app integration
- **PWA Features**: Can be implemented for app-like experience
- **Offline Support**: Can be added using service workers

## 🤝 Getting Help

If you encounter issues:
1. Check this setup guide
2. Review the main README.md
3. Check existing GitHub issues
4. Create a new issue with detailed information

---

**Happy Coding! 🚀**
