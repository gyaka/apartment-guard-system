# Apartment Guard System

A comprehensive QR code-based visitor and resident management system for apartment security. This system enables guards to track check-ins and check-outs using QR codes, manage visitors, and maintain security records.

## 📋 Table of Contents

- [Features](#features)
- [Technologies Used](#technologies-used)
- [Requirements](#requirements)
- [Installation](#installation)
- [Database Setup](#database-setup)
- [Configuration](#configuration)
- [Usage](#usage)
- [File Structure](#file-structure)
- [User Roles](#user-roles)
- [Screenshots](#screenshots)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)
- [License](#license)

## ✨ Features

### For Administrators/Guards
- **Visitor Registration**: Register visitors and generate unique QR codes
- **QR Code Scanning**: Scan QR codes for check-in/check-out operations
- **Real-time Tracking**: Track visitor and resident movements
- **View Records**: Access comprehensive check-in/check-out history
- **Resident Management**: Create and manage resident accounts
- **Auto-generated QR Codes**: Automatic QR code generation for visitors and residents

### For Residents
- **Personal Dashboard**: View personal information and QR code
- **Self-service**: Access their unique QR code for entry/exit
- **Profile Management**: View address, contact details, and account information

### Security Features
- Password hashing for secure authentication
- Session-based access control
- Role-based authorization (Admin/Resident)
- Input sanitization to prevent SQL injection

## 🛠️ Technologies Used

### Backend
- **PHP 7.4+**: Server-side programming
- **MySQL**: Database management
- **Session Management**: User authentication and authorization

### Frontend
- **HTML5**: Structure and markup
- **CSS3**: Styling and responsive design
- **JavaScript**: Client-side interactions

### Libraries
- **html5-qrcode (v2.3.8)**: QR code scanning functionality
- **phpqrcode**: QR code generation library

## 📦 Requirements

- **XAMPP** (or equivalent LAMP/WAMP stack)
  - Apache Web Server
  - PHP 7.4 or higher
  - MySQL 5.7 or higher
- **Web Browser** (Chrome, Firefox, Edge, or Safari)
- **Webcam** (for QR code scanning functionality)

## 🚀 Installation

### Step 1: Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org](https://www.apachefriends.org)
2. Install XAMPP to your desired location (e.g., `C:\xampp`)
3. Start Apache and MySQL services from XAMPP Control Panel

### Step 2: Clone/Download Project
1. Clone or download this repository
2. Copy the project folder to XAMPP's `htdocs` directory:
   ```
   C:\xampp\htdocs\guardsystem\apartment guard\
   ```

### Step 3: Create Required Directories
Ensure the following directories exist and have write permissions:
```bash
qr_codes/
phpqrcode/cache/
```

## 🗄️ Database Setup

### Step 1: Create Database
1. Open phpMyAdmin at `http://localhost/phpmyadmin`
2. Create a new database named `apartment_security`
3. Select the database

### Step 2: Create Tables

**Users Table** (for residents and admins):
```sql
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `address` varchar(255) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','resident') DEFAULT 'resident',
  `qr_data` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_number` (`phone_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Visitors Table**:
```sql
CREATE TABLE `visitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visitor_name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `owner_name` varchar(255) NOT NULL,
  `plate_number` varchar(50) NOT NULL,
  `qr_code` varchar(100) NOT NULL,
  `qr_data` text NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Check-ins Table**:
```sql
CREATE TABLE `checkins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `qr_data` text NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `visitor_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'Checked In',
  `checkin_time` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

**Check-outs Table**:
```sql
CREATE TABLE `checkouts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `qr_data` text NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `visitor_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `checkout_time` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Step 3: Create Default Admin Account
```sql
INSERT INTO `users` (`address`, `owner_name`, `phone_number`, `password`, `role`) 
VALUES ('Admin Office', 'System Admin', '1234567890', '$2y$10$[hashed_password]', 'admin');
```

**Note**: Replace `[hashed_password]` with a properly hashed password. You can use the `admin_register.php` page to create the first admin account.

## ⚙️ Configuration

### Database Configuration
Edit the `database.php` file with your database credentials:

```php
<?php
$servername = "localhost";
$username = "root";         // Your MySQL username
$password = "123456";       // Your MySQL password
$dbname = "apartment_security";
$conn = new mysqli($servername, $username, $password, $dbname, 3306);
?>
```

### Folder Permissions
Ensure the following folders have write permissions:
- `qr_codes/` - Stores generated QR code images
- `phpqrcode/cache/` - Cache folder for QR code library

## 📖 Usage

### Access the System
Open your web browser and navigate to:
```
http://localhost/guardsystem/apartment%20guard/login.php
```

### First Time Setup
1. **Create Admin Account**:
   - Navigate to `admin_register.php`
   - Fill in the registration form
   - Login with admin credentials

2. **Create Residents**:
   - Login as admin
   - Go to "Create Resident" page
   - Enter resident details
   - System generates QR code automatically

3. **Register Visitors**:
   - Login as admin
   - Fill in visitor details on admin dashboard
   - Generate and download visitor QR code

### Daily Operations

#### For Guards/Admins:
1. **Check-In/Check-Out**:
   - Click "Scan QR Code"
   - Allow camera access
   - Scan visitor or resident QR code
   - System automatically records check-in/check-out

2. **View Records**:
   - Click "View Records"
   - See all check-in/check-out history
   - Filter by date, type, or name

#### For Residents:
1. Login to resident portal
2. View and download personal QR code
3. Present QR code at entrance/exit

## 📁 File Structure

```
apartment guard/
├── admin.php                  # Admin dashboard for visitor registration
├── admin_register.php         # Admin account creation
├── create_resident.php        # Resident account creation
├── database.php               # Database connection configuration
├── login.php                  # Login page for all users
├── logout.php                 # Logout handler
├── register.php               # User registration (deprecated)
├── resident.php               # Resident dashboard
├── scan_qr.php               # QR code scanning interface (primary)
├── scan_qr1.php              # Alternative QR scanner
├── view_records.php          # View check-in/check-out records
├── styles.css                # Global stylesheet
├── README.md                 # This file
│
├── qr_codes/                 # Generated QR code images
│   └── [generated QR codes]
│
├── phpqrcode/                # PHP QR code generation library
│   ├── qrlib.php
│   ├── phpqrcode.php
│   └── [other library files]
│
└── html5-qrcode-2.3.8/       # HTML5 QR code scanner library
    ├── minified/
    │   └── html5-qrcode.min.js
    └── [other library files]
```

## 👥 User Roles

### Admin/Guard
- Register visitors and generate QR codes
- Create resident accounts
- Scan QR codes for check-in/check-out
- View all records and history
- Manage system operations

### Resident
- View personal information
- Access personal QR code
- Download QR code for entry/exit
- View own profile details

## 🔍 Key Pages

| Page | Description | Access |
|------|-------------|--------|
| `login.php` | User authentication | Public |
| `admin_register.php` | Admin account creation | Public (first-time setup) |
| `admin.php` | Visitor registration dashboard | Admin only |
| `create_resident.php` | Create new resident accounts | Admin only |
| `scan_qr.php` | QR code scanning for check-in/out | Admin only |
| `view_records.php` | View all records | Admin only |
| `resident.php` | Resident personal dashboard | Resident only |

## 🐛 Troubleshooting

### Common Issues

**1. QR Code Generation Fails**
- Check if `qr_codes/` folder exists and has write permissions
- Verify phpqrcode library is properly installed
- Check PHP error logs

**2. QR Code Scanning Not Working**
- Ensure camera permissions are granted in browser
- Use HTTPS or localhost (some browsers require secure context)
- Check if webcam is properly connected
- Try using a different browser

**3. Database Connection Error**
- Verify MySQL service is running in XAMPP
- Check database credentials in `database.php`
- Ensure database `apartment_security` exists
- Verify all tables are created

**4. Login Issues**
- Verify user exists in database
- Check if password is properly hashed
- Clear browser cookies and session data
- Verify session handling is working

**5. Permission Denied Errors**
```bash
# Windows: Right-click folder → Properties → Security → Edit
# Grant "Full Control" to the web server user
```

### Browser Compatibility
- **Recommended**: Chrome 90+, Firefox 88+, Edge 90+
- Camera access requires HTTPS (except localhost)
- Enable JavaScript for full functionality

## 🔐 Security Notes

1. **Change Default Credentials**: Update database password in `database.php`
2. **HTTPS**: Use HTTPS in production for secure camera access
3. **Input Validation**: All user inputs are sanitized
4. **Password Security**: Passwords are hashed using PHP's `password_hash()`
5. **Session Security**: Implement session timeout in production
6. **File Upload**: Restrict file types and sizes if implementing file uploads

## 📝 Best Practices

1. **Regular Backups**: Backup database regularly
2. **Log Monitoring**: Check logs for suspicious activities
3. **Update Libraries**: Keep html5-qrcode and phpqrcode updated
4. **Clean Old Records**: Archive or delete old check-in/check-out records
5. **Test QR Codes**: Verify QR codes work before printing

## 🚀 Future Enhancements

- [ ] Email notifications for visitor arrivals
- [ ] SMS alerts to residents
- [ ] Multiple guard stations support
- [ ] Visitor photo capture
- [ ] Mobile app integration
- [ ] Advanced reporting and analytics
- [ ] Export records to PDF/Excel
- [ ] Visitor pre-registration
- [ ] Vehicle tracking system
- [ ] Integration with access control hardware

## 🤝 Contributing

Contributions are welcome! Please follow these steps:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 📞 Support

For issues and questions:
- Create an issue in the repository
- Check existing documentation
- Review troubleshooting section

## 📌 Version History

- **v1.0.0** (Current)
  - Initial release
  - Basic visitor and resident management
  - QR code generation and scanning
  - Check-in/check-out tracking
  - Admin and resident portals

---

**Note**: This system is designed for apartment security management. Ensure compliance with local privacy laws and regulations when collecting and storing personal information.

## 🎯 Quick Start Guide

### For First-Time Users:

1. **Install XAMPP** and start Apache + MySQL
2. **Create database** `apartment_security` in phpMyAdmin
3. **Run SQL scripts** to create tables
4. **Configure** `database.php` with your credentials
5. **Access** `http://localhost/guardsystem/apartment%20guard/admin_register.php`
6. **Create** your first admin account
7. **Login** and start managing visitors and residents

### For Daily Use:

1. **Login** as admin/guard
2. **Register visitors** → Generate QR codes
3. **Scan QR codes** → Check-in/Check-out
4. **View records** → Monitor activities

---

**Built with ❤️ for enhanced apartment security**
