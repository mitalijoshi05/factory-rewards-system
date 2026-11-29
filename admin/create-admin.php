<?php
/**
 * One-time administrator provisioning utility.
 * Run from the project root using: php admin/create-admin.php
 * This script intentionally refuses browser access.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This setup utility can only be run from the command line.\n");
}

require_once __DIR__ . '/../config/database.php';

function promptValue(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

function promptHidden(string $label): string
{
    fwrite(STDOUT, $label);
    $canHide = DIRECTORY_SEPARATOR === '/' && function_exists('shell_exec');

    if ($canHide) {
        shell_exec('stty -echo');
    }

    try {
        $value = trim((string) fgets(STDIN));
    } finally {
        if ($canHide) {
            shell_exec('stty echo');
            fwrite(STDOUT, PHP_EOL);
        }
    }

    return $value;
}

try {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();

    if ($count > 0) {
        fwrite(STDOUT, "An administrator account already exists. No account was created.\n");
        exit(0);
    }

    fwrite(STDOUT, "Factory Rewards - Initial Admin Setup\n");
    fwrite(STDOUT, "Create the first administrator account.\n\n");

    $name = promptValue('Full name: ');
    $username = promptValue('Username: ');
    $email = strtolower(promptValue('Email: '));
    $password = promptHidden('Password (minimum 12 characters): ');
    $confirm = promptHidden('Confirm password: ');

    if ($name === '' || strlen($name) > 100) {
        throw new RuntimeException('Name is required and must be at most 100 characters.');
    }
    if ($username === '' || strlen($username) > 50) {
        throw new RuntimeException('Username is required and must be at most 50 characters.');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        throw new RuntimeException('Enter a valid email address (maximum 150 characters).');
    }
    if (strlen($password) < 12) {
        throw new RuntimeException('Choose a password with at least 12 characters.');
    }
    if ($password !== $confirm) {
        throw new RuntimeException('The passwords do not match.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($hash === false) {
        throw new RuntimeException('Password hashing failed.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO admins (name, username, email, password) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $username, $email, $hash]);

    fwrite(STDOUT, "\nAdministrator account created successfully.\n");
    fwrite(STDOUT, "You can now sign in at /admin/login.php.\n");
} catch (Throwable $e) {
    fwrite(STDERR, "Setup failed: " . $e->getMessage() . "\n");
    exit(1);
}
