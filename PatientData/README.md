# Patient Manager

Secure, multi-user patient data manager built with PHP, MySQL and Bootstrap. The system provides authentication, patient CRUD workflows, pagination, search, and privacy-aware UI components.

## Features

- Email/password authentication with remember-me cookies
- Patient registry (create, read, update, delete)
- Search, pagination, and per-user data isolation
- CSRF protection, prepared statements, and XSS-safe output
- Responsive UI built on Bootstrap 5 with custom styling

## Tech Stack

| Layer     | Technology                           |
|-----------|--------------------------------------|
| Frontend  | PHP templates, Bootstrap 5.3, Poppins font, Bootstrap Icons |
| Backend   | PHP 8+, mysqli, native sessions      |
| Database  | MySQL / MariaDB (`patient_records`)  |
| Hosting   | LAMP/XAMPP by default; Netlify (via PHP plugin) optional |

## Local Development

1. **Clone / copy** the project into your web root (e.g., `C:\xampp\htdocs\PatientData`).
2. **Create database** using `schema.sql` (run via phpMyAdmin or `mysql` CLI).
3. **Configure credentials** in `db.php` if your MySQL host/user/password differ.
4. **Start Apache + MySQL**, then visit `http://localhost/PatientData`.
5. Register a new user and start adding patients.

## Deploying to Netlify

> ⚠️ Netlify is a static/Jamstack platform. PHP is supported only through the experimental [Netlify PHP Runtime plugin](https://github.com/netlify-templates/netlify-php) which bundles PHP into Netlify Functions. Make sure you are comfortable with that beta workflow before relying on it for production.

### Prerequisites

- Netlify account
- GitHub/GitLab/Bitbucket repo for this project
- Netlify CLI (`npm install -g netlify-cli`)
- Enable the `@netlify/plugin-php` beta plugin in your Netlify site settings (Build & Deploy → Plugins)

### Steps

1. **Connect repo to Netlify** (New site → Import from Git).
2. **Build settings**
   - Build command: `echo "Patient Manager build"`
   - Publish directory: `.`
   - Environment variable `PHP_VERSION=8.1` (or your preferred version).
3. **`netlify.toml`** (already included) ensures:
   - Redirects route all requests through `index.php`.
   - `netlify dev` runs PHP’s built-in server locally.
   - PHP version set for the plugin runtime.
4. **Deploy**
   - `netlify deploy --build` (preview)
   - `netlify deploy --prod` (production)

### Troubleshooting Netlify Deployments

- Plugin not installed → go to Netlify dashboard, add `@netlify/plugin-php`.
- 500 errors → check Netlify function logs; ensure database credentials (host, user, password) are set as environment variables in Site Settings → Build & Deploy → Environment.
- Database access → Netlify can’t reach localhost. Use a hosted MySQL instance (e.g., PlanetScale, Neon, AWS RDS) and update `db.php` to read credentials from `$_ENV`.

## Alternative Hosting (Recommended)

Because this is a traditional PHP+MySQL application, the most straightforward deployment targets are:

- Shared hosting / cPanel
- VPS with Apache or Nginx + PHP-FPM
- Render, Railway, Fly.io, or DigitalOcean App Platform

These platforms provide native PHP runtimes without additional plugins.

## Project Structure

```
├── auth.php          # Authentication utilities
├── db.php            # Database connection + CSRF helpers
├── dashboard.php     # Patient list, pagination, search
├── create.php        # Add patient form + handler
├── edit.php          # Update patient
├── delete.php        # Delete confirmation
├── login.php         # Sign in
├── register.php      # Sign up
├── index.php         # Marketing/landing page
├── header.php        # Shared head + navbar + styles
├── footer.php        # Shared footer + cookie banner
├── schema.sql        # Database schema
├── netlify.toml      # Netlify build/dev configuration
└── README.md         # This guide
```

## Environment Variables

| Name           | Purpose                        |
|----------------|--------------------------------|
| `DB_HOST`      | MySQL host (default `127.0.0.1`) |
| `DB_USER`      | MySQL user (default `root`)    |
| `DB_PASS`      | MySQL password                 |
| `DB_NAME`      | Database name (`patient_records`) |
| `DB_PORT`      | MySQL port (default `3306`)    |

Update `db.php` to read from `getenv()` if you plan to use environment variables in production or Netlify.

## Security Checklist

- Always run over HTTPS in production.
- Keep PHP and dependencies updated.
- Use strong database credentials.
- Rotate remember-me tokens regularly.
- Backup your database.

## License

MIT — Feel free to adapt for your clinic or organisation. Please ensure you comply with local health-data regulations (HIPAA/GDPR/etc.).

