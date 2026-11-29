
# Testing Documentation – Factory Rewards System

## 1. Introduction

The Factory Rewards System was tested locally using XAMPP, PHP, MySQL/MariaDB, Chrome, and phpMyAdmin.

Manual testing was performed to verify the major customer and administrator functionalities, database operations, and product code security.

## 2. Testing Environment

| Component | Details |
|---|---|
| Operating System | macOS |
| Web Server | Apache (XAMPP) |
| Backend | PHP 8.2 |
| Database | MySQL/MariaDB |
| Database Tool | phpMyAdmin |
| Browser | Google Chrome |

## 3. Manual Test Cases and Results

| Test ID | Module | Test Scenario | Expected Result | Actual Result |
|---|---|---|---|---|
| TC-01 | Customer | Register a new customer | Customer account should be created | Passed |
| TC-02 | Customer | Login with valid credentials | Customer dashboard should open | Passed |
| TC-03 | Admin | Login with valid admin credentials | Admin dashboard should open | Passed |
| TC-04 | Products | Add and manage products | Product details should be saved and displayed | Passed |
| TC-05 | Product Codes | Generate product codes | Unique codes should be generated | Passed |
| TC-06 | Code Redemption | Redeem a valid product code | Points should be credited to the customer | Passed |
| TC-07 | Fraud Prevention | Redeem the same code again | Duplicate redemption should be rejected | Passed |
| TC-08 | Customers | Block and unblock a customer | Customer status should be updated | Passed |
| TC-09 | Rewards | Add and manage rewards | Reward information should be saved | Passed |
| TC-10 | Reward Claim | Claim a reward using available points | Points should be deducted and a pending request created | Passed |
| TC-11 | Admin Redemptions | Approve a reward request | Request status should be updated | Passed |
| TC-12 | Admin Redemptions | Reject a reward request | Request should be rejected and points refunded | Passed |
| TC-13 | Transactions | Search and filter transactions | Matching transaction records should be displayed | Passed |
| TC-14 | Customer Profile | Update customer profile | Updated profile details should be saved | Passed |
| TC-15 | Points History | View customer points history | Earn and redemption transactions should be displayed | Passed |

## 4. Important Security Tests

### 4.1 Duplicate Product Code Prevention

- A valid product code was redeemed successfully.
- The same code was submitted again.
- The system rejected the second attempt because the code was already redeemed.

**Result:** Passed.

### 4.2 Secure Code Storage

- Product codes are generated using secure random bytes.
- SHA-256 hashes are stored in the database instead of storing the original codes.
- The original generated code is displayed only once to the administrator.

**Result:** Verified through implementation and database inspection.

### 4.3 Database Operations

- Prepared statements are used for database queries.
- Database transactions are used for important reward and points operations.
- Customer points and reward records were checked using phpMyAdmin.

**Result:** Verified during implementation and manual testing.

## 5. Reward Workflow Verification

The complete reward workflow was tested:

1. Customer earned points by redeeming product codes.
2. Customer selected an available reward.
3. The required points were deducted.
4. A pending redemption request was created.
5. Administrator approved one reward request.
6. Another reward request was rejected.
7. Points were refunded after rejection.

**Result:** Passed for the tested approval and rejection workflows.

## 6. Testing Conclusion

The major customer and administrator functionalities were tested successfully in the local development environment.

Manual testing confirmed product code redemption, duplicate code prevention, points management, reward claiming, administrator approval and rejection, and customer transaction history.

Further testing is recommended before production deployment, especially for multiple simultaneous users, large datasets, and production server security.
