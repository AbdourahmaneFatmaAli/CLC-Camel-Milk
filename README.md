# C.L.C. – Coopérative Lait de Chamelle

<p align="center">
  <img src="https://readme-typing-svg.demolab.com?font=Arial&weight=600&size=25&pause=1200&color=24499B&center=true&vCenter=true&width=600&lines=Fresh+Camel+Milk;From+Our+Community+to+Your+Home;Agadez%2C+Niger" alt="C.L.C. animated introduction" />
</p>

<p align="center">
  **Bringing fresh camel milk closer to everyone.**
</p>

---

## About C.L.C.

C.L.C. (Coopérative Lait de Chamelle) is an online shopping platform based in **Agadez, Niger**.

It makes it easier for customers to explore camel milk products, place orders and request milk for special events.

The platform also provides an administration system for managing the cooperative's online activities.

## Features

| Customer | Administrator |
|---|---|
| Create an account and log in | Manage customer accounts |
| Browse camel milk products | Manage products |
| Add products to the cart | Manage customer orders |
| Place online orders | Review event requests |
| Make payments through EtranPay | View dashboard statistics |
| View order information | Manage store activities |
| Request event quotations | |

**Other features:** Google sign-in, password reset, email notifications and responsive design.

## Technologies

<p align="center">
  <img src="https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white" />
  <img src="https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white" />
  <img src="https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white" />
  <img src="https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white" />
  <img src="https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" />
</p>

- **PHP & MySQL:** Backend and database.
- **HTML, CSS & JavaScript:** Website design and interaction.
- **PDO:** Database operations.
- **PHPMailer:** Email notifications.
- **EtranPay:** Online payment integration.
- **Google OAuth 2.0:** Google authentication.
- **XAMPP:** Local development.
- **Git & GitHub:** Version control.

## Installation

### Requirements

- XAMPP
- PHP
- MySQL
- Web browser
- Composer (for PHP dependencies)

### 1. Clone the project

```bash
git clone YOUR_CLC_REPOSITORY_URL
```

### 2. Move the project

Place the project folder inside your XAMPP `htdocs` directory.

### 3. Start XAMPP

Start Apache and MySQL.

### 4. Create the database

1. Open `http://localhost/phpmyadmin`.
2. Create a database named `lait_de_chamelle`.
3. Import the project's SQL database file.

### 5. Configure the database

Open `config/db.php` and update the connection settings for your local environment.

### 6. Configure services

Set up your EtranPay and email credentials in their respective configuration files.

Do not upload private credentials to GitHub.

### 7. Open the website

```text
http://localhost/Lait%20de%20chamelle/
```

## Project Structure

```text
Lait de chamelle/
│
├── admin/          # Admin dashboard
├── assets/         # CSS, JavaScript and images
├── config/         # Configuration files
├── controllers/    # Application logic
├── includes/       # Shared files
├── models/         # Data-related files
├── pages/          # Website pages
├── index.php       # Homepage
└── README.md       # Project documentation
```

## Security

C.L.C. includes:

- Password hashing
- CSRF protection
- Secure session handling
- Role-based access
- Prepared database queries
- Input validation

## Project Purpose

The purpose of C.L.C. is to connect traditional camel milk production with modern technology.

Through this platform, the cooperative aims to improve product accessibility, simplify ordering and support the digital development of local commerce in Agadez.

## Location

**C.L.C. – Coopérative Lait de Chamelle**

Agadez, Niger 🇳🇪

---

<p align="center">
  **Fresh Camel Milk. Supporting Our Community.**
</p>
