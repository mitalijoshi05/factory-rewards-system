# Manual Test Plan – Factory Rewards System

This document records the main manual test cases for local verification. Run the tests against a dedicated test database, not a production database.

## Test environment

- macOS with XAMPP
- Apache and MySQL/MariaDB
- PHP 8.2 or compatible version
- Google Chrome
- phpMyAdmin

## Functional test cases

| ID | Module | Test | Expected result | Result |
|---|---|---|---|---|
| T01 | Registration | Register with valid details | Customer record is created and user is redirected to login | Previously tested locally |
| T02 | Registration | Submit invalid email or phone | Validation error is displayed and no account is created | To re-run after updates |
| T03 | Registration | Submit mismatched passwords | Validation error is displayed | To re-run |
| T04 | Login | Sign in with valid active customer credentials | Customer dashboard opens | Previously tested locally |
| T05 | Login | Sign in with invalid credentials | Generic login error is displayed | To re-run after updates |
| T06 | Admin | Sign in with valid administrator credentials | Admin dashboard opens | Previously tested locally |
| T07 | Products | Add, edit, search and deactivate a product | Product list and status update correctly | Previously tested locally |
| T08 | Product codes | Generate codes for an active product | Unique codes are generated and shown once | Previously tested locally |
| T09 | Code redemption | Redeem a valid unused code | Code is marked redeemed and points are credited | Previously tested locally |
| T10 | Fraud prevention | Redeem the same code again | Second redemption is rejected | Previously tested locally |
| T11 | Customers | Block and unblock a customer | Customer status changes correctly | Previously tested locally |
| T12 | Rewards | Add, edit, activate and deactivate a reward | Reward data and availability update | Previously tested locally |
| T13 | Reward claim | Claim a reward with sufficient points | Points are deducted, stock is reduced and request is pending | Previously tested locally |
| T14 | Reward approval | Approve a pending request | Request status changes to approved | Previously tested locally |
| T15 | Reward rejection | Reject a pending request | Request is rejected and points are refunded | Previously tested locally |
| T16 | Transactions | Search and filter points transactions | Matching records are displayed | Previously tested locally |
| T17 | Profile | Update customer profile | Updated profile is saved | Previously tested locally |
| T18 | History | View points history | Earn and redemption entries are displayed | Previously tested locally |

## Security checks to run

- Submit registration and login forms normally and confirm CSRF tokens are present.
- Attempt a POST without a valid CSRF token; the request should be rejected.
- Confirm passwords are stored as password hashes, not plaintext.
- Confirm product codes are stored as SHA-256 hashes, not raw codes.
- Confirm the same product code cannot be redeemed twice.
- Confirm unauthenticated users cannot access protected customer or administrator pages.
- Confirm a blocked customer cannot continue using the customer dashboard.

## Notes

The entries marked "Previously tested locally" reflect earlier development tests. Re-run them after importing the supplied schema into a clean test database and after applying code updates. Tests marked "To re-run" have not been confirmed for the packaged version. This plan is not an automated test suite.
