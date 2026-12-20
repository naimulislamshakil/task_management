# Task Manager

## 1. Project Overview

Task Manager is a Laravel 12 application for managing projects and their tasks. It provides a responsive Blade interface, MySQL-backed integrity rules, transaction-safe priority ordering, four task statuses, and accessible Board/List workflows.

This repository is prepared for a PHP/Laravel technical assessment. The application source, tests, installation guidance, and production deployment guidance are included; production deployment itself has not been performed.

## 2. Features

- Project creation, editing, listing, and safe deletion.
- Project-specific workspaces and an All Tasks workspace.
- Task creation, editing, deletion, descriptions, status changes, and details modal.
- Incomplete, Assigned, Paused, and Completed task statuses.
- Kanban Board and List views.
- Drag-and-drop and keyboard task ordering.
- Collision-safe project-wide priorities and optimistic order_version conflict handling.
- Global task search with bounded, read-only results.
- Responsive sidebar, top bar, mobile overlay, accessible menus, focus management, and CSRF-protected mutations.

## 3. Technology Stack

| Area | Technology |
|---|---|
| Backend | PHP ^8.3, Laravel ^12.0 |
| Database | MySQL 8.x, InnoDB, utf8mb4_unicode_ci |
| UI | Blade, Tailwind CSS v4, Vanilla JavaScript |
| Frontend build | Vite 7.3.8, Laravel Vite plugin |
| Interaction | SortableJS ^1.15.7 |
| Testing | PHPUnit 11 and MySQL integration tests |
| Code quality | Laravel Pint |

The lockfiles are authoritative for resolved package versions. Vite 7 requires Node.js ^20.19.0 or >=22.12.0; Node.js 22 LTS is the recommended production choice.

## 4. System Requirements

- PHP 8.3 or newer with Laravel and PHPUnit extensions.
- Composer 2.x.
- MySQL 8.x reachable at 127.0.0.1:3306.
- Node.js ^20.19.0 or >=22.12.0, plus npm.
- Nginx and PHP 8.3-FPM for the documented production deployment.
- Two isolated MySQL schemas and dedicated accounts for local development and testing:
  - Development: task_manager / task_manager
  - Testing: task_manager_test / task_manager_test

The application does not create databases or accounts during normal startup. Configure owner-approved accounts and credentials outside Git.

## 5. Local Installation

    git clone https://github.com/naimulislamshakil/task_management.git
    cd task_management
    composer install
    npm ci

Create local environment files from the tracked, secret-free templates:

    cp .env.example .env
    cp .env.testing.example .env.testing
    php artisan key:generate
    php artisan key:generate --env=testing

Set the existing development and testing database credentials in the ignored .env and .env.testing files. Never commit these files or paste their values into documentation.

## 6. MySQL Database Configuration

The approved schema uses InnoDB and utf8mb4_unicode_ci.

| Table | Columns and constraints |
|---|---|
| projects | id BIGINT UNSIGNED primary key, unique name, unsigned order_version default 0, timestamps |
| tasks | id BIGINT UNSIGNED primary key, required project_id, name, unsigned priority, nullable description, status, timestamps, unique (project_id, priority) |

The foreign key tasks.project_id references projects.id with ON DELETE RESTRICT. The composite task index supplies the leading project_id lookup; no redundant single-column project index is used.

For a new local installation, a DBA may provision isolated schemas and accounts with strong placeholders:

    CREATE DATABASE task_manager
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE DATABASE task_manager_test
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    CREATE USER 'task_manager'@'127.0.0.1'
        IDENTIFIED BY '<strong-development-password>';
    CREATE USER 'task_manager_test'@'127.0.0.1'
        IDENTIFIED BY '<strong-testing-password>';

    GRANT ALL PRIVILEGES ON task_manager.* TO 'task_manager'@'127.0.0.1';
    GRANT ALL PRIVILEGES ON task_manager_test.* TO 'task_manager_test'@'127.0.0.1';
    FLUSH PRIVILEGES;

Do not use these commands against an existing assessment environment without owner approval. Production should use separate runtime and migration accounts with only the privileges they require.

## 7. Environment Configuration

