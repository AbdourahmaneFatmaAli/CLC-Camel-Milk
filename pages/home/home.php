
/*

 * individual: 30%
 * AI Assistance: 70%
 *
 * Implemented the PHP functionality for identifying the logged-in
 * admin or customer, retrieving user information from the database,
 * and displaying role-based navigation.
 *
 * AI assistance was used to create the HTML structure and CSS styling
 * for the homepage
 */

<?php
require_once dirname(__DIR__, 2) . '/includes/session.php';
require_once dirname(__DIR__, 2) . '/config/db.php';

$isAdmin = isset($_SESSION['admin_id']);
$isCustomer = isset($_SESSION['customer_id']);

$userName = '';

if ($isAdmin) {
    $userId = (int) $_SESSION['admin_id'];
    $userRole = 'admin';
} elseif ($isCustomer) {
    $userId = (int) $_SESSION['customer_id'];
    $userRole = 'customer';
} else {
    $userId = null;
    $userRole = null;
}

if ($userId !== null) {
    $stmt = $pdo->prepare("
        SELECT full_name
        FROM users
        WHERE user_id = :user_id
        AND role = :role
        LIMIT 1
    ");

    $stmt->execute([
        ':user_id' => $userId,
        ':role' => $userRole
    ]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $userName = $user['full_name'];
    }
}

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="C.L.C. Coopérative Lait de Chamelle, Agadez, Niger.">
    <title>C.L.C. | Coopérative Lait de Chamelle</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&family=Oswald:wght@500;600;700&family=Dancing+Script:wght@600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --navy: #14275d;
            --blue: #24499b;
            --accent: #3155a0;
            --pale: #edf2ff;
            --pale2: #edf2fc;
            --muted: #64708a;
            --white: #ffffff;
            --line: rgba(20, 39, 93, .13);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'DM Sans', Arial, sans-serif;
            color: var(--navy);
            background: white;
            line-height: 1.6;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            display: block;
            max-width: 100%;
        }

        /* ANNOUNCEMENT */

        .announcement {
            background: var(--navy);
            color: white;
            text-align: center;
            padding: 9px 18px;
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        /* NAVIGATION */

        .navbar {
            min-height: 112px;
            padding: 14px 5%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            background: white;
            border-bottom: 1px solid var(--line);
            position: relative;
            z-index: 5;
        }

        .logo {
            width: 104px;
            height: 104px;
            flex-shrink: 0;
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .nav-links {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 25px;
        }

        .nav-links a {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .7px;
            text-transform: uppercase;
            transition: .2s;
        }

        .nav-links a:hover {
            color: var(--blue);
        }

        .nav-links .nav-button {
            background: var(--blue);
            border: 1px solid var(--blue);
            color: white;
            padding: 12px 20px;
        }

        .nav-links .nav-button:hover {
            background: white;
            color: var(--blue);
        }

        /* HERO */

        .hero {
            min-height: 690px;
            height: min(78vw, 760px);
            max-height: 780px;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
            align-items: center;
            gap: 25px;
            padding: 45px 7%;
            position: relative;
            overflow: hidden;
            color: white;
            background: var(--navy);
        }

        .hero-slides,
        .hero-slide,
        .hero-shade {
            position: absolute;
            inset: 0;
        }

        .hero-slide {
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0;
            transition: opacity 1s ease;
        }

        .hero-slide.active {
            opacity: 1;
        }

        .hero-shade {
            background: linear-gradient(90deg,
                    rgba(10, 24, 65, .88) 0%,
                    rgba(10, 24, 65, .66) 48%,
                    rgba(10, 24, 65, .30) 100%);
            z-index: 1;
        }

        .hero-content {
            width: 100%;
            max-width: 620px;
            margin: 0;
            position: relative;
            z-index: 2;
            padding: 45px 0;
        }

        .eyebrow {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 18px 0;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(38px, 5vw, 62px);
            line-height: 1.1;
            font-weight: 500;
        }

        .hero h1 em {
            color: #cbd8ff;
            font-style: normal;
        }

        .hero p {
            max-width: 470px;
            margin-bottom: 25px;
            font-size: 14px;
            color: rgba(255, 255, 255, .9);
        }

        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 52px;
            padding: 0 25px;
            background: var(--blue);
            border: 1px solid var(--blue);
            color: white;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: .2s;
        }

        .button:hover {
            background: var(--navy);
            border-color: var(--navy);
        }

        .button.outline {
            background: transparent;
            border-color: white;
        }

        .button.outline:hover {
            background: white;
            color: var(--navy);
        }

        .hero-product {
            position: relative;
            min-width: 0;
            min-height: 450px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            padding-right: 0;
            transform: translate(150px, 100px);
            z-index: 2;
        }

        .hero-product img {
            position: relative;
            z-index: 2;
            width: min(100%, 500px);
            max-height: 460px;
            object-fit: contain;
            animation: bottleFloat 4s ease-in-out infinite;
            filter: drop-shadow(0 18px 18px rgba(0, 0, 0, .22));
        }

        @keyframes bottleFloat {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-13px);
            }
        }

        .hero-note {
            position: absolute;
            right: 6%;
            bottom: 38px;
            z-index: 2;
            font-family: 'Playfair Display', Georgia, serif;
            font-style: italic;
            font-size: 13px;
        }

        .hero-dots {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 3;
        }

        .hero-dot {
            width: 10px;
            height: 10px;
            border: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, .5);
            cursor: pointer;
        }

        .hero-dot.active {
            background: #cbd8ff;
        }

        /* INTRO STRIP */

        .intro-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            background: var(--pale);
        }

        .intro-item {
            padding: 25px;
            text-align: center;
            border-right: 1px solid var(--line);
        }

        .intro-item:last-child {
            border: 0;
        }

        .intro-item strong {
            display: block;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 21px;
        }

        .intro-item span {
            display: block;
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        /* VALUES CAROUSEL */

        .values-showcase {
            padding: 75px 5%;
            text-align: center;
            overflow: hidden;
        }

        .showcase-title {
            font-family: 'Oswald', sans-serif;
            font-size: clamp(38px, 4vw, 58px);
            color: var(--navy);
        }

        .showcase-rule {
            width: 75px;
            height: 5px;
            background: var(--accent);
            margin: 17px auto;
        }

        .showcase-subtitle {
            color: var(--blue);
            font-family: 'Dancing Script', cursive;
            font-size: 34px;
        }

        .values-carousel {
            max-width: 1180px;
            margin: 45px auto 25px;
            display: grid;
            grid-template-columns: 1fr 1.22fr 1fr;
            align-items: center;
            gap: 12px;
            position: relative;
        }

        .carousel-photo {
            aspect-ratio: 1;
            width: min(100%, 330px);
            justify-self: center;
            border-radius: 50%;
            overflow: hidden;
            border: 9px solid var(--pale2);
            opacity: .48;
            transform: scale(.86);
            background: var(--pale);
            transition: .35s;
        }

        .carousel-photo.center {
            width: min(100%, 430px);
            opacity: 1;
            transform: scale(1);
            border-width: 11px;
        }

        .carousel-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .carousel-control {
            position: absolute;
            top: 50%;
            width: 58px;
            height: 70px;
            border: 0;
            background: var(--blue);
            color: white;
            font-size: 38px;
            cursor: pointer;
            transform: translateY(-50%);
            z-index: 3;
        }

        .carousel-control:hover {
            background: var(--navy);
        }

        .carousel-control.previous {
            left: calc(50% - 244px);
        }

        .carousel-control.next {
            right: calc(50% - 244px);
        }

        .carousel-caption {
            max-width: 750px;
            margin: 30px auto 0;
        }

        .carousel-caption h3 {
            color: var(--blue);
            font-family: 'Oswald', sans-serif;
            font-size: 38px;
        }

        .carousel-caption p {
            margin: 15px auto;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.8;
        }

        .carousel-caption a {
            color: var(--blue);
            font-family: 'Oswald', sans-serif;
            font-size: 18px;
            letter-spacing: 2px;
        }

        .carousel-dots {
            display: flex;
            justify-content: center;
            gap: 9px;
            margin-top: 20px;
        }

        .carousel-dot {
            width: 9px;
            height: 9px;
            border: 0;
            border-radius: 50%;
            background: #cbd8ff;
            cursor: pointer;
        }

        .carousel-dot.active {
            background: var(--blue);
        }

        /* OUR STORY */

        .story {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 570px;
            background: var(--pale);
        }

        .story-image {
            min-height: 500px;
            background: url('../../assets/sahara-desert.jpg?v=2') center/cover no-repeat;
        }

        .story-content {
            padding: 75px 9%;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .story-content .eyebrow {
            color: var(--blue);
        }

        .story-content h2 {
            margin: 20px 0;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(38px, 4vw, 58px);
            line-height: 1.1;
            font-weight: 500;
        }

        .story-content p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.9;
            margin-bottom: 17px;
        }

        .story-content .text-link {
            align-self: flex-start;
            margin-top: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid var(--blue);
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* ABOUT / OUR COOPERATIVE */

        .about-section {
            padding: 100px 7%;
            background: #f5f7fc;
        }

        .about-container {
            max-width: 1350px;
            margin: 0 auto;
        }

        .about-heading {
            margin-bottom: 30px;
        }

        .about-eyebrow {
            display: block;
            color: var(--blue);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2.5px;
            text-transform: uppercase;
        }

        .about-heading h2 {
            margin-top: 12px;
            color: var(--navy);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(42px, 5vw, 65px);
            line-height: 1.1;
            font-weight: 500;
        }

        .about-slogan {
            color: var(--blue);
            font-family: 'Dancing Script', cursive;
            font-size: 30px;
        }

        .about-intro {
            max-width: 900px;
            margin-bottom: 65px;
        }

        .about-intro p {
            color: var(--muted);
            font-size: 16px;
            line-height: 2;
            margin-bottom: 15px;
        }

        /* IDENTITY, LOCATION AND PRODUCTS */

        .about-details {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 22px;
            margin-bottom: 100px;
        }

        .about-card {
            position: relative;
            overflow: hidden;
            padding: 35px 30px;
            min-height: 330px;
            background: white;
            border: 1px solid rgba(20, 39, 93, .08);
            border-bottom: 4px solid var(--blue);
            box-shadow: 0 12px 35px rgba(20, 39, 93, .06);
            transition: transform .3s, box-shadow .3s;
        }

        .about-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 18px 40px rgba(20, 39, 93, .12);
        }

        .about-number {
            display: block;
            color: #dce5fa;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 55px;
            line-height: 1;
            margin-bottom: 22px;
        }

        .about-card h3 {
            color: var(--navy);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 27px;
            font-weight: 500;
            margin-bottom: 25px;
        }

        .about-card-content span {
            display: block;
            margin-top: 18px;
            color: var(--blue);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.4px;
            text-transform: uppercase;
        }

        .about-card-content p {
            margin-top: 5px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        .about-card-content strong {
            color: var(--navy);
        }

        /* SECTION HEADINGS */

        .section-heading {
            margin-bottom: 35px;
        }

        .section-heading h3 {
            margin: 10px 0;
            color: var(--navy);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(32px, 4vw, 45px);
            font-weight: 500;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 14px;
        }

        /* WHAT WE OFFER */

        .about-services {
            margin-bottom: 100px;
        }

        .services-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .service-card {
            position: relative;
            min-height: 240px;
            padding: 30px 25px;
            background: white;
            border: 1px solid rgba(20, 39, 93, .08);
            box-shadow: 0 10px 30px rgba(20, 39, 93, .05);
            transition: .3s;
        }

        .service-card:hover {
            transform: translateY(-6px);
            background: var(--navy);
        }

        .service-card:hover h4,
        .service-card:hover p {
            color: white;
        }

        .service-index {
            display: block;
            color: #a9bce9;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 32px;
            margin-bottom: 25px;
        }

        .service-card h4 {
            color: var(--navy);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 21px;
            font-weight: 500;
            margin-bottom: 12px;
            transition: .3s;
        }

        .service-card p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
            transition: .3s;
        }

        /* SALES POINTS */

        .sales-points {
            padding-bottom: 15px;
        }

        .sales-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
        }

        .sales-card {
            position: relative;
            min-height: 210px;
            padding: 28px 24px;
            overflow: hidden;
            background: white;
            border: 1px solid rgba(20, 39, 93, .08);
            box-shadow: 0 10px 30px rgba(20, 39, 93, .05);
        }

        .sales-number {
            display: block;
            color: #cbd8f5;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 36px;
            margin-bottom: 18px;
        }

        .sales-card h4 {
            color: var(--navy);
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 19px;
            font-weight: 500;
            margin-bottom: 9px;
        }

        .sales-card p {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.8;
        }

        /* FOOTER */

        footer {
            background: var(--navy);
            color: white;
            padding: 65px 7% 25px;
        }

        .footer-main {
            max-width: 1350px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.2fr .8fr 1fr;
            gap: 65px;
            padding-bottom: 45px;
        }

        .footer-brand {
            max-width: 340px;
        }

        .footer-logo {
            width: 115px;
            height: 115px;
            object-fit: contain;
            margin-bottom: 15px;
            background: transparent;
        }

        .footer-brand strong {
            display: block;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 35px;
            font-weight: 500;
        }

        .footer-brand .footer-full-name {
            color: rgba(255, 255, 255, .9);
            font-size: 13px;
            letter-spacing: .5px;
        }

        .footer-brand .footer-slogan {
            color: #cbd8ff;
            font-family: 'Dancing Script', cursive;
            font-size: 25px;
            margin-top: 8px;
        }

        .footer-brand p {
            margin-top: 12px;
            color: rgba(255, 255, 255, .75);
            font-size: 13px;
            line-height: 1.8;
        }

        .footer-column h4 {
            color: #cbd8ff;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 23px;
            font-weight: 500;
            margin-bottom: 22px;
        }

        .footer-links {
            display: flex;
            flex-direction: column;
            gap: 13px;
            align-items: flex-start;
        }

        .footer-links a {
            color: rgba(255, 255, 255, .78);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: .2s;
        }

        .footer-links a:hover {
            color: #cbd8ff;
            transform: translateX(4px);
        }

        .footer-contact p {
            margin-bottom: 16px;
            color: rgba(255, 255, 255, .8);
            font-size: 13px;
            line-height: 1.8;
        }

        .footer-contact strong {
            display: block;
            color: white;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .footer-contact a {
            color: #cbd8ff;
            transition: .2s;
        }

        .footer-contact a:hover {
            color: white;
        }

        .footer-facebook {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
            padding: 11px 16px;
            border: 1px solid rgba(203, 216, 255, .5);
            color: #cbd8ff !important;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .7px;
            text-transform: uppercase;
            transition: .2s;
        }

        .footer-facebook:hover {
            background: white;
            color: var(--navy) !important;
            border-color: white;
        }

        .facebook-letter {
            font-family: Arial, sans-serif;
            font-size: 19px;
            font-weight: 700;
            text-transform: lowercase;
        }

        .footer-bottom {
            max-width: 1350px;
            margin: 0 auto;
            border-top: 1px solid rgba(255, 255, 255, .2);
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
            gap: 15px;
            color: rgba(255, 255, 255, .65);
            font-size: 11px;
        }

        /* RESPONSIVE */

        @media(max-width: 1000px) {
            .about-section {
                padding: 80px 5%;
            }

            .services-grid,
            .sales-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .footer-main {
                gap: 35px;
            }

            .hero-product {
                transform: translate(70px, 70px);
            }
        }

        @media(max-width: 800px) {
            .navbar {
                padding: 15px 4%;
            }

            .nav-links {
                gap: 14px;
            }

            .about-details {
                grid-template-columns: 1fr;
                margin-bottom: 75px;
            }

            .about-card {
                min-height: auto;
            }

            .footer-main {
                grid-template-columns: 1fr 1fr;
            }

            .footer-brand {
                grid-column: 1 / -1;
            }
        }

        @media(max-width: 680px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                justify-content: center;
                gap: 12px 17px;
            }

            .nav-links a {
                font-size: 10px;
            }

            .hero {
                min-height: 760px;
                height: auto;
                max-height: none;
                display: flex;
                flex-direction: column;
                align-items: stretch;
                justify-content: center;
                gap: 0;
                padding: 45px 6% 65px;
            }

            .hero-content {
                max-width: 100%;
                margin: 0;
                padding: 25px 0 10px;
            }

            .hero h1 {
                font-size: 39px;
            }

            .hero-product {
                width: 100%;
                min-height: 280px;
                margin-top: 5px;
                transform: none;
                justify-content: center;
            }

            .hero-product img {
                width: min(90%, 330px);
                max-height: 280px;
            }

            .hero-note {
                display: none;
            }

            .intro-strip {
                grid-template-columns: 1fr;
            }

            .intro-item {
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }

            .values-showcase {
                padding: 60px 4%;
            }

            .values-carousel {
                grid-template-columns: .72fr 1fr .72fr;
                gap: 2px;
            }

            .carousel-photo {
                border-width: 5px;
            }

            .carousel-photo.center {
                border-width: 7px;
            }

            .carousel-control {
                width: 38px;
                height: 48px;
                font-size: 27px;
            }

            .carousel-control.previous {
                left: calc(50% - 115px);
            }

            .carousel-control.next {
                right: calc(50% - 115px);
            }

            .story {
                grid-template-columns: 1fr;
            }

            .story-image {
                min-height: 340px;
            }

            .story-content {
                padding: 55px 7%;
            }

            .about-section {
                padding: 65px 5%;
            }

            .about-heading h2 {
                font-size: 46px;
            }

            .about-intro p {
                font-size: 14px;
            }

            .about-services {
                margin-bottom: 70px;
            }

            .services-grid,
            .sales-grid {
                grid-template-columns: 1fr;
            }

            .service-card,
            .sales-card {
                min-height: auto;
            }

            .footer-main {
                grid-template-columns: 1fr;
                gap: 40px;
            }

            .footer-brand {
                grid-column: auto;
            }

            .footer-bottom {
                flex-direction: column;
            }
        }

        @media(max-width: 450px) {
            .hero-actions {
                flex-direction: column;
                align-items: flex-start;
            }

            .carousel-control.previous {
                left: calc(50% - 100px);
            }

            .carousel-control.next {
                right: calc(50% - 100px);
            }
        }
    </style>
