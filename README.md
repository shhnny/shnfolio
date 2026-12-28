# Shnfolio — Crystopia

A personal portfolio and project management system built with Laravel, Vue.js, and MySQL. Shnfolio showcases the portfolio owner's profile, expertise, and creative projects through a responsive public website, with a private dashboard for managing portfolio content.

## Features

### Public Portfolio

- Personal introduction and profile section.
- Project showcase with category filtering.
- Project details, cover images, and image galleries.
- Expertise and skill display.
- Technology stack showcase.
- GitHub contribution activity.
- Responsive layout with light and dark themes.

### Owner Dashboard

- Secure owner authentication.
- Dashboard overview with project and inquiry statistics.
- Create, view, update, and delete projects.
- Publish and unpublish projects.
- Manage project cover images and galleries.
- Manage expertise records and display order.

### Contact and Inbox

- Visitors can submit their name, email address, and message.
- Contact form validation and spam protection.
- Private owner inbox for submitted messages.
- Search and filter inquiries.
- Mark messages as read or unread.

## Technology Stack

| Category       | Technologies                                    |
| -------------- | ----------------------------------------------- |
| Backend        | PHP 8.4, Laravel 13                             |
| Frontend       | Vue 3, TypeScript                               |
| Integration    | Inertia.js                                      |
| Styling        | Tailwind CSS                                    |
| Database       | SQLite / MySQL                                  |
| Build Tool     | Vite Plus                                       |
| Authentication | Laravel Fortify                                 |
| File Storage   | Laravel Filesystem, Upstash Blob integration    |
| Testing        | PHPUnit, Laravel Testing, PHPStan, Laravel Pint |

## Requirements

Make sure the following are installed:

- PHP 8.4 or compatible Laravel-supported version
- Composer 2
- Node.js 22.18 or newer
- npm
- SQLite or MySQL
- Git

## Installation and Setup

### 1. Clone the repository

```bash
git clone https://github.com/shhnny/shnfolio.git
cd shnfolio
```

### 2. Install dependencies and initialize the application

```bash
composer setup
```

This project setup command:

- Installs Composer dependencies.
- Creates `.env` from `.env.example` if it does not exist.
- Generates the Laravel application key.
- Runs database migrations.
- Installs npm dependencies.
- Builds the frontend assets.

### 3. Configure the environment

Open `.env` and configure the application settings.

The default database configuration uses SQLite:

```env
DB_CONNECTION=sqlite
```

For MySQL, configure the following values instead:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shnfolio
DB_USERNAME=root
DB_PASSWORD=
```

Create the corresponding database in MySQL before running migrations.

For local image storage, use:

```env
PORTFOLIO_IMAGE_DISK=public
```

### 4. Configure the portfolio owner

Set the owner information in `.env`:

```env
PORTFOLIO_OWNER_NAME="Portfolio Owner"
PORTFOLIO_OWNER_EMAIL=owner@example.com
```

Create the owner account or set its password:

```bash
php artisan portfolio:set-password
```

The command requests a password and confirmation through hidden input. Passwords must contain at least 12 characters.

### 5. Seed the starter data

```bash
php artisan db:seed
```

The database seeder calls the portfolio and expertise seeders.

- The portfolio seeder adds four starter projects if the owner has no existing projects.
- The expertise seeder adds five starter expertise records if none exist.
- Existing project and expertise records are not overwritten.

**Note:** The starter project seeder uses the cover and gallery images included in the repository under `storage/app/public/projects`. With the default local image storage configuration, these assets are available after cloning the repository. The seeder checks that all referenced images exist before creating the starter projects.

```bash
php artisan db:seed --class=ExpertiseSeeder
```

### 6. Create the public storage link

```bash
php artisan storage:link
```

This allows locally stored public images to be served through Laravel.

### 7. Start the development server

```bash
composer dev
```

Open the local application at:

```text
http://localhost:8000
```

Sign in using the configured portfolio owner account to access the dashboard.

## Testing and Code Quality

Run the complete automated quality checks:

```bash
composer ci:check
```

This runs:

- Frontend linting and formatting checks.
- TypeScript type checking.
- Laravel Pint code style checks.
- PHPStan static analysis.
- Laravel automated tests.

To run the Laravel tests separately:

```bash
php artisan test
```

## Project Structure

```text
shnfolio/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Requests/
│   ├── Models/
│   └── Storage/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/
│   └── images/
├── resources/
│   ├── css/
│   ├── js/
│   │   ├── components/
│   │   └── pages/
│   └── views/
├── routes/
│   └── web.php
├── tests/
├── .env.example
├── composer.json
├── package.json
└── README.md
```

## Security and Configuration

- The owner dashboard is protected by authentication, email verification, and portfolio-owner authorization.
- Server-side validation is applied to project and contact submissions.
- Contact submissions include a honeypot field and rate limiting.
- Environment variables and sensitive credentials must remain in the local `.env` file or secure hosting environment.
- The `.env` file is excluded from version control.
- `.env.example` contains configuration templates and placeholders, not actual credentials.

## Project Links

- **GitHub Repository:** https://github.com/shhnny/shnfolio
- **Video Demonstration:** [Watch the project demonstration](https://drive.google.com/file/d/1PaEWd351uNltGmHjkB7NIw2ORdDALJqU/view?usp=sharing)
- **Live Website:** Not yet deployed.

## Author

**Crystal Sheen Abacajen**

IT 110 Final Project

Caraga State University