Development configuration uses the existing development account:

    APP_ENV=local
    APP_DEBUG=true
    APP_URL=http://localhost:8000

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=task_manager
    DB_USERNAME=task_manager
    DB_PASSWORD=<development-password>
    DB_CHARSET=utf8mb4
    DB_COLLATION=utf8mb4_unicode_ci

Testing configuration must use the separate testing schema and account:

    APP_ENV=testing
    APP_DEBUG=false
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=task_manager_test
    DB_USERNAME=task_manager_test
    DB_PASSWORD=<testing-password>
    DB_CHARSET=utf8mb4
    DB_COLLATION=utf8mb4_unicode_ci

The test DatabaseSafetyGuard rejects SQLite, the development schema, the development account, cached configuration, and unexpected MySQL identities. For this assessment, a weak/shared credential may exist in the local-only setup; its value is intentionally not documented. Production requires strong, unique, rotated credentials.

## 8. Database Migrations

Run migrations forward against the configured development database after verifying the connection:

    php artisan config:clear
    php artisan migrate:status
    php artisan migrate
    php artisan migrate:status

Optional local demo data:

    php artisan db:seed --class=DemoDataSeeder

Never run migrate:fresh, migrate:reset, or migrate:refresh against the development database. Tests use the isolated testing database and must never be pointed at SQLite or an administrator account.

## 9. Running the Application

Start the Laravel backend:

    php artisan serve

In a second terminal, build or watch frontend assets:

    npm run build
    npm run dev

Laravel's combined development script is also available:

    composer run dev

## 10. Application Usage

1. Create a project from Projects.
2. Open its workspace from the project navigation.
3. Create tasks from the workspace or a Kanban column, choosing a status and optional description.
4. Use Board for four status columns or List for the complete project priority sequence.
5. Drag a task card or use keyboard ordering controls. Filtered List views intentionally disable reordering.
6. Select a task title or card to open details, then edit its title, description, or status.
7. Use top-bar search to find tasks across projects; selecting a result opens its project workspace.

## 11. Automated Testing

The test suite requires MySQL and the isolated testing configuration:

    php artisan config:clear
    php artisan test
    vendor/bin/pint --test
    composer validate --strict
    composer check-platform-reqs
    composer audit --no-interaction
    npm audit --audit-level=high
    npm run build

The final verification passed 151 tests, 851 assertions, 0 failures, and 0 skipped against the isolated MySQL testing database. The available runtime was PHP 8.5.4. Composer's PHP 8.3 platform configuration passed, but no PHP 8.3 executable was available; actual PHP 8.3 execution is unverified.

## 12. Production Deployment

The following is a deployment guide, not a claim that deployment has been performed. It targets Ubuntu 24.04 LTS, Nginx, PHP 8.3-FPM, MySQL 8.x, Composer 2, Node.js 22 LTS, and Let's Encrypt.

### Server preparation

    sudo apt update
    sudo apt install -y nginx mysql-server ca-certificates curl unzip git \
        php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml \
        php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl

If PHP 8.3 packages are not available from the approved Ubuntu repositories, configure an approved PHP package source before installation. Do not replace the host runtime without an approved maintenance plan.

Install Composer 2 using the official installer:

    curl -fsSL https://getcomposer.org/installer | sudo php -- \
        --install-dir=/usr/local/bin --filename=composer
    composer --version

Install Node.js 22 LTS:

    curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
    sudo apt install -y nodejs
    node --version
    npm --version

### Dedicated deployment user

    sudo adduser --system --group --home /srv/task-manager task-manager
    sudo install -d -o task-manager -g www-data -m 0750 /srv/task-manager
    sudo install -d -o task-manager -g www-data -m 0750 /srv/task-manager/releases

Do not run the application as root.

### Application source installation

    sudo -u task-manager git clone \
        https://github.com/naimulislamshakil/task_management.git \
        /srv/task-manager/releases/<release-id>
    sudo ln -sfn /srv/task-manager/releases/<release-id> \
        /srv/task-manager/current
    cd /srv/task-manager/current

### MySQL database and accounts