</head>

<body>

    <div class="announcement">
        C.L.C. COOPÉRATIVE LAIT DE CHAMELLE | AGADEZ, NIGER
    </div>

    <!-- NAVIGATION -->

    <header class="navbar">

        <a href="home.php" class="logo">
            <img src="../../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png"
                alt="C.L.C. Coopérative Lait de Chamelle logo">
        </a>

        <nav class="nav-links">

            <a href="home.php">Home</a>
            <a href="../shop/Milk.php">Our Milk</a>
            <a href="#our-values">Our Values</a>
            <a href="#our-story">Our Story</a>
            <a href="#about">About Us</a>
            <a href="#contact">Contact</a>

            <?php if ($isAdmin): ?>

                <a href="../dashboard/dashboard.php">Dashboard</a>
                <form action="../logout/logout.php" method="POST" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" style="background:none;border:none;color:inherit;cursor:pointer;font:inherit;padding:0;">Logout</button>
</form>

            <?php elseif ($isCustomer): ?>

                <a href="../dashboard/CustomerDashboard.php">My Dashboard</a>

                <a href="../dashboard/CustomerDashboard.php#account" class="nav-user">
                    <?= h($userName ?: 'My Account') ?>
                </a>

                <a href="../cart/cart.php">Cart</a>
                <form action="../logout/logout.php" method="POST" style="display:inline;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <button type="submit" style="background:none;border:none;color:inherit;cursor:pointer;font:inherit;padding:0;">Logout</button>
