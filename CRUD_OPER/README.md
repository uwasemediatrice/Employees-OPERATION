## Employee CRUD Portal

Simple employee management dashboard built with PHP, MySQL, HTML, and CSS. It now includes full authentication, access control, and printable reports so the CRUD workflow matches real-world expectations.

### Features
- Signup and login pages with validation, password hashing, and “remember me” cookies.
- Session-protected dashboard that lets you create, update, delete, and report on employees.
- Role breakdown cards plus a one-click printable report.
- Flash messaging after every CRUD action.

### Security Practices Demonstrated
1. **PHP sessions**: `login_user()` stores the authenticated user and regenerates the session ID to prevent fixation. `require_login()` guards every CRUD route.
2. **Cookies**: “Remember me” writes a signed token (random bytes) tied to the user record. `ensure_user_from_cookie()` restores sessions only when the token hash and expiry match.
3. **Session fixation prevention**: `session_regenerate_id(true)` runs whenever a user signs in or is restored from a cookie.
4. **Data sanitization & validation**: Signup, login, and CRUD forms trim input, validate length/email, and escape output with `e()`.
5. **Password hashing/verification**: `password_hash()` stores user passwords, `password_verify()` checks them.
6. **Prepared statements**: Signup, login, and dashboard CRUD operations all use prepared statements.
7. **Protected CRUD pages**: `dashboard.php` (and any legacy CRUD endpoints) require a valid session/cookie before loading.

### Getting Started

#### Step 1: Start XAMPP Services
1. Open **XAMPP Control Panel**
2. Click **Start** for **Apache** (web server)
3. Click **Start** for **MySQL** (database)
4. Both should show green "Running" status

#### Step 2: Create Database and Import Tables
1. Open your browser and go to: `http://localhost/phpmyadmin`
2. Click **New** in the left sidebar to create a database
3. Name it: `company`
4. Click **Create**
5. Select the `company` database from the left sidebar
6. Click the **Import** tab at the top
7. Click **Choose File** and select `company.sql` from your `C:\xampp\htdocs\CURD` folder
8. Click **Go** at the bottom
9. You should see "Import has been successfully finished"

**OR** use command line:
```sql
mysql -u root -p company < company.sql
```
(If you have a password, enter it when prompted. If no password, just press Enter)

#### Step 3: Verify Database Connection
- Open `config.php` and check these settings (default XAMPP settings):
  - `DB_HOST = 'localhost'`
  - `DB_USER = 'root'`
  - `DB_PASS = ''` (empty for default XAMPP)
  - `DB_NAME = 'company'`

#### Step 4: Access the Application
1. Open your browser
2. Go to: `http://localhost/CURD/`
   - This will redirect to `login.php`
3. **Default Admin Account:**
   - Email: `admin@example.com`
   - Password: `admin123`
4. **OR** create a new account at: `http://localhost/CURD/signup.php`

#### Step 5: Use the Dashboard
- After login, you'll see the **Employee Dashboard**
- You can:
  - **Add** new employees
  - **Update** existing employees
  - **Delete** employees
  - **View** employee reports
  - **Print** reports
- Your name will be displayed in the top-right corner
- Click **Logout** when done

### Pages
- `signup.php`: Create a new account (auto-login after success).
- `login.php`: Sign in, optionally stay remembered on this device.
- `dashboard.php`: Protected CRUD dashboard with role stats and print view.
- `logout.php`: Clears session + cookie + remember token.

### How Auth Works
- **Sessions** keep the current user’s ID, name, and email (`$_SESSION['user']`). Every protected page calls `require_login()`.
- **Cookies** only store a random token; the hashed token + expiry live in the `users` table so revoking it becomes as simple as clearing the DB record.
- **Authentication flow**: Signup/Login → `login_user()` (regenerate session, optionally remember) → `dashboard.php` (guards + shows `current_user()`) → Logout or auto-expire.

