# Shnfolio – Project Instructions

## 1. Project Overview

Shnfolio is a personal portfolio website developed as an IT 110 final project. It showcases the portfolio owner's background, skills, projects, and professional information.

The project is being developed as a full-stack web application using Laravel, Vue, Inertia, and MySQL.

The goal is to build a clean, responsive, maintainable, and professional portfolio with secure owner-only project management.

When implementing features, prioritize simplicity, usability, maintainability, security, and consistency with the existing architecture.

## 2. Technology Stack

Current project technologies:

- Backend: Laravel 13
- Language: PHP 8.4
- Frontend: Vue 3
- Frontend language: TypeScript
- Application bridge: Inertia.js 3
- Styling: Tailwind CSS
- Database: MySQL (local development through XAMPP)
- Build tool: Vite
- Authentication: Laravel Fortify
- Testing: Pest
- Code formatting: Laravel Pint
- Static analysis: PHPStan with Larastan
- Version control: Git and GitHub
- CI: GitHub Actions

Always inspect the existing dependencies and configuration before introducing new packages or changing the stack.

## 3. Development Environment

Project directory:

`C:\Users\User\Documents\shnfolio`

GitHub repository:

`https://github.com/shhnny/shnfolio`

Main branch: `main`

Local development:

- Laravel application: `http://localhost:8000`
- Vite development server: `http://localhost:5173`
- Local database: MySQL through XAMPP/phpMyAdmin.
- Database name: `shnfolio`.

Important: `localhost:5173` is the Vite development server, not the actual Laravel application. Use `http://localhost:8000` to access the application.

The local `.env` file contains private configuration. Never expose, copy, or commit its contents.

## 4. Project Structure and Architecture

Follow Laravel's established directory structure.

Important directories:

- `app/` – Application logic, models, controllers, commands, and other backend classes.
- `config/` – Application configuration.
- `database/migrations/` – Database schema changes.
- `database/seeders/` – Database seeders.
- `resources/js/` – Vue components, pages, layouts, and frontend logic.
- `resources/css/` – Application styles.
- `routes/` – Application routes.
- `tests/` – Automated tests.
- `storage/app/public/` – Publicly stored uploaded files.
- `.github/workflows/` – GitHub Actions workflows.

Use the existing Inertia architecture when connecting Laravel backend functionality to Vue pages.

Avoid unnecessary architectural changes or duplicating existing functionality.

## 5. Portfolio Owner Configuration

The portfolio owner is configured through environment variables rather than hard-coded personal information.

Configuration file:

`config/portfolio.php`

Configuration keys:

- `portfolio.owner.name`
- `portfolio.owner.email`

Environment variables:

- `PORTFOLIO_OWNER_NAME`
- `PORTFOLIO_OWNER_EMAIL`

The `.env.example` file must contain safe placeholder values only.

Never put actual owner credentials, passwords, or private environment values in source code or documentation.

When accessing owner configuration, use Laravel's `config()` helper instead of directly calling `env()` outside configuration files.

## 6. Portfolio Owner Password Command

The project includes a custom Artisan command:

`php artisan portfolio:set-password`

Implementation:

`app/Console/Commands/SetPortfolioOwnerPassword.php`

Current behavior:

1. Reads the configured owner name and email.
2. Validates that the owner name is not empty.
3. Validates the owner email address.
4. Finds the existing user by email or prepares a new user.
5. Updates the configured owner name.
6. Requests a password through hidden terminal input.
7. Requires a minimum password length of 12 characters.
8. Requests password confirmation.
9. Updates the password through the User model's hashed password cast.
10. Sets the email verification timestamp when it is not already set.
11. Saves the owner account.

The command returns an appropriate success or failure exit code.

Important precautions:

- Running this command updates the configured owner's password, even when the account already exists.
- Do not run it automatically during deployment, testing, or routine development.
- Do not expose passwords