Use a protected administrative session to create a production database and separate accounts. Replace every placeholder with a secret stored outside Git:

    CREATE DATABASE task_manager_prod
        CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

    CREATE USER 'task_manager_runtime'@'127.0.0.1'
        IDENTIFIED BY '<strong-runtime-password>';
    CREATE USER 'task_manager_migrator'@'127.0.0.1'
        IDENTIFIED BY '<strong-migration-password>';

    GRANT SELECT, INSERT, UPDATE, DELETE
        ON task_manager_prod.* TO 'task_manager_runtime'@'127.0.0.1';
    GRANT ALL PRIVILEGES
        ON task_manager_prod.* TO 'task_manager_migrator'@'127.0.0.1';
    FLUSH PRIVILEGES;

Never configure the application with the MySQL root account. Restrict database access to localhost or the private application network.

### Production environment

    sudo -u task-manager cp .env.example .env
    sudo -u task-manager chmod 640 .env
    sudoedit /srv/task-manager/current/.env

Set at minimum:

    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://<application-domain>

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=task_manager_prod
    DB_USERNAME=task_manager_runtime
    DB_PASSWORD=<strong-runtime-password>
    DB_CHARSET=utf8mb4
    DB_COLLATION=utf8mb4_unicode_ci

Generate APP_KEY only during the first installation:

    sudo -u task-manager php artisan key:generate --force

Never regenerate APP_KEY during a routine update; doing so invalidates encrypted data and sessions.

### Dependencies and frontend assets

    cd /srv/task-manager/current
    sudo -u task-manager composer install --no-dev --prefer-dist \
        --optimize-autoloader --no-interaction
    sudo -u task-manager npm ci
    sudo -u task-manager npm run build

### Ownership and permissions

    sudo chown -R task-manager:www-data /srv/task-manager/current
    sudo find /srv/task-manager/current -type d -exec chmod 755 {} \;
    sudo find /srv/task-manager/current -type f -exec chmod 644 {} \;
    sudo chmod 640 /srv/task-manager/current/.env
    sudo chmod -R 775 /srv/task-manager/current/storage \
        /srv/task-manager/current/bootstrap/cache

Do not use chmod 777.

### Production migrations

Run migrations with the protected migration account, not the runtime account. Inject its credentials through the deployment secret manager or a protected environment file; do not place the password in shell history. The following command assumes the deployment mechanism provides these variables only for the process:

    sudo -u task-manager env \
        DB_USERNAME="$TASK_MANAGER_MIGRATOR_USERNAME" \
        DB_PASSWORD="$TASK_MANAGER_MIGRATOR_PASSWORD" \
        php artisan migrate --force

After migration, configure the runtime account in .env, clear any temporary migration credentials, and verify that application requests use only the runtime account.

### PHP-FPM pool

Create /etc/php/8.3/fpm/pool.d/task-manager.conf:

    [task_manager]
    user = task-manager
    group = www-data
    listen = /run/php/php8.3-fpm-task_manager.sock
    listen.owner = www-data
    listen.group = www-data
    pm = dynamic
    pm.max_children = 20
    pm.start_servers = 2
    pm.min_spare_servers = 2
    pm.max_spare_servers = 5

Validate and restart PHP-FPM:

    sudo php-fpm8.3 -t
    sudo systemctl restart php8.3-fpm

### Nginx

Create /etc/nginx/sites-available/task-manager:

    server {
        listen 80;
        listen [::]:80;
        server_name <application-domain>;

        root /srv/task-manager/current/public;
        index index.php;

        location / {
            try_files $uri $uri/ /index.php?$query_string;
        }

        location ~ \.php$ {
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:/run/php/php8.3-fpm-task_manager.sock;
        }

        location ~ /\. {
            deny all;
        }
    }

Nginx must serve only Laravel's public directory. Enable and validate the site:

    sudo ln -sfn /etc/nginx/sites-available/task-manager \
        /etc/nginx/sites-enabled/task-manager
    sudo nginx -t
    sudo systemctl reload nginx

### External access protection

Authentication and user-level authorization are outside this assessment's scope. Put the application behind an approved SSO/identity-aware proxy, VPN, private network, or equivalent access control before exposing it beyond a trusted network. Do not treat project selection as authorization.

