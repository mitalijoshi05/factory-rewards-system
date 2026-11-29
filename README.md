
# Factory Rewards System

A web-based customer loyalty and rewards management system designed for factories that sell products in boxes. Customers can earn reward points by redeeming unique product codes printed on product boxes and use those points to claim rewards.

## Project Overview

The Factory Rewards System helps factory owners manage customer loyalty programs digitally. It provides a secure platform where customers can register, redeem product codes, earn points, and claim rewards. Administrators can manage products, generate secure product codes, monitor customer activity, and process reward requests.

## Key Features

### Customer Module
- Customer registration and login.
- Customer dashboard with live reward points balance.
- Redeem unique product codes to earn points.
- View available rewards.
- Claim rewards using accumulated points.
- View points transaction history.
- Update customer profile.
- View reward request status.

### Admin Module
- Secure administrator login.
- Admin dashboard with system statistics.
- Add, edit, search, and manage products.
- Generate unique product codes for product boxes.
- View generated and redeemed product codes.
- Manage customer accounts.
- Block and unblock customers.
- Add, edit, activate, and deactivate rewards.
- View and filter points transactions.
- View reward redemption requests.
- Approve or reject reward requests.

## Security Features

- Password hashing and password verification.
- Secure session configuration.
- Session ID regeneration after successful login.
- CSRF protection for important POST operations.
- Prepared SQL statements to prevent SQL injection.
- SHA-256 hashing of product codes in the database.
- One-time product code redemption.
- Database transactions for reward claims and product code redemption.
- Row-level locking to prevent duplicate redemption and concurrent balance updates.
- Server-side validation of user inputs.
- HTML output escaping to reduce XSS risks.
- Error logging without exposing database details to customers.

## Technology Stack

| Technology | Purpose |
|---|---|
| HTML5 | Page structure |
| CSS3 | Styling and responsive design |
| JavaScript | Frontend interactions |
| PHP | Backend development |
| MySQL / MariaDB | Database management |
| PDO | Secure database operations |
| XAMPP | Local development environment |
| phpMyAdmin | Database administration |
| Visual Studio Code | Code editor |

## Project Structure

```text
factory-rewards-system/
│
├── admin/
│   ├── dashboard.php
│   ├── login.php
│   ├── customers.php
│   ├── products.php
│   ├── codes.php
│   ├── rewards.php
│   ├── transactions.php
│   └── redemptions.php
│
├── customer/
│   ├── dashboard.php
│   ├── scan-code.php
│   ├── rewards.php
│   ├── history.php
│   └── profile.php
│
├── config/
│   ├── database.php
│   └── session.php
│
├── assets/
│   └── css/
│       └── style.css
│
├── login.php
├── register.php
├── logout.php
├── index.php
├── README.md
├── ASSUMPTIONS.md
├── ARCHITECTURE.md
├── AI_LOG.md
└── .env.example
```

*Note: The structure above highlights the main project files. Additional files may be present.*

## Database Setup

1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin:

   http://localhost/phpmyadmin

3. Create a database named:

   `factory_rewards`

4. Import `database/schema.sql` into the database. This file contains table structure and relationships only; it does not contain customer records.
5. Verify that the required tables have been created.
6. If this is a fresh database and no administrator exists yet, create the first administrator using the command in the **Initial Administrator Setup** section below.

## Installation and Setup

1. Install XAMPP and Visual Studio Code.
2. Copy the project folder into the XAMPP `htdocs` directory.
3. Start Apache and MySQL.
4. Open the database configuration file:

   `config/database.php`

5. Configure the database connection according to your local environment.

Example local configuration:

```php
$host = "localhost";
$dbname = "factory_rewards";
$username = "root";
$password = "";
```

6. Import the database SQL file using phpMyAdmin.
7. Open the application in your browser:

   http://localhost/factory-rewards-system/

## Initial Administrator Setup

The supplied schema creates the `admins` table but intentionally does not include a default username or password. For a fresh installation, open Terminal, change directory to the project root, and run:

```bash
php admin/create-admin.php
```

On a standard XAMPP installation on macOS, if `php` is not available in Terminal, use:

```bash
/Applications/XAMPP/xamppfiles/bin/php admin/create-admin.php
```

Follow the prompts to create the first administrator. Choose a unique username, a valid email address, and a password of at least 12 characters. The password is hashed before it is stored. The utility only runs from the command line, refuses browser access, and will not create another account if an administrator already exists. Existing administrator accounts are not changed.

After setup, sign in at `http://localhost/factory-rewards-system/admin/login.php`.

## Configuration Note

`.env.example` is a reference template only. The current application reads database settings directly from `config/database.php`; it does not automatically load `.env` files. Configure that PHP file for your local XAMPP database. Never commit real passwords or production secrets.

## How the System Works

### 1. Product Code Generation
The administrator selects a product and specifies the number of codes to generate. The system creates unique product codes and stores their SHA-256 hashes in the database.

### 2. Customer Verification
Customers enter the code printed on their purchased product box. The system verifies the code against its stored hash.

### 3. Points Allocation
If the code is valid and unused, the system marks it as redeemed and credits the corresponding points to the customer's account.

### 4. Reward Claiming
Customers can use their accumulated points to claim available rewards. The system deducts points and creates a pending redemption request.

### 5. Admin Approval or Rejection
Administrators can approve or reject pending requests. Rejected requests trigger a points refund and restore the reward quantity.

## Fraud Prevention

- Each product box has a unique product code.
- Only the hashed version of a product code is stored in the database.
- Redeemed codes cannot be reused.
- Database row locking prevents simultaneous redemption of the same code.
- Transactions ensure that related database updates are completed together or rolled back.

## Testing

The application has been tested locally for:

- Customer registration and login.
- Administrator login.
- Product creation and editing.
- Secure product code generation.
- Successful product code redemption.
- Duplicate product code rejection.
- Points balance updates.
- Reward creation and management.
- Reward claiming.
- Admin approval of reward requests.
- Admin rejection and points refund.
- Customer points history.
- Customer profile updates.

## Running the Project

Start Apache and MySQL through XAMPP and visit:

http://localhost/factory-rewards-system/

## Project Purpose

This project demonstrates the implementation of a digital customer loyalty program with secure product verification, reward point management, and administrative control.

---

**Project:** Factory Rewards System  
**Category:** Web Development  
**Backend:** PHP  
**Database:** MySQL / MariaDB  
**Environment:** XAMPP
