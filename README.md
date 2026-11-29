# Factory Rewards System

A PHP and MySQL web application for managing customer reward points, product-code redemption, and reward claims.

## Tech Stack
- PHP
- MySQL / MariaDB
- HTML, CSS, JavaScript
- Bootstrap (where used in the interface)

## Main Modules
- Customer registration, login, dashboard, profile, and points history
- Product-code redemption and reward points
- Reward catalogue and reward claims
- Admin dashboard for customers, products, codes, rewards, transactions, and redemptions

## Local Setup
1. Install and start Apache and MySQL using XAMPP.
2. Copy the project folder into `htdocs`.
3. Create a MySQL database named `factory_rewards`.
4. Import `database/schema.sql` using phpMyAdmin.
5. Update `config/database.php` with your local database settings.
6. Open the project through `http://localhost/factory-rewards-system/`.

## Admin Setup
The project includes a CLI-only first-admin setup script at `admin/create-admin.php`. Run it from the project root using your PHP CLI only if the database does not already contain an admin account. It refuses to create another admin when one already exists.

## Notes
- `.env.example` is a configuration reference; the current PHP database configuration reads settings from `config/database.php`.
- Do not commit real passwords, API keys, private customer data, or production credentials.
- `database/schema.sql` is intended for creating the database structure; it does not contain customer records.

## Testing
See `TESTING.md` and `tests/test-plan.md` for the manual test plan.
