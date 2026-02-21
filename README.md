# ADMS Pharmacy Management System

A comprehensive, professional-grade pharmacy management system designed for modern pharmacies. This web-based solution built with PHP and MySQL provides complete end-to-end tools for managing medicines inventory, processing Point of Sale (POS) transactions, generating detailed reports, and maintaining complete audit trails of all system activities.

![ADMS Pharmacy Management System](images/screenshot-dashboard.png)

---

## 📋 Table of Contents

- [Overview](#overview)
- [Screenshots](#screenshots)
- [Features](#features)
- [System Requirements](#system-requirements)
- [Installation](#installation)
- [Database Setup](#database-setup)
- [Configuration](#configuration)
- [Default Credentials](#default-credentials)
- [User Roles](#user-roles)
- [File Structure](#file-structure)
- [Usage Guide](#usage-guide)
- [API Endpoints](#api-endpoints)
- [Security Features](#security-features)
- [Troubleshooting](#troubleshooting)
- [Support](#support)

---

## 📖 Overview

ADMS Pharmacy Management System is a fully-featured pharmacy management solution that streamlines operations for modern pharmacies. Whether you're managing a single pharmacy location or multiple branches, this system provides intuitive tools for:

- **Efficient Sales Processing** - Fast POS system for quick customer checkouts
- **Inventory Management** - Real-time stock tracking with automated low-stock alerts
- **Comprehensive Reporting** - Detailed analytics on sales, profits, and inventory
- **Staff Management** - User account management with role-based access control
- **Activity Audit Trail** - Complete logging of all system activities for compliance and security

The system is designed with usability in mind, featuring a responsive interface that works seamlessly across desktop, tablet, and mobile devices.

---

## 📸 Screenshots

### Login & Authentication
![Login Interface](images/screenshot-login.png)

### Admin Dashboard
![Admin Dashboard](images/screenshot-admin-dashboard.png)

### Point of Sale (POS) System
![POS Interface](images/screenshot-pos.png)

### Medicine Management
![Medicine Inventory](images/screenshot-medicine-management.png)

### Sales Reports
![Sales Reports](images/screenshot-reports.png)

### Sales Staff Dashboard
![Sales Dashboard](images/screenshot-sales-dashboard.png)

---

## ✨ Key Features

### 🛒 Point of Sale (POS) System
- **Fast Medicine Search** - Quick autocomplete search for rapid checkout
- **Real-time Inventory Updates** - Stock levels updated instantly during sales
- **Receipt Generation** - Automated receipt printing with transaction details
- **Quick Transactions** - Streamlined checkout process for maximum efficiency

### 📦 Inventory Management
- **Medicine Database** - Comprehensive medicine records with detailed information
- **Stock Tracking** - Real-time inventory levels and stock history
- **Low Stock Alerts** - Automatic notifications when items fall below reorder level
- **Reorder Management** - Quick reorder level configuration for each product
- **Expiry Tracking** - Monitor medicine expiration dates

### 📊 Reporting & Analytics
- **Daily Reports** - Sales summary for each business day
- **Monthly Analytics** - Comprehensive monthly performance metrics
- **Product Reports** - Best-selling products and sales trends
- **Profit Calculations** - Detailed profit margins and financial metrics
- **Export Capabilities** - Generate and export reports in multiple formats
- **Custom Date Ranges** - Filter reports by custom time periods

### 👥 Staff & User Management
- **User Accounts** - Create and manage pharmacy staff accounts
- **Role-Based Access** - Admin and Sales Staff roles with different permissions
- **Profile Management** - Staff can update personal information and passwords
- **Performance Tracking** - Monitor individual staff sales metrics

### 🔒 Security & Compliance
- **Password Hashing** - Secure password storage with bcrypt (PASSWORD_DEFAULT)
- **SQL Injection Prevention** - Prepared statements throughout the system
- **Session Management** - Secure session handling with role-based access control
- **Activity Audit Trail** - Complete logging of all system operations
- **Secure Authentication** - Username/password authentication with session validation

### 🌐 Technical Features
- **Responsive Design** - Mobile-friendly interface for all devices
- **Ghana Timezone Support** - All timestamps in Ghana time (WAT, UTC+0) with 12-hour format
- **Real-time Notifications** - Live alerts for important system events
- **RESTful API** - Clean API endpoints for system operations
- **Cross-Browser Compatible** - Works on all modern browsers

---

## 💻 System Requirements

- **Web Server**: Apache with mod_rewrite enabled
- **PHP Version**: 7.4 or higher
- **MySQL Version**: 5.7 or higher
- **Extensions**: MySQLi, JSON, cURL
- **Browser**: Modern browser with JavaScript enabled
- **RAM**: Minimum 512MB
- **Disk Space**: Minimum 100MB

---

## 🚀 Installation

### Step 1: Extract Files
Extract the ADMS Pharmacy Management System files to your web server directory:
```
C:\xampp\htdocs\adms-pharmacy-management-system
/var/www/html/adms-pharmacy-management-system
```

### Step 2: Set Directory Permissions (Linux/Mac)
```bash
chmod -R 755 adms-pharmacy-management-system/
chmod -R 777 adms-pharmacy-management-system/images/
```

### Step 3: Configure Database Connection
Edit [config/database.php](config/database.php):
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'adms_pharmacynew');
```

### Step 4: Create Database
Create the database using one of the provided SQL files:

**Using MySQL CLI:**
```bash
mysql -u root -p < db.sql
```

**Using phpMyAdmin:**
1. Create new database: `adms_pharmacynew`
2. Import the [db.sql](db.sql) file

### Step 5: Access the System
Open your browser and navigate to:
```
http://localhost/adms-pharmacy-management-system
```

The system will redirect you to the login page automatically.

---

## 🗄️ Database Setup

### Import Database
The system includes a complete database schema in [db.sql](db.sql):

**Tables Created:**
- `users` - Admin and sales staff accounts
- `medicines` - Product inventory with pricing and stock levels
- `sales` - Sales transactions with totals and payment details
- `sale_items` - Individual items in each sale
- `activity_log` - Complete system activity tracking

**Database Features:**
- Automatic receipt number generation via trigger
- Foreign key relationships for data integrity
- Timestamps with Ghana timezone support
- Activity logging for complete audit trails
- Calculated profit margins

### Default Admin User
Use the admin setup page to create your initial admin account:
```
http://localhost/adms-pharmacy-management-system/updateadmin.php
```

---

## ⚙️ Configuration

### Timezone Configuration
The system is configured for **Ghana timezone** (West Africa Time - UTC+0):
- All timestamps automatically display in Ghana time
- 12-hour format with AM/PM notation
- Date format: "Jan 27, 2026 at 3:45 PM"
- Configured in [config/database.php](config/database.php)

### Site URL Configuration
Update the `SITE_URL` in [config/database.php](config/database.php):

```php
// For local development:
define('SITE_URL', 'http://localhost/adms-pharmacy-management-system/');

// For production:
define('SITE_URL', 'https://yourdomain.com/');
```

### Security Configuration
- CORS headers configured for API calls
- Content Security Policy (CSP) enabled
- X-Frame-Options set to SAMEORIGIN
- XSS protection headers enabled
- GZIP compression enabled for performance
- Upload limit: 100MB
- Max execution time: 300 seconds

### Date/Time Functions
Available helper functions in `config/database.php`:
```php
formatDateGH($dateString)        // Returns: "Jan 27, 2026"
formatTimeGH($dateString)        // Returns: "3:45 PM"
formatDateTimeGH($dateString)    // Returns: "Jan 27, 2026 at 3:45 PM"
formatDateTimeLongGH($dateString) // Returns: "2026-01-27 3:45 PM"
```

---

## 🔐 Default Credentials & Initial Setup

### First Time Admin Setup
1. Navigate to [/updateadmin.php](/updateadmin.php) (no login required initially)
2. Create your admin account:
   - Enter admin full name
   - Set admin email address
   - Create a strong password (minimum 6 characters recommended)
3. Click "Update Admin" to save credentials

### Login to System
- **URL**: [http://localhost/adms-pharmacy-management-system/auth/login.php](auth/login.php)
- **Username**: `admin` (or email used during setup)
- **Password**: The password you created

### Creating Staff Accounts
1. Login as admin
2. Go to **Staff Management** in the admin dashboard
3. Click **Add New Staff**
4. Enter staff details and set initial password
5. Staff users can change their password after first login

---

## 📁 File Structure

```
adms-pharmacy-management-system/
├── admin/                      # Admin Pages
│   ├── dashboard.php          # Sales overview and KPIs
│   ├── manage_medicines.php    # Add/edit/delete medicines
│   ├── manage_staff.php        # User account management
│   ├── sales_history.php       # View all sales transactions
│   ├── reports.php            # Generate sales reports
│   ├── activity_log.php        # System activity audit trail
│   ├── profits.php            # Profit analysis and margins
│   ├── medicine_records.php    # Medicine records management
│   ├── pos.php                # Point of sale interface
│   ├── profile.php            # View admin profile
│   └── update_profile.php      # Update admin credentials
│
├── api/                        # API Endpoints
│   ├── process_sale.php        # Handle sale transactions
│   ├── get_medicines.php       # Medicine search/autocomplete
│   ├── get_medicine.php        # Fetch single medicine details
│   ├── get_notifications.php   # Low stock alerts
│   ├── get_sale_details.php    # Transaction details retrieval
│   ├── export_report.php       # CSV/Excel report export
│   └── clear_logs.php          # Maintenance: Clear logs
│
├── auth/                       # Authentication
│   ├── login.php              # User login page
│   ├── logout.php             # User logout handler
│   └── register.php           # Optional registration
│
├── config/                     # System Configuration
│   └── database.php           # DB connection & helper functions
│
├── css/                        # Stylesheets
│   ├── style.css              # Main application styles
│   └── print.css              # Receipt print styles
│
├── includes/                   # Reusable Templates
│   ├── header.php             # Page header/navbar
│   ├── footer.php             # Page footer
│   ├── admin_sidebar.php       # Admin navigation menu
│   ├── sales_sidebar.php       # Sales staff menu
│   ├── sidebar.php            # Generic sidebar
│   └── notifications.php       # Alert components
│
├── images/                     # Images & Screenshots
│   └── screenshot-*.png        # Application screenshots
│
├── js/                         # JavaScript
│   ├── main.js                # Core functionality
│   └── autocomplete.js         # Medicine search
│
├── print/                      # Print Templates
│   └── receipt.php            # Receipt generation
│
├── sales/                      # Sales Staff Pages
│   ├── dashboard.php          # Sales performance dashboard
│   ├── pos.php                # POS interface for staff
│   ├── receipts.php           # Receipt history
│   └── profile.php            # Staff profile
│
├── db.sql                      # Database schema
├── as.sql                      # Alternative schema
├── index.php                   # Entry point (redirects to login)
├── updateadmin.php             # Admin setup utility
└── README.md                   # This file
```
│   ├── pos.php                # Point of Sale system
│   ├── receipts.php           # Receipt history
│   └── profile.php            # Sales staff profile
├── images/                     # Logo and images
├── db.sql                      # Database schema
├── index.php                   # Entry point
├── updateadmin.php            # Admin setup/update
├── .htaccess                   # Apache configuration
└── README.md                   # This file
```

---

## 👥 User Roles & Permissions

### 🔑 Admin Role
**Full system access with complete control**

| Feature | Access |
|---------|--------|
| Manage Medicines | ✅ Full access |
| Manage Staff | ✅ Create/Edit/Delete users |
| View Sales History | ✅ All transactions |
| Generate Reports | ✅ All report types |
| View Activity Logs | ✅ Complete audit trail |
| POS Access | ✅ Full access |
| System Configuration | ✅ Settings & settings |
| Staff Management | ✅ Create/assign roles |

**Default Dashboard:** Admin Dashboard at [admin/dashboard.php](admin/dashboard.php)

### 👤 Sales Staff Role
**Limited access focused on point-of-sale operations**

| Feature | Access |
|---------|--------|
| Point of Sale (POS) | ✅ Full access |
| Own Sales History | ✅ View only |
| Receipt Management | ✅ View & reprint |
| Personal Metrics | ✅ View only |
| Profile Update | ✅ Own profile only |
| Inventory Management | ❌ No access |
| Staff Management | ❌ No access |
| System Settings | ❌ No access |

**Default Dashboard:** Sales Dashboard at [sales/dashboard.php](sales/dashboard.php)

---

## 📖 Usage Guide

### 🛒 Processing a Sale (POS)

**For Sales Staff:**
1. Login to the system
2. Go to **Point of Sale** from the sidebar
3. Search for medicine by name or barcode
4. Select medicine from dropdown autocomplete
5. Enter quantity needed
6. Click "Add to Cart"
7. Review items in the cart
8. (Optional) Enter customer name
9. Select payment method:
   - Cash
   - Mobile Money (Airtel, MTN, Vodafone)
   - Card/POS
10. Click "Complete Sale"
11. Receipt generates and prints automatically
12. Transaction is logged in system

### 💊 Managing Medicines (Admin Only)

**Adding a New Medicine:**
1. Login as admin
2. Go to **Manage Medicines** from sidebar
3. Click **Add New Medicine** button
4. Fill in all required fields:
   - **Medicine Name** (required)
   - **Description** (optional)
   - **Cost Price** - Purchase cost
   - **Selling Price** - Retail price
   - **Quantity in Stock** - Initial quantity
   - **Expiry Date** (optional)
   - **Barcode** (optional)
   - **Category** - Type of medicine
   - **Supplier** - Vendor information
5. Click **Save Medicine**

**Editing Medicine:**
1. Go to **Manage Medicines**
2. Find medicine in the list
3. Click **Edit** button
4. Update fields as needed
5. Click **Update**

**Deleting Medicine:**
1. Go to **Manage Medicines**
2. Click **Delete** button next to medicine
3. Confirm deletion (Note: Cannot delete medicines with sales history)

### 👤 Managing Staff (Admin Only)

**Creating Staff Account:**
1. Go to **Staff Management**
2. Click **Add New Staff** button
3. Enter staff information:
   - Full Name (required)
   - Email (required)
   - Username (required, must be unique)
   - Initial Password (minimum 6 characters)
4. Click **Create Account**
5. Staff member receives login credentials

**Editing Staff Account:**
1. Go to **Staff Management**
2. Find staff member in list
3. Click **Edit** button
4. Update details (cannot change username)
5. Click **Update**

**Deactivating Staff:**
1. Go to **Staff Management**
2. Click **Deactivate** button
3. Staff member loses access but records remain

**Note:** You can reactivate deactivated staff accounts

### 📊 Generating Reports (Admin Only)

**Available Report Types:**
- **Daily Sales Report** - Sales for a specific day
- **Monthly Sales Report** - All sales in a month with totals
- **Product Sales Report** - Which products sold best
- **Staff Performance Report** - Sales by staff member
- **Payment Method Report** - Breakdown by payment type

**Steps:**
1. Go to **Reports** from sidebar
2. Select desired **Report Type**
3. Choose **Date Range** (if applicable)
4. Click **Generate Report**
5. Review on-screen or click **Export CSV** to download
6. CSV files open in Excel for further analysis

### 📋 System Activity Log (Admin Only)

**View All Activities:**
1. Go to **Activity Log** from sidebar
2. View complete audit trail of all user actions
3. See timestamps for each activity
4. Filter by:
   - **User** - Activity by specific staff
   - **Date Range** - Activities in a time period
   - **Action Type** - Specific actions (login, sale, etc.)

**Maintenance:**
- Click **Clear Old Logs** to remove logs older than 30 days
- Helps maintain database performance
- Should be done monthly

---

## 🔌 API Endpoints

All API endpoints are located in the `/api/` directory and return JSON responses. Authentication is required for all endpoints.

### Sale Processing

#### `POST /api/process_sale.php`
Process a new sale transaction.

**Request Parameters:**
```json
{
    "customer_name": "John Doe",
    "total_amount": 150.50,
    "payment_method": "cash",
    "items": [
        {
            "medicine_id": 1,
            "quantity": 2,
            "unit_price": 25.00
        }
    ]
}
```

**Response:**
```json
{
    "success": true,
    "receipt_no": "RCPT20260127-1234",
    "message": "Sale processed successfully"
}
```

### Medicine Management

#### `GET /api/get_medicines.php?q=search_term`
Search medicines by name or barcode.

**Response:**
```json
[
    {
        "id": 1,
        "name": "Paracetamol 500mg",
        "quantity": 100,
        "selling_price": 25.00,
        "cost_price": 15.00
    }
]
```

#### `GET /api/get_medicine.php?id=1`
Get detailed information about a specific medicine.

**Response:**
```json
{
    "id": 1,
    "name": "Paracetamol 500mg",
    "description": "Pain reliever",
    "quantity": 100,
    "selling_price": 25.00,
    "cost_price": 15.00,
    "expiry_date": "2026-12-31"
}
```

### Notifications & Alerts

#### `GET /api/get_notifications.php`
Get low stock and expiring medicine alerts.

**Response:**
```json
{
    "low_stock_count": 3,
    "expiring_count": 1,
    "alerts": [...]
}
```

### Reports & Data Export

#### `GET /api/export_report.php`
Export reports as CSV file.

**Parameters:**
- `type`: `daily`, `monthly`, `products`, `staff`, `payment_methods`
- `start`: Start date (YYYY-MM-DD)
- `end`: End date (YYYY-MM-DD)

**Returns:** CSV file download

#### `GET /api/get_sale_details.php?id=sale_id`
Get detailed information about a specific sale.

**Response:**
```json
{
    "receipt_no": "RCPT20260127-1234",
    "customer_name": "John Doe",
    "total_amount": 150.50,
    "payment_method": "cash",
    "served_by": "Jane Smith",
    "sale_date": "Jan 27, 2026 at 3:45 PM",
    "items": [...]
}
```

### Maintenance

#### `POST /api/clear_logs.php`
Clear activity logs older than 30 days. (Admin only)

**Response:**
```json
{
    "success": true,
    "message": "Logs cleared successfully"
}
```

---

## 🐛 Troubleshooting Guide

### Login Issues

**Blank Page After Login**
- Check [config/database.php](config/database.php) database credentials
- Verify MySQL service is running
- Check browser console (F12) for JavaScript errors
- Clear browser cache and cookies
- Ensure you're using correct admin credentials set during setup

**Cannot Login - Access Denied**
- Verify you're using correct username/password
- Ensure admin account was properly created via [updateadmin.php](updateadmin.php)
- Check if user account is active in database
- Try logging out completely and logging back in
- Clear session files

### Admin Features

**Access Denied on Admin Pages**
- Login with admin account (not staff account)
- Check user role in database: `SELECT role FROM users WHERE username='...';`
- Ensure role is set to `'admin'`
- Log out and log back in
- Clear browser cache

**Low Stock Alerts Not Appearing**
- Verify reorder level is set on medicines (> 0)
- Check browser JavaScript is enabled
- Open browser console (F12) and check for errors
- Verify `/api/get_notifications.php` is accessible
- Refresh the page

### Printing & Reports

**Receipt Not Printing**
- Check print preview works (Ctrl+P)
- Ensure printer is configured in browser
- Verify [css/print.css](css/print.css) loads correctly
- Try Chrome instead of other browsers
- Disable page margins in print settings

**Reports Not Generating**
- Verify date range is valid (start ≤ end)
- Ensure there are sales in the selected period
- Check browser console for API errors
- Verify `/api/export_report.php` permissions
- Try different date ranges

**Cannot Export to CSV**
- Check browser download settings
- Ensure sufficient disk space
- Try in Incognito/Private mode
- Verify `/api/export_report.php` is accessible
- Check file permissions on server

### Inventory Management

**Cannot Add Medicine - Barcode Error**
- Leave barcode field empty if not using barcodes
- Ensure each barcode is unique
- Search database for duplicate barcodes
- Remove previous medicine if updating

**Cannot Delete Medicine**
- System prevents deleting medicines with sales history
- Archive the medicine by setting quantity to 0 instead
- Or create a new version with updated information

**Stock Not Updating After Sale**
- Refresh the page or check in manage medicines
- Verify sale was successfully processed
- Check database directly: `SELECT quantity FROM medicines WHERE id=...;`
- Restart browser if cached data is showing

### Database

**Database Import Fails**
- Ensure MySQL user has `CREATE` privilege
- Check if `adms_pharmacynew` database already exists
- Drop existing database: `DROP DATABASE adms_pharmacynew;`
- Verify [db.sql](db.sql) file is complete
- Use MySQL CLI: `mysql -u root -p adms_pharmacynew < db.sql`

**Connection Error: "Connection failed"**
- Verify MySQL service is running
- Check host: default is `localhost`
- Check credentials in [config/database.php](config/database.php)
- Verify database exists: `SHOW DATABASES;`
- Check MySQL user permissions

**Timezone Shows Incorrect Time**
- Verify server timezone in [config/database.php](config/database.php)
- Current: `Africa/Accra` (Ghana - UTC+0)
- Update if needed: `date_default_timezone_set('Your/Timezone');`
- Verify system clock is accurate
- Clear page cache

### Performance

**Slow Page Loading**
- Clear old logs: Admin → Activity Log → Clear Old Logs
- Check database size: `SELECT table_name, table_rows FROM information_schema.tables;`
- Consider archiving old sales data
- Enable GZIP compression (check .htaccess)

**Out of Memory Error**
- Increase PHP memory limit in php.ini:
  ```
  memory_limit = 256M
  ```
- Clear activity logs regularly
- Archive large datasets

---

## 🔒 Security Features

### Authentication & Access Control
- ✅ **Password Security** - Bcrypt hashing with PASSWORD_DEFAULT algorithm
- ✅ **Role-Based Access** - Admin and Sales staff roles with different permissions
- ✅ **Session Management** - Secure session handling with automatic timeout
- ✅ **Login Validation** - Email and password verification on every login

### Data Protection
- ✅ **SQL Injection Prevention** - Prepared statements on all database queries
- ✅ **Input Validation** - All user inputs validated before processing
- ✅ **Output Encoding** - XSS protection through HTML entity encoding
- ✅ **CSRF Protection** - Session-based CSRF tokens on forms

### Server Security
- ✅ **Security Headers** - CORS, CSP, X-Frame-Options configured
- ✅ **Directory Protection** - .htaccess prevents directory listing
- ✅ **File Permissions** - Proper file/directory permissions set
- ✅ **Error Handling** - Errors logged, not displayed to users
- ✅ **Compression** - GZIP enabled for faster, safer data transfer

### Audit & Compliance
- ✅ **Activity Logging** - All user actions logged with timestamps
- ✅ **Audit Trail** - Complete history of sales, edits, deletions
- ✅ **User Tracking** - Track which staff member performed each action
- ✅ **Log Retention** - Logs kept for 30+ days before optional cleanup
### Audit & Compliance
- ✅ **Activity Logging** - All user actions logged with timestamps
- ✅ **Audit Trail** - Complete history of sales, edits, deletions
- ✅ **User Tracking** - Track which staff member performed each action
- ✅ **Log Retention** - Logs kept for 30+ days before optional cleanup
- ✅ **Automatic Cleanup** - Old logs can be cleared via admin interface

### Best Practices
- ✅ Secure session handling
- ✅ Prepared statements on all database queries
- ✅ Comprehensive error logging
- ✅ No sensitive data in code
- ✅ Regular security updates recommended

---

## 📞 Support & Help

### Quick Solutions

**Database Backup**
```bash
# Using MySQL command line
mysqldump -u root -p adms_pharmacynew > backup_$(date +%Y%m%d).sql

# Using phpMyAdmin
1. Select database: adms_pharmacynew
2. Click Export
3. Choose format (SQL recommended)
4. Click Go to download
```

**Database Restore**
```bash
mysql -u root -p adms_pharmacynew < backup_20260127.sql
```

**Check System Status**
1. Verify MySQL is running
2. Check web server (Apache/Nginx) is running
3. Test database connection via [test_db.php](test_db.php)
4. Review PHP error logs

### Frequently Asked Questions

**Q: How do I change the currency symbol?**
A: The system uses Ghana Cedi (₵). To change:
1. Search for `₵` in CSS files ([css/style.css](css/style.css))
2. Search in JavaScript files ([js/main.js](js/main.js))
3. Replace with your currency symbol
4. Search in PHP files for numeric currency display
5. Update prices and reports accordingly

**Q: Can I have multiple pharmacy locations?**
A: Current version is designed for single location. For multi-location:
1. Create separate databases for each location
2. Create separate installations
3. Or modify database schema to add location field

**Q: How do I export sales data?**
A: Two methods:
1. **Using Reports** - Go to Reports → Select type → Export CSV
2. **Direct Database** - Use phpMyAdmin to export sales table

**Q: Can I customize the receipt format?**
A: Yes! Edit [print/receipt.php](print/receipt.php):
1. Modify HTML structure
2. Update [css/print.css](css/print.css) for formatting
3. Add/remove fields as needed
4. Test printing before use

**Q: How do I add new medicines in bulk?**
A: Currently must add individually through admin panel, or:
1. Prepare CSV with medicines
2. Create bulk import script (not included)
3. Or use database tools to import directly

**Q: Can staff members see other staff sales?**
A: No, staff can only see their own sales and their own metrics for privacy and security.

---

## 📝 License & Credits

**ADMS Pharmacy Management System**
- Designed for pharmacy operations
- Built with PHP 7.4+, MySQL 5.7+
- Responsive design for all devices
- Open source for educational and commercial use

**Technology Stack:**
- Backend: PHP (OOP with prepared statements)
- Database: MySQL/MariaDB
- Frontend: HTML5, CSS3, JavaScript (Vanilla)
- Libraries: CORS headers, Content Security Policy
- Server: Apache with mod_rewrite

**Version:** 1.0
**Last Updated:** February 2026
**Timezone:** Ghana (Africa/Accra - UTC+0)

---

## 🤝 Contributing & Feedback

For improvements, bug reports, or feature requests:
1. Test thoroughly in development environment
2. Document any issues with steps to reproduce
3. Check existing issues before reporting duplicates
4. Suggest improvements with clear descriptions

**Known Limitations:**
- Single location only (can be extended)
- No multi-user concurrent sessions limit
- Receipt design fixed (can be customized)
- Fixed currency (Ghana Cedi) - can be changed

---

Thank you for using **ADMS Pharmacy Management System**! For questions or issues, refer to the Troubleshooting section or review the system logs.

**Q: How do I reset admin password?**
A: Use `/updateadmin.php` page - no login required

**Q: Can I customize reports?**
A: Yes, edit `/api/export_report.php` and `admin/reports.php`

**Q: How do I add new medicines in bulk?**
A: Currently manual entry only. Consider adding CSV import feature.

---

## 📝 License & Terms

This ADMS Pharmacy Sales Management System is provided as-is for pharmacy operations.

### Recommendations
- Keep system backed up regularly
- Update PHP and MySQL regularly
- Test backups periodically
- Monitor disk space usage
- Review activity logs regularly
- Change admin password periodically

---

## 🎯 Future Enhancements

Potential features for future versions:
- [ ] Bulk medicine import from CSV
- [ ] SMS/Email notifications for low stock
- [ ] Payment gateway integration
- [ ] Advanced analytics dashboard
- [ ] Multi-branch support
- [ ] Expense tracking
- [ ] Supplier order management
- [ ] Barcode printing
- [ ] Stock adjustment interface
- [ ] Customer loyalty program

---

## ✅ Version Information

**Version:** 1.0.0  
**Release Date:** January 27, 2026  
**Last Updated:** January 27, 2026  
**Timezone:** Ghana (Africa/Accra) - West Africa Time  
**Time Format:** 12-Hour with AM/PM

---

**Created for efficient pharmacy sales management in Ghana.**

For more information or support, refer to the Troubleshooting section above.