</form>

            <?php else: ?>

                <a href="../login/login.php">Login</a>
                <a href="../register/register.php" class="nav-button">Register</a>

            <?php endif; ?>

        </nav>

    </header>

    <main>

        <!-- HERO -->

        <section class="hero" id="home-hero">

            <div class="hero-slides">
                <img class="hero-slide active" src="../../assets/Milk-drinking.jpg" alt="">
                <img class="hero-slide" src="../../assets/Camel-scaled.jpg" alt="">
                <img class="hero-slide" src="../../assets/camel-milk-benefits.webp" alt="">
            </div>

            <div class="hero-shade"></div>

            <div class="hero-content">

                <span class="eyebrow">Inspired by the heritage of the Sahara</span>

                <h1 id="hero-title">
                    Experience the goodness of <em>camel milk</em>
                </h1>

                <p id="hero-description">
                    Discover camel milk and the traditions, people and care behind every bottle.
                </p>

                <div class="hero-actions">
                    <a href="#our-values" class="button">Discover our story</a>
                    <a href="../shop/Milk.php" class="button outline">Shop our products</a>
                </div>

            </div>

            <div class="hero-product">
                <img src="../../assets/CLC-bottles-transparent.png" alt="C.L.C. camel milk bottles, 500 ml and 1 litre">
            </div>

            <div class="hero-note">Inspired by Agadez, Niger</div>

            <div class="hero-dots">
                <button class="hero-dot active" type="button" data-hero-slide="0" aria-label="Show image 1"></button>
                <button class="hero-dot" type="button" data-hero-slide="1" aria-label="Show image 2"></button>
                <button class="hero-dot" type="button" data-hero-slide="2" aria-label="Show image 3"></button>
            </div>

        </section>

        <!-- INTRODUCTION STRIP -->

        <section class="intro-strip">

            <div class="intro-item">
                <strong>Our Roots</strong>
                <span>Agadez, Niger</span>
            </div>

            <div class="intro-item">
                <strong>Our Heritage</strong>
                <span>Inspired by the Sahara</span>
            </div>

            <div class="intro-item">
                <strong>Our Promise</strong>
                <span>Care in every step</span>
            </div>

        </section>

        <!-- VALUES -->

        <section class="values-showcase" id="our-values">

            <h2 class="showcase-title">WHAT WE STAND FOR</h2>
            <div class="showcase-rule"></div>
            <p class="showcase-subtitle">The real values behind real camel milk</p>

            <div class="values-carousel">

                <div class="carousel-photo" id="carousel-left">
                    <img src="../../assets/WhatsApp Image 2026-12-05 at 17.56.59 (2).jpeg" alt="African child">
                </div>

                <button class="carousel-control previous" type="button" id="carousel-prev"
                    aria-label="Previous image">&#8249;</button>

                <div class="carousel-photo center" id="carousel-center">
                    <img src="../../assets/happy-african-american-little-boy.jpg"
                        alt="Little boy holding a glass of milk">
                </div>

                <button class="carousel-control next" type="button" id="carousel-next"
                    aria-label="Next image">&#8250;</button>

                <div class="carousel-photo" id="carousel-right">
                    <img src="../../assets/Tuareg-man-camels-Sahara-desert-Niger.webp"
                        alt="Tuareg man with camels in the Sahara desert">
                </div>

            </div>

            <div class="carousel-caption">

                <h3 id="carousel-heading">NATURAL GOODNESS</h3>
                <div class="showcase-rule"></div>

                <p id="carousel-description">
                    Discover the story of camel milk and the generations of knowledge and tradition connected to life in
                    the Sahara.
                </p>

                <a href="#our-story">LEARN MORE ?</a>

                <div class="carousel-dots">
                    <button class="carousel-dot" type="button" data-slide="0" aria-label="Show first slide"></button>
                    <button class="carousel-dot active" type="button" data-slide="1"
                        aria-label="Show second slide"></button>
                    <button class="carousel-dot" type="button" data-slide="2" aria-label="Show third slide"></button>
                </div>

            </div>

        </section>

        <!-- OUR STORY -->

        <section class="story" id="our-story">

            <div class="story-image" role="img" aria-label="Camel in a desert landscape"></div>

            <div class="story-content">

                <span class="eyebrow">OUR STORY</span>

                <h2>From the heart of the Sahara.</h2>

                <p>
                    C.L.C. Coopérative Lait de Chamelle is based in Agadez,
                    Niger, and is inspired by the deep connection between
                    camel milk and life in the desert. For generations,
                    camel milk has been part of the food culture and daily
                    experience of many communities.
                </p>

                <p>
                    Working with local camel breeders and operating a farm
                    in Tchibnitenè, our cooperative is committed to sharing
                    this tradition with more people.
                </p>

                <a href="#about" class="text-link">Learn more about us ?</a>

            </div>

        </section>

        <!-- OUR COOPERATIVE: THE ONLY ABOUT SECTION -->

        <section class="about-section" id="about">

            <div class="about-container">

                <div class="about-heading">
                    <span class="about-eyebrow">GET TO KNOW US</span>
                    <h2>Our Cooperative</h2>
                    <p class="about-slogan">Le Goût de l'Air</p>
                </div>

                <div class="about-intro">

                    <p>
                        C.L.C. Coopérative Lait de Chamelle is based in
                        Agadez, Niger, and is inspired by the deep
                        connection between camel milk and life in the desert.
                    </p>

                    <p>
                        Our work brings together local knowledge,
                        traditional heritage and production practices.
                        We are proud to share the tradition of camel milk
                        and make it available to more people.
                    </p>

                </div>

                <!-- IDENTITY, LOCATION AND PRODUCTS -->

                <div class="about-details">

                    <div class="about-card">

                        <span class="about-number">01</span>

                        <h3>Our Identity</h3>

                        <div class="about-card-content">

                            <span>Business name</span>
                            <p>C.L.C. Coopérative Lait de Chamelle</p>

                            <span>Owner / Management</span>
                            <p>Ghabdoullah alhousseini Kourouzan</p>

                        </div>

                    </div>

                    <div class="about-card">

                        <span class="about-number">02</span>

                        <h3>Our Location</h3>

                        <div class="about-card-content">

                            <span>Main location</span>
                            <p>Agadez, Niger</p>

                            <span>Production farm</span>
                            <p>Tchibnitenè, Niger</p>

                        </div>

                    </div>

                    <div class="about-card">

                        <span class="about-number">03</span>

                        <h3>Our Products</h3>

                        <div class="about-card-content">

                            <span>Farm prices</span>
                            <p><strong>1 litre</strong> – 1,000 FCFA</p>
                            <p><strong>500 ml</strong> – 500 FCFA</p>

                            <span>Depot and delivery prices</span>
                            <p><strong>1 litre</strong> – 1,500 FCFA</p>
                            <p><strong>500 ml</strong> – 750 FCFA</p>

                        </div>

                    </div>

                </div>

                <!-- WHAT WE OFFER -->

                <div class="about-services">

                    <div class="section-heading">
                        <span class="about-eyebrow">OUR SERVICES</span>
                        <h3>What We Offer</h3>
                        <p>Discover how we bring camel milk closer to you.</p>
                    </div>

                    <div class="services-grid">

                        <div class="service-card">
                            <span class="service-index">01</span>
                            <h4>Direct Sales</h4>
                            <p>
                                Purchase camel milk at our sales points and depots.
                            </p>
                        </div>

                        <div class="service-card">
                            <span class="service-index">02</span>
                            <h4>Home Delivery</h4>
                            <p>
                                Delivery costs 500 FCFA. Delivery is free from 3 litres.
                            </p>
                        </div>

                        <div class="service-card">
                            <span class="service-index">03</span>
                            <h4>Subscriptions</h4>
                            <p>
                                Weekly and monthly subscriptions with delivery included.
                            </p>
                        </div>

                        <div class="service-card">
                            <span class="service-index">04</span>
                            <h4>Events and Ceremonies</h4>
                            <p>
                                We supply camel milk for events, ceremonies and receptions.
                            </p>
                        </div>

                    </div>

                </div>

                <!-- OUR SALES POINTS -->

                <div class="sales-points">

                    <div class="section-heading">
                        <span class="about-eyebrow">FIND US</span>
                        <h3>Our Sales Points</h3>
                        <p>Find C.L.C. camel milk at our different locations.</p>
                    </div>

                    <div class="sales-grid">

                        <div class="sales-card">
                            <span class="sales-number">01</span>
                            <h4>Tchirozérine</h4>
                            <p>Near Sonichar bus stop.</p>
                        </div>

                        <div class="sales-card">
                            <span class="sales-number">02</span>
                            <h4>Rotchi, Agadez</h4>
                            <p>Opposite Monument de l'Arbre du Ténéré.</p>
                        </div>

                        <div class="sales-card">
                            <span class="sales-number">03</span>
                            <h4>Flamme de la Paix, Agadez</h4>
                            <p>Behind KMT, inside CFA training centre.</p>
                        </div>

                        <div class="sales-card">
                            <span class="sales-number">04</span>
                            <h4>Sabon Gari, Agadez</h4>
                            <p>Near École ESUG, on the road towards École Tadek.</p>
                        </div>

                    </div>

                </div>

            </div>

        </section>

    </main>

    <!-- ONE FOOTER ONLY -->

    <footer>

        <div class="footer-main">

            <!-- BRAND: LOGO ONLY ON THE LEFT -->

            <div class="footer-brand">

                <img src="../../assets/Embl%C3%A8me%20hexagonal%20du%20lait%20de%20chamelle.png"
                    alt="C.L.C. Coopérative Lait de Chamelle logo" class="footer-logo">

                <strong>C.L.C.</strong>

                <p class="footer-full-name">
                    Coopérative Lait de Chamelle
                </p>

                <p class="footer-slogan">Le Goût de l'Air</p>

                <p>
                    Based in Agadez, Niger, C.L.C. is proud to share
                    the tradition of camel milk.
                </p>

                <p>
                    Owned and managed by<br>
                    Ghabdoullah alhousseini Kourouzan
                </p>

            </div>

            <!-- NAVIGATION -->

            <div class="footer-column">

                <h4>Navigation</h4>

                <nav class="footer-links">

                    <a href="home.php">Accueil</a>
                    <a href="../shop/Milk.php">Our Milk</a>
                    <a href="home.php#our-values">Our Values</a>
                    <a href="home.php#our-story">Our Story</a>
                    <a href="home.php#about">About Us</a>
                    <a href="home.php#contact">Contact</a>

                    <?php if ($isCustomer): ?>

                        <a href="../dashboard/CustomerDashboard.php">My Dashboard</a>
                        <a href="../dashboard/CustomerDashboard.php#account">My Account</a>
                        <a href="../cart/cart.php">Cart</a>

                    <?php elseif ($isAdmin): ?>

                        <a href="../dashboard/dashboard.php">Dashboard</a>

                    <?php else: ?>

                        <a href="../login/login.php">Login</a>
                        <a href="../register/register.php">Register</a>

                    <?php endif; ?>

                </nav>

            </div>

            <!-- CONTACT -->

            <div class="footer-column footer-contact" id="contact">

                <h4>Contact</h4>

                <p>
                    <strong>Location</strong>
                    Agadez, Niger
                </p>

                <p>
                    <strong>Production Farm</strong>
                    Tchibnitenè, Agadez Region, Niger
                </p>

                <p>
                    <strong>Commercial Service – Agadez</strong>
                    <a href="tel:+22788125682">+227 88 12 56 82</a>
                </p>

                <p>
                    <strong>Commercial Service – Tchirozérine</strong>
                    <a href="tel:+22786141635">+227 86 14 16 35</a>
                </p>

                <p>
                    <strong>Management / Direction</strong>
                    <a href="tel:+22799941572">+227 99 94 15 72</a>
                </p>

                <a href="https://www.facebook.com/people/CLC-Coop%C3%A9rative-Lait-de-chamelle/61568370036908/#"
                    class="footer-facebook" target="_blank" rel="noopener noreferrer">
                    <span class="facebook-letter">f</span>
                    Follow us on Facebook
                </a>

            </div>

        </div>

        <div class="footer-bottom">

            <span>
                &copy; <?= date('Y') ?> C.L.C. Coopérative Lait de Chamelle.
                All rights reserved.
            </span>

            <span>Agadez, Niger</span>

        </div>

    </footer>

    <!-- HERO SLIDESHOW -->

    <script>
        (function () {
            const hero = document.getElementById('home-hero');
            if (!hero) return;

            const slides = Array.from(hero.querySelectorAll('.hero-slide'));
            const dots = Array.from(hero.querySelectorAll('.hero-dot'));

            if (slides.length < 2) return;

            let current = 0;
            let timer;

            function showSlide(index) {
                current = (index + slides.length) % slides.length;

                slides.forEach((slide, i) => {
                    slide.classList.toggle('active', i === current);
                });

                dots.forEach((dot, i) => {
                    dot.classList.toggle('active', i === current);
                });
            }

            function startAutoPlay() {
                clearInterval(timer);
                timer = setInterval(() => showSlide(current + 1), 3000);
            }

            dots.forEach((dot, i) => {
                dot.addEventListener('click', () => {
                    showSlide(i);
                    startAutoPlay();
                });
            });

            showSlide(0);
            startAutoPlay();
        })();
    </script>

    <!-- VALUES CAROUSEL -->

    <script>
        (function () {

            const slides = [
                {
                    image: '../../assets/CLC-bottles-transparent.png',
                    alt: 'C.L.C. camel milk bottles',
                    title: 'A HERITAGE TO SHARE',
                    description: 'Camel milk has been part of desert life for generations. Discover the story and traditions behind it.'
                },
                {
                    image: '../../assets/happy-african-american-little-boy.jpg',
                    alt: 'Little boy holding a glass of milk',
                    title: 'NATURAL GOODNESS',
                    description: 'Discover the story of camel milk and the generations of knowledge and tradition connected to life in the Sahara.'
                },
                {
                    image: '../../assets/Tuareg-man-camels-Sahara-desert-Niger.webp',
                    alt: 'Tuareg man with camels in the Sahara desert',
                    title: 'ROOTED IN THE SAHARA',
                    description: 'Inspired by Agadez and the communities who have carried the camel-milk tradition through generations.'
                }
            ];

            let active = 1;

            const left = document.querySelector('#carousel-left img');
            const center = document.querySelector('#carousel-center img');
            const right = document.querySelector('#carousel-right img');
            const heading = document.getElementById('carousel-heading');
            const description = document.getElementById('carousel-description');
            const dots = document.querySelectorAll('.carousel-dot');

            function renderCarousel() {

                const leftIndex = (active + slides.length - 1) % slides.length;
                const rightIndex = (active + 1) % slides.length;

                left.src = slides[leftIndex].image;
                left.alt = slides[leftIndex].alt;

                center.src = slides[active].image;
                center.alt = slides[active].alt;

                right.src = slides[rightIndex].image;
                right.alt = slides[rightIndex].alt;

                heading.textContent = slides[active].title;
                description.textContent = slides[active].description;

                dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === active);
                });
            }

            document.getElementById('carousel-prev').addEventListener('click', () => {
                active = (active + slides.length - 1) % slides.length;
                renderCarousel();
            });

            document.getElementById('carousel-next').addEventListener('click', () => {
                active = (active + 1) % slides.length;
                renderCarousel();
            });

            dots.forEach(dot => {
                dot.addEventListener('click', () => {
                    active = Number(dot.dataset.slide);
                    renderCarousel();
                });
            });

            renderCarousel();

        })();
    </script>

</body>

</html>
