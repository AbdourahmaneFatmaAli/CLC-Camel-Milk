/*
 * Contribution:
 * individual: 95%
 * AI Assistance: 5%
 *
 * Developed the customer registration page, including session
 * management, CSRF token generation, registration form processing,
 * account creation through AuthController, error handling,
 * and redirection after successful registration.
 *
 * Also created the complete registration interface, including
 * the welcome section, AI created C.L.C. branding, form fields, CSS styling,
 * and responsive layout for different screen sizes.
 */
<?php

require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../controllers/AuthController.php';

$auth = new AuthController();
$error = '';

// Generate a CSRF token if one does not already exist.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $result = $auth->registerUser($_POST);

    if ($result === true) {
        $_SESSION['success_message'] =
            'Your account has been created successfully. Please log in.';

        header('Location: ../login/login.php');
        exit();
    }

    $error = $result;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | C.L.C. Coopérative Lait de Chamelle</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: "Times New Roman", Times, serif;
            background: #f8f5ef;
            color: #34291e;
        }

        .page-layout {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* LEFT: DESERT IMAGE */

        .welcome-panel {
            position: relative;
            min-height: 100vh;
            background:
                linear-gradient(rgba(35, 24, 15, .35), rgba(35, 24, 15, .68)),
                url('../../assets/Arabian-Camel-sand-dunes-Sahara-Desert.webp');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: white;
            padding: 45px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* BRAND AND LOGO */

        .brand-name {
            display: flex;
            align-items: center;
            gap: 17px;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 30px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .brand-logo-frame {
            width: 88px;
            height: 88px;
            flex: 0 0 88px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 11px;
            background: rgba(54, 35, 23, .94);
            border: 1px solid rgba(218, 183, 132, .9);
            border-radius: 20px;
            box-shadow: 0 8px 24px rgba(0, 0, 0, .28);
        }

        .brand-logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-text {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .brand-name span {
            display: block;
            font-family: Arial, sans-serif;
            font-size: 10px;
            letter-spacing: 2px;
            font-weight: normal;
            margin-top: 7px;
        }

        .brand-name .brand-slogan {
            font-family: 'Dancing Script', cursive;
            font-size: 20px;
            letter-spacing: 0;
            margin-top: 7px;
            color: #f0d7ad;
        }

        .welcome-content {
            position: absolute;
            left: 45px;
            right: 45px;
            bottom: 105px;
        }

        .welcome-content .eyebrow {
            font-size: 13px;
            letter-spacing: 4px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .welcome-content h1 {
            font-size: clamp(38px, 4vw, 58px);
            line-height: 1.08;
            font-weight: normal;
            margin-bottom: 20px;
        }

        .welcome-content p {
            max-width: 420px;
            font-size: 17px;
            line-height: 1.7;
            color: #f2e9dc;
        }

        .image-footer {
            position: absolute;
            bottom: 40px;
            left: 45px;
            font-size: 12px;
            letter-spacing: 3px;
        }

        /* RIGHT: REGISTRATION FORM */

        .form-panel {
            min-height: 100vh;
            padding: 45px 9%;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #faf8f3;
        }

        .top-link {
            position: absolute;
            top: 35px;
            right: 5%;
        }

        .top-link a {
            color: #765536;
            text-decoration: none;
            font-size: 15px;
        }

        .top-link a:hover {
            text-decoration: underline;
        }

        .form-heading {
            margin-bottom: 32px;
        }

        .form-heading .eyebrow {
            color: #a17a4d;
            font-size: 13px;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 13px;
        }

        .form-heading h2 {
            color: #49301d;
            font-size: 36px;
            font-weight: normal;
            margin-bottom: 10px;
        }

        .form-heading p {
            color: #84796c;
            font-size: 16px;
        }

        .error-message {
            background: #fcebea;
            color: #a12d24;
            border-left: 4px solid #b64b3e;
            padding: 13px 15px;
            margin-bottom: 22px;
            font-size: 15px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: 1/-1;
        }

        .form-group label {
            font-size: 15px;
            color: #574432;
            margin-bottom: 9px;
        }

        .form-group input {
            width: 100%;
            height: 50px;
            padding: 0 14px;
            border: 1px solid #ded4c5;
            border-radius: 5px;
            background: #fffefa;
            font-family: "Times New Roman", Times, serif;
            font-size: 16px;
            color: #392b20;
            outline: none;
            transition: .2s;
        }

        .form-group input::placeholder {
            color: #b3a797;
        }

        .form-group input:focus {
            border-color: #9b754b;
            box-shadow: 0 0 0 3px rgba(155, 117, 75, .10);
        }

        .password-note {
            font-size: 13px;
            color: #948675;
            margin-top: 7px;
        }

        .form-footer {
            margin-top: 30px;
            padding-top: 24px;
            border-top: 1px solid #e9e1d5;
        }

        .register-button {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 5px;
            background: #765536;
            color: white;
            font-family: "Times New Roman", Times, serif;
            font-size: 17px;
            cursor: pointer;
            transition: .25s;
        }

        .register-button:hover {
            background: #543b26;
        }

        .login-text {
            text-align: center;
            color: #857969;
            font-size: 15px;
            margin-top: 20px;
        }

        .login-text a {
            color: #765536;
            font-weight: bold;
            text-decoration: none;
            margin-left: 4px;
        }

        .login-text a:hover {
            text-decoration: underline;
        }

        /* RESPONSIVE */

        @media(max-width:900px) {
            .page-layout {
                grid-template-columns: .85fr 1.15fr;
            }

            .welcome-panel {
                padding: 30px;
            }

            .brand-name {
                gap: 12px;
                font-size: 26px;
            }

            .brand-logo-frame {
                width: 76px;
                height: 76px;
                flex-basis: 76px;
                border-radius: 17px;
                padding: 9px;
            }

            .welcome-content {
                left: 30px;
                right: 30px;
                bottom: 85px;
            }

            .image-footer {
                left: 30px;
            }

            .form-panel {
                padding: 70px 7% 40px;
            }

            .form-heading h2 {
                font-size: 31px;
            }
        }

        @media(max-width:700px) {
            .page-layout {
                grid-template-columns: 1fr;
            }

            .welcome-panel {
                min-height: 420px;
            }

            .welcome-content {
                left: 30px;
                right: 30px;
                bottom: 75px;
            }

            .welcome-content h1 {
                font-size: 42px;
            }

            .image-footer {
                left: 30px;
                bottom: 25px;
            }

            .form-panel {
                min-height: auto;
                padding: 75px 7% 45px;
            }

            .top-link {
                top: 25px;
                right: 7%;
            }
        }

        @media(max-width:480px) {
            .welcome-panel {
                min-height: 370px;
                padding: 25px;
            }

            .brand-name {
                gap: 11px;
                font-size: 24px;
            }

            .brand-logo-frame {
                width: 65px;
                height: 65px;
                flex-basis: 65px;
                padding: 8px;
                border-radius: 15px;
            }

            .brand-name span {
                font-size: 8px;
                letter-spacing: 1.3px;
            }

            .brand-name .brand-slogan {
                font-size: 17px;
            }

            .welcome-content {
                left: 25px;
                right: 25px;
                bottom: 65px;
            }

            .welcome-content h1 {
                font-size: 36px;
            }

            .welcome-content p {
                font-size: 15px;
            }

            .image-footer {
                left: 25px;
                bottom: 20px;
                font-size: 10px;
            }

            .form-panel {
                padding: 65px 6% 35px;
            }

            .form-heading h2 {
                font-size: 30px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 19px;
            }

            .form-group.full-width {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

    <main class="page-layout">

        <!-- LEFT: WELCOME SECTION -->

        <section class="welcome-panel">

            <div class="brand-name">

                <div class="brand-logo-frame">
                    <img src="../../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png"
                        alt="C.L.C. Cooperative Logo" class="brand-logo">
                </div>

                <div class="brand-text">
                    C.L.C.
                    <span>COOPÉRATIVE LAIT DE CHAMELLE</span>
                    <span class="brand-slogan">Le Goût de l'Air</span>
                </div>

            </div>

            <div class="welcome-content">

                <div class="eyebrow">
                    FROM AGADEZ, NIGER
                </div>

                <h1>Welcome to C.L.C.</h1>

                <p>
                    Join the C.L.C. community and discover the tradition
                    of camel milk from the heart of the Sahara.
                </p>

            </div>

            <div class="image-footer">
                LE GOÛT DE L'AIR | AGADEZ, NIGER
            </div>

        </section>

        <!-- RIGHT: REGISTRATION FORM -->

        <section class="form-panel">

            <div class="top-link">
                <a href="../home/home.php">← Back to Home</a>
            </div>

            <div class="form-heading">

                <div class="eyebrow">
                    Join our community
                </div>

                <h2>Create your account</h2>

                <p>Enter your details below to get started.</p>

            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">

                <!-- CSRF protection -->
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-grid">

                    <div class="form-group full-width">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" placeholder="Enter your full name"
                            value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="150" autocomplete="name" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email address"
                            value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="150"
                            autocomplete="email" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" placeholder="Enter your phone number"
                            value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="30"
                            autocomplete="tel" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Create a password"
                            minlength="8" autocomplete="new-password" required>

                        <span class="password-note">
                            At least 8 characters
                        </span>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password"
                            placeholder="Confirm your password" minlength="8" autocomplete="new-password" required>
                    </div>

                </div>

                <div class="form-footer">

                    <button type="submit" class="register-button">
                        Create My Account
                    </button>

                    <p class="login-text">
                        Already have an account?
                        <a href="../login/login.php">Log in</a>
                    </p>

                </div>

            </form>

        </section>

    </main>

</body>

</html>
