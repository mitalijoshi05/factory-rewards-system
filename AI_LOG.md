
# AI Development Log – Factory Rewards System

## 1. Introduction

AI assistance was used during the development of the Factory Rewards System to understand requirements, generate and improve PHP code, troubleshoot errors, review security practices, and prepare project documentation.

AI-generated suggestions were reviewed and tested before being included in the project. The developer remained responsible for implementation, testing, and final decisions.

## 2. AI Interactions

### Interaction 1: Understanding Project Requirements

**Prompt Summary:**  
Help me understand the requirements of a factory customer loyalty and rewards management system.

**AI Assistance:**  
AI helped identify the major requirements, including customer registration, product code verification, reward point allocation, fraud prevention, and administrator management.

**Implementation:**  
The project was divided into customer and administrator modules.

### Interaction 2: Database Design

**Prompt Summary:**  
Help design a MySQL database for customers, products, product codes, rewards, and transactions.

**AI Assistance:**  
AI suggested relational database tables, primary keys, foreign keys, and relationships between customers, products, rewards, and redemption records.

**Implementation:**  
The database was created using MySQL/MariaDB with related tables and foreign key constraints.

### Interaction 3: Secure Product Code Generation

**Prompt Summary:**  
Help implement a secure product code generator in PHP that creates unique codes and prevents code reuse.

**AI Assistance:**  
AI suggested using PHP random byte generation, SHA-256 hashing, database uniqueness constraints, and one-time code redemption.

**Implementation:**  
The administrator can generate product codes, while only their hashes are stored in the database.

### Interaction 4: Customer Product Code Redemption

**Prompt Summary:**  
Help implement customer product code verification and automatically credit reward points.

**AI Assistance:**  
AI suggested hashing the entered code, checking its status, using prepared statements, and applying database transactions and row locking.

**Implementation:**  
Customers can redeem valid product codes, and previously redeemed codes are rejected.

### Interaction 5: Reward Claiming and Refund Management

**Prompt Summary:**  
Help implement reward claiming, points deduction, administrator approval, rejection, and points refund functionality.

**AI Assistance:**  
AI helped implement reward claim requests, stock management, points transactions, and approval/rejection workflows.

**Implementation:**  
Customers can claim rewards using their points. Rejected requests trigger a points refund and restore reward stock.

### Interaction 6: Security Improvements

**Prompt Summary:**  
Review PHP authentication and form handling code and suggest security improvements.

**AI Assistance:**  
AI suggested CSRF protection, secure session configuration, session ID regeneration, prepared statements, input validation, and safe error handling.

**Implementation:**  
Security improvements were applied to important customer and administrator pages and tested locally.

### Interaction 7: Troubleshooting Database Operations

**Prompt Summary:**  
Help troubleshoot a reward claim that displayed a success message but did not appear in the database.

**AI Assistance:**  
AI helped investigate the redemption process and suggested checking database transactions, foreign key relationships, and stored records.

**Implementation:**  
The database was inspected through phpMyAdmin. The reward claim was tested again, and the redemption record, points deduction, and stock update were verified.

### Interaction 8: Documentation and Project Completion

**Prompt Summary:**  
Help prepare professional project documentation for the Factory Rewards System.

**AI Assistance:**  
AI helped prepare the README, assumptions, system architecture, and development log documentation.

**Implementation:**  
The documentation was adapted to the actual project features and local development environment.

## 3. Cases Where AI Suggestions Were Incorrect or Needed Correction

### Case 1: Reward Claim Success Message

**Initial AI Assumption:**  
AI initially treated the displayed reward claim success message as an indication that the database operation had completed successfully.

**Problem Identified:**  
The developer checked the `redemptions` table in phpMyAdmin and found that the expected redemption record was not present.

**Correction:**  
The database records and transaction behavior were checked directly. The claim was submitted again, and the resulting redemption record, points deduction, and reward stock update were verified.

**Lesson Learned:**  
A success message alone is not sufficient proof of a successful database operation. Actual database records must also be checked.

### Case 2: Code Editing Approach

**Initial AI Approach:**  
AI initially provided small code snippets and individual replacement instructions for changes in PHP files.

**Problem Identified:**  
The developer preferred receiving one complete updated file because repeated manual replacements could cause missed changes or incorrect placement.

**Correction:**  
The development approach was changed to provide complete replacement files while preserving the existing frontend design, sidebar, styling, and working functionality.

**Lesson Learned:**  
AI-generated code should match the developer's workflow and project structure. Complete code should be reviewed and tested after replacement.

## 4. Developer Verification

AI-generated suggestions were not accepted without review. The following activities were manually checked during development:

- Customer registration and login.
- Administrator authentication.
- Product creation and management.
- Product code generation.
- Successful and duplicate code redemption attempts.
- Customer points balance updates.
- Reward creation and management.
- Reward claim requests.
- Administrator approval and rejection.
- Points refund after rejection.
- Customer transaction history.
- Database records using phpMyAdmin.

## 5. Conclusion

AI assistance helped improve development efficiency, troubleshoot technical issues, and organize project documentation.

However, AI-generated code and recommendations required manual review and testing. Database verification, application testing, and final implementation decisions were performed by the developer.

The Factory Rewards System was developed through an iterative process involving AI assistance, manual implementation, testing, and correction.
