
# System Architecture – Factory Rewards System

## 1. Introduction

The Factory Rewards System is a web-based customer loyalty management application developed for factories that sell physical products in boxes.

The system allows customers to earn reward points by redeeming unique product codes printed on product boxes. Customers can use accumulated points to claim rewards, while administrators manage products, customers, product codes, rewards, and redemption requests.

The application follows a client-server architecture with a PHP backend and a MySQL/MariaDB database.

## 2. Technology Stack and Justification

| Technology | Purpose | Reason for Selection |
|---|---|---|
| HTML5 | Frontend structure | Provides the structure of web pages. |
| CSS3 | User interface design | Used to create a consistent and responsive interface. |
| JavaScript | Frontend interactions | Supports interactive user interface elements. |
| PHP | Backend development | Handles authentication, business logic, and database operations. |
| MySQL/MariaDB | Database | Stores customer, product, code, points, and reward information. |
| PDO | Database connectivity | Supports prepared statements and secure database operations. |
| XAMPP | Development environment | Provides a local Apache and MySQL server. |
| phpMyAdmin | Database management | Makes database administration easier. |
| Visual Studio Code | Code editor | Used to develop and manage project files. |

## 3. System Architecture

The application is divided into three main layers:

### A. Presentation Layer
- Provides the customer and administrator interfaces.
- Developed using HTML, CSS, and JavaScript.
- Displays dashboards, forms, product information, reward cards, and transaction history.

### B. Application Layer
- Developed using PHP.
- Handles customer and administrator authentication.
- Validates product codes.
- Calculates and updates reward points.
- Processes reward claims.
- Handles administrator approval and rejection.
- Applies security checks and business rules.

### C. Database Layer
- Uses MySQL/MariaDB.
- Stores customer information, products, product codes, rewards, redemption requests, and transaction records.
- Maintains relationships using primary keys and foreign keys.

## 4. High-Level Architecture Diagram

```text
              FACTORY REWARDS SYSTEM
                         |
              +----------+----------+
              |                     |
        CUSTOMER PORTAL        ADMIN PORTAL
              |                     |
        Registration/Login      Admin Login
              |                     |
        Customer Dashboard     Admin Dashboard
              |                     |
        Redeem Product Code    Manage Products
              |                Generate Codes
        Earn Reward Points     Manage Customers
              |                Manage Rewards
        Claim Rewards          Manage Redemptions
              |                View Transactions
              |                     |
              +----------+----------+
                         |
                  PHP APPLICATION
                         |
              Business Logic & Security
                         |
                  PDO DATABASE LAYER
                         |
                  MySQL / MariaDB
                         |
        +----------------+----------------+
        |                |                |
    Customers         Products        Product Codes
        |                |                |
    Rewards         Redemptions    Points Transactions
```

## 5. Main Application Modules

### 5.1 Customer Module

The customer module allows registered users to access loyalty program features.

Main functionalities:
- Customer registration and login.
- View customer dashboard and available points.
- Redeem product codes.
- View available rewards.
- Claim rewards.
- View points history.
- Update profile information.
- Check redemption request status.

### 5.2 Administrator Module

The administrator module provides control over the loyalty program.

Main functionalities:
- Administrator authentication.
- Dashboard statistics.
- Customer management.
- Product management.
- Product code generation.
- Reward management.
- Transaction monitoring.
- Reward request approval and rejection.

## 6. Database Design

The system uses a relational database named `factory_rewards`.

Important database tables include:

| Table | Description |
|---|---|
| admins | Stores administrator account information. |
| customers | Stores customer details and points balances. |
| products | Stores product information and points per box. |
| product_codes | Stores hashed product codes and redemption status. |
| rewards | Stores available rewards and required points. |
| redemptions | Stores customer reward claim requests and their status. |
| points_transactions | Records points earned, spent, and adjusted. |
| login_logs | Stores login activity records. |
| code_attempt_logs | Stores product code attempt records. |

Additional tables may support other application data.

## 7. Important Database Relationships

- One product can have multiple product codes.
- One customer can redeem multiple product codes.
- One customer can have multiple points transactions.
- One customer can submit multiple reward redemption requests.
- One reward can be associated with multiple redemption requests.
- A redemption request belongs to one customer and one reward.
- A points transaction can be associated with a product code or a redemption request.

Foreign keys help maintain referential integrity between related records.

## 8. Main System Workflows

### 8.1 Product Code Generation

1. Administrator logs in.
2. Administrator selects a product.
3. Administrator specifies the number of codes.
4. The system generates unique random product codes.
5. SHA-256 hashes of codes are stored in the database.
6. Original codes are displayed to the administrator for distribution.

### 8.2 Product Code Redemption

1. Customer logs in.
2. Customer enters the product code.
3. The system hashes the entered code.
4. The database is checked for a matching active code.
5. The system locks the relevant code record.
6. If valid and unused, the code is marked as redeemed.
7. Corresponding reward points are credited.
8. The transaction is recorded.
9. All related changes are committed together.

If the code has already been redeemed or is invalid, the request is rejected.

### 8.3 Reward Claiming

1. Customer views available rewards.
2. Customer selects a reward.
3. The system checks the customer's points balance and reward stock.
4. The required points are deducted.
5. Reward stock is reduced.
6. A pending redemption request is created.
7. A points transaction is recorded.

### 8.4 Reward Approval and Rejection

1. Administrator opens the redemption management page.
2. Administrator reviews pending requests.
3. Administrator approves or rejects a request.
4. Approved requests receive approved status.
5. Rejected requests receive rejected status.
6. For rejected requests, the system refunds points and restores reward stock.
7. The adjustment is recorded in the points transaction history.

## 9. Security Architecture

The application includes the following security measures:

- Password hashing and password verification.
- Secure PHP session configuration.
- Session ID regeneration after successful authentication.
- CSRF token validation for important POST requests.
- PDO prepared statements.
- SHA-256 hashing of product codes.
- One-time product code redemption.
- Database transactions for important operations.
- Row-level locking to prevent concurrent duplicate operations.
- Server-side input validation.
- HTML output escaping.
- Error logging without displaying internal database details to customers.

## 10. Future Enhancements

The system can be extended with:

- QR code scanning for product verification.
- Email and SMS notifications.
- Password reset functionality.
- Advanced analytics and sales reports.
- Automated reward fulfillment tracking.
- Production deployment with HTTPS and environment-based configuration.
- Improved monitoring and audit logging.

## Conclusion

The Factory Rewards System uses a modular client-server architecture to provide secure customer loyalty management. The separation of presentation, application logic, and database layers makes the system easier to maintain and extend.

The architecture supports product verification, points allocation, reward redemption, and administrative monitoring through a centralized web application.