### Firewall and HTTPS

    sudo ufw default deny incoming
    sudo ufw default allow outgoing
    sudo ufw allow OpenSSH
    sudo ufw allow 'Nginx Full'
    sudo ufw enable

Install Let's Encrypt tooling and request a certificate:

    sudo apt install -y certbot python3-certbot-nginx
    sudo certbot --nginx -d <application-domain>
    sudo systemctl status certbot.timer

### Laravel production cache and verification

    cd /srv/task-manager/current
    sudo -u task-manager php artisan optimize:clear
    sudo -u task-manager php artisan config:cache
    sudo -u task-manager php artisan route:cache
    sudo -u task-manager php artisan view:cache
    curl --fail --silent --show-error https://<application-domain>/ > /dev/null
    sudo systemctl status nginx php8.3-fpm --no-pager

### Backups

Store database backup credentials in a root-owned file such as /etc/task-manager/mysql-backup.cnf with mode 600:

    [client]
    host=127.0.0.1
    user=task_manager_backup
    password=<strong-backup-password>

    sudo install -d -m 700 /var/backups/task-manager
    sudo mysqldump --defaults-extra-file=/etc/task-manager/mysql-backup.cnf \
        --single-transaction --routines --triggers task_manager_prod \
        | sudo gzip > /var/backups/task-manager/task_manager_$(date +%F).sql.gz
    sudo chmod 600 /var/backups/task-manager/*.sql.gz

Test restoration on a separate disposable database before relying on a backup.

### Application updates

For each update, prepare a new release directory, run composer install, npm ci, and npm run build, copy or link the protected .env, run approved migrations, rebuild Laravel caches, switch the current symlink atomically, and restart PHP-FPM if required. Keep the previous release until verification succeeds.

### Rollback

To roll back application code, point /srv/task-manager/current to the last verified release, rebuild caches, reload Nginx if needed, and restart PHP-FPM. Database rollback must use a tested migration rollback or a verified backup restore; never improvise destructive SQL against production.

## 13. Security Considerations

- Laravel web middleware and CSRF tokens protect mutations; live tokenless mutation probes returned HTTP 419.
- Blade output is escaped, search results use safe DOM text APIs, and validated fields are explicitly assigned.
- MySQL foreign keys, unique indexes, transactions, parent-row locks, and stale order_version checks protect task integrity.
- Keep .env, .env.testing, credentials, keys, dumps, logs, vendor, and node_modules outside version control and submission archives.
- Use APP_DEBUG=false, HTTPS, strong distinct credentials, a least-privilege runtime account, backups, and external access protection in production.
- Authentication and user-level authorization are intentionally absent from this assessment application.

## 14. Troubleshooting

### Database connection fails

Confirm MySQL is running, the configured host and port are reachable, the schema exists, and the account has the intended privileges. Run php artisan config:clear after changing environment values. Do not copy development credentials into .env.testing.

### Tests reject the database

Read the DatabaseSafetyGuard error. Tests require APP_ENV=testing, MySQL, task_manager_test, and the dedicated testing account. Do not bypass the guard or substitute SQLite.

### Frontend assets are missing

Use a Vite-compatible Node version, run npm ci, and run npm run build. Remove only generated local artifacts if a stale Vite hot file points the application to an unavailable development server.

### Nginx returns 404 or 502

Confirm that Nginx root points to /srv/task-manager/current/public, the PHP-FPM socket matches the pool configuration, sudo nginx -t passes, and php8.3-fpm is running.

## 15. Known Limitations

- Actual runtime verification used PHP 8.5.4. No PHP 8.3 executable was available, so PHP 8.3 execution remains unverified even though Composer requires ^8.3 and its platform check passed.
- Authentication and user-level authorization are outside the approved assessment scope.
- Production deployment, HTTPS issuance, backup restoration, and rollback have not been performed in this environment; the deployment section is procedural guidance.
- The development and testing MySQL accounts must be provisioned by the environment owner; credentials are never included in this repository.

## Author

- Maintainer: [naimulislamshakil](https://github.com/naimulislamshakil)
- Repository: [task_management](https://github.com/naimulislamshakil/task_management)
