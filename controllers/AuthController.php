/*
 * CONTRIBUTION DECLARATION
 *
 * Estimated contribution:
 * - 60% Individual contribution
 * - 40% AI-assisted contribution
 *
 * Individual contribution:
 * - Defined the customer registration requirements.
 * - Integrated the registration process into the C.L.C. project.
 * - Reviewed and tested the registration functionality.
 * -password strength checks and secure password hashing.
 *
 * AI contribution:
 * - Assisted with PHP registration logic.
 * - Helped implement input validation and CSRF protection.
 * - Helped prevent duplicate accounts and handle database errors.
 */


<?php

require_once __DIR__ . '/../config/db.php';

class AuthController
{
    public function registerUser($data)
    {
        global $pdo;

        // 1. Verify CSRF token.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $submittedToken = $data['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($submittedToken) ||
            !is_string($sessionToken) ||
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            return 'Invalid or expired form submission. Please refresh the page and try again.';
        }

        // 2. Collect submitted information.
        $fullName = $data['full_name'] ?? '';
        $email = $data['email'] ?? '';
        $phone = $data['phone'] ?? '';
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirm_password'] ?? '';

        // Ensure submitted values are strings.
        if (
            !is_string($fullName) ||
            !is_string($email) ||
            !is_string($phone) ||
            !is_string($password) ||
            !is_string($confirmPassword)
        ) {
            return 'Please enter valid information in all fields.';
        }

        $fullName = trim($fullName);
        $email = strtolower(trim($email));
        $phone = trim($phone);

        // 3. Check required fields.
        if (
            $fullName === '' ||
            $email === '' ||
            $phone === '' ||
            $password === '' ||
            $confirmPassword === ''
        ) {
            return 'Please complete all fields.';
        }

        // 4. Validate full name.
        if (
            mb_strlen($fullName, 'UTF-8') > 150 ||
            preg_match('/[\x00-\x1F\x7F]/', $fullName)
        ) {
            return 'Please enter a valid name (maximum 150 characters).';
        }

        if (preg_match('/\d/', $fullName)) {
            return 'Your name must not contain numbers.';
        }

        // 5. Validate email.
        if (
            strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            return 'Please enter a valid email address.';
        }

        // 6. Validate phone number.
        if (
            strlen($phone) > 30 ||
            !preg_match('/^\+?[0-9][0-9\s().-]{5,28}$/', $phone)
        ) {
            return 'Please enter a valid phone number.';
        }

        // 7. Validate password length.
        if (strlen($password) < 8) {
            return 'Your password must contain at least 8 characters.';
        }

        if (strlen($password) > 72) {
            return 'Your password is too long. Maximum 72 bytes allowed.';
        }

        // 8. Require uppercase, lowercase, number and special character.
        if (!preg_match('/[A-Z]/', $password)) {
            return 'Your password must contain at least one uppercase letter (A-Z).';
        }

        if (!preg_match('/[a-z]/', $password)) {
            return 'Your password must contain at least one lowercase letter (a-z).';
        }

        if (!preg_match('/[0-9]/', $password)) {
            return 'Your password must contain at least one number (0-9).';
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            return 'Your password must contain at least one special character (such as @, #, $, or !).';
        }

        // 9. Confirm passwords match.
        if ($password !== $confirmPassword) {
            return 'Your passwords do not match.';
        }

        try {

            // 10. Check whether email already exists.
            $check = $pdo->prepare(
                "SELECT user_id
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $check->execute([$email]);

            if ($check->fetch(PDO::FETCH_ASSOC)) {
                return 'An account with this email already exists.';
            }

            // 11. Hash password securely.
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($passwordHash === false) {
                error_log('C.L.C. registration: Password hashing failed.');

                return 'Registration could not be completed. Please try again.';
            }

            $stmt = $pdo->prepare(
                "INSERT INTO users
                (
                    full_name,
                    email,
                    phone,
                    password,
                    role,
                    account_status
                )
                VALUES (?, ?, ?, ?, 'customer', 'active')"
            );

            $stmt->execute([
                $fullName,
                $email,
                $phone,
                $passwordHash
            ]);

      
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            return true;

        } catch (PDOException $e) {

            error_log(
                'C.L.C. registration database error: ' . $e->getMessage()
            );

            if ($e->getCode() === '23000') {
                return 'An account with this email already exists.';
            }

            return 'Registration failed. Please try again later.';
        }
    }
}
