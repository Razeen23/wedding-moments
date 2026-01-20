# Admin Panel Setup Instructions

## Database Setup

1. **Import the database:**
   - Open phpMyAdmin or MySQL command line
   - Import the `database.sql` file
   - Or run: `mysql -u root -p < database.sql`

2. **Configure database connection:**
   - Edit `config.php` and update database credentials if needed:
     - DB_HOST: localhost (default)
     - DB_USER: root (default for XAMPP)
     - DB_PASS: '' (empty for XAMPP default)
     - DB_NAME: wedding_moments

## Default Admin Credentials

- **Username:** admin
- **Password:** admin123

**⚠️ IMPORTANT:** Change the default password immediately after first login!

## Access Admin Panel

1. Click "Admin Panel" link in the website footer
2. Or navigate to: `http://localhost/wedding-moments/admin/login.php`

## Features

- View all event submissions
- View all contact form messages
- Update submission status
- Add notes to submissions
- Delete submissions
- Statistics dashboard

## Database Tables

- `admin_users` - Admin user accounts
- `event_submissions` - Event booking form submissions
- `contact_submissions` - Contact form submissions

## Security Notes

- The admin panel uses PHP sessions for authentication
- Passwords are hashed using PHP's password_hash() function
- Always change default credentials in production
- Consider adding IP restrictions for admin access
- Use HTTPS in production environment
