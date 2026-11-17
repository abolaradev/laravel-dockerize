# Docker Guide

This document explains how to configure, run, and manage the Laravel application using Docker.

The project provides two Docker Compose configurations:

- `compose.yaml`: Defines the main application services and deployment configuration.
- `compose.dev.yaml`: Adds development-specific configurations and tools.

## Prerequisites

Make sure the following tools are installed:

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) or Docker Engine.
- Docker Compose V2 (version 2.22.0 or later for Compose Watch).
- Bash shell.
- OpenSSL.
- Composer.

## Environment Configuration

Before starting the application, create the environment file from the provided example:

```bash
cp .env.docker.example .env
```

Review the `.env` file and configure the required application and Docker environment variables, including:

- Laravel application settings.
- Database connection details.
- Redis connection details.
- Service ports and host address.
- Meilisearch configuration.
- Other service-specific settings.

Generate a Laravel application encryption key:

```bash
php artisan key:generate
```

**Important:** Keep your `.env` file private and never commit it to version control. Make sure the example environment file remains available for other developers.

## Docker Secrets

This environment uses **Docker Secrets** to manage sensitive application and service credentials, such as database passwords, Redis passwords, and API keys.

Instead of passing sensitive values directly through environment variables, Docker Secrets mounts them as files inside the containers. This helps reduce the exposure of credentials through container environment inspection and keeps sensitive data separate from regular application configuration.

All secret files are stored in:

```text
docker/secrets/
```

### Generate Secret Files

The `docker/scripts/secret-generator.sh` script provides several options for creating and managing secret files:

| Option | Description |
|---|---|
| `--only-secret-file` / `-f` | Create secret files without generating random values. |
| `--secret-value` / `-v` | Specify a custom value for a secret file. |
| `--create-default-secret-files` / `-d` | Generate all predefined secret files at once. |
| `--help` / `-h` | Display available options and usage instructions. |

By default, the script generates secure random values using OpenSSL. Existing non-empty secret files are preserved.

To generate all predefined secret files in one step, run:

```bash
bash docker/scripts/secret-generator.sh -d
```

This creates the following files:

- `database_root_password.txt`
- `database_password.txt`
- `redis_default_password.txt`
- `redis_password.txt`
- `meilisearch_key.txt`

Each secret is generated and stored separately under `docker/secrets/`.

**Note:** The script requires Bash and OpenSSL. Never commit actual secret files to version control.

### Using Docker Secrets in Laravel

To access Docker Secrets from Laravel configuration files, this project provides a custom helper function named `docker_secret()`, located at:

```text
docker/helpers/helper.php
```

The helper reads the requested secret value from its corresponding mounted secret file.

#### 1. Register the Helper

Add the helper file to the `autoload.files` section of your Laravel project's `composer.json`:

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        },
        "files": [
            "docker/helpers/helper.php"
        ]
    }
}
```

Then regenerate Composer's autoloader:

```bash
composer dump-autoload
```

The helper function is now available throughout the Laravel application.

#### 2. Configure Laravel to Use Secrets

Replace the corresponding `env()` calls for sensitive values with `docker_secret()`.

**`config/database.php` — MySQL:**

```php
'mysql' => [
    'driver' => 'mysql',
    'url' => env('DB_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => docker_secret('database_password'),
],
```

**`config/database.php` — Redis:**

```php
'default' => [
    'url' => env('REDIS_URL'),
    'host' => env('REDIS_HOST', '127.0.0.1'),
    'username' => env('REDIS_USERNAME'),
    'password' => docker_secret('redis_password'),
],
```

**`config/scout.php` — Meilisearch:**

```php
'meilisearch' => [
    'host' => env('MEILISEARCH_HOST', 'http://localhost:7700'),
    'key' => docker_secret('meilisearch_key'),
],
```

#### 3. Secret Naming

Pass the corresponding secret name as the argument to `docker_secret()`.

**Important:** The argument must match the Docker Compose secret name and the corresponding secret file name without its `.txt` extension.

| Secret File | Helper Argument |
|---|---|
| `database_password.txt` | `database_password` |
| `redis_password.txt` | `redis_password` |
| `meilisearch_key.txt` | `meilisearch_key` |

This allows Laravel to retrieve sensitive values directly from Docker-mounted secret files instead of storing them in environment variables.

## Running the Application

The application supports two operating modes: **Deployment** and **Production**.

### Deployment Environment

To build and start the application together with development tools, run:

```bash
docker compose -f compose.yaml -f compose.dev.yaml up -d --build
```

This configuration includes the main application services and additional development tools such as phpMyAdmin, RedisInsight, and Mailpit.

Once the services are running, the Laravel application will be accessible at:

**http://127.0.0.1:8000**

### Production Environment

To build and start the production services, run:

```bash
docker compose up -d --build
```

This configuration starts the main application services without the development-specific tools.

## Frontend Development

To start the Vite development server, run the following command in the project directory:

```bash
npm run dev
```

Keep the Vite development server running while working on frontend assets.

## Docker Compose Watch

Docker Compose Watch automatically synchronizes selected application files and rebuilds services when configured dependency files change.

The project includes Watch configurations for the following services:

| Service | Behavior |
|---|---|
| `app` | Synchronizes application files and rebuilds when dependency files change. |
| `queue` | Synchronizes job classes and restarts the service. |
| `scheduler` | Synchronizes changes to `routes/console.php` and restarts the service. |

To start Watch for these services, run:

```bash
docker compose -f compose.yaml -f compose.dev.yaml up --watch app queue scheduler
```

Keep this command running in a terminal while developing.

## Monitoring Services

### Check Service Status

To see the status of all containers, run:

```bash
docker compose ps
```

### View Service Logs

To follow the logs of individual services, use:

**Application:**

```bash
docker compose logs -f app
```

**Queue Worker:**

```bash
docker compose -f compose.yaml -f compose.dev.yaml logs -f queue
```

**Scheduler:**

```bash
docker compose -f compose.yaml -f compose.dev.yaml logs -f scheduler
```

### View Exposed Ports

To display the ports exposed by the Docker services, run:

```bash
bash docker/scripts/ports.sh
```

## Database and Development Tools

The following tools are available in the Deployment environment:

| Service | Purpose | Default Address |
|---|---|---|
| phpMyAdmin | MySQL database management. | [http://127.0.0.1:8080](http://127.0.0.1:8080) |
| RedisInsight | Redis monitoring and management. | [http://127.0.0.1:5540](http://127.0.0.1:5540) |
| Mailpit | Email testing and inspection. | [http://127.0.0.1:8025](http://127.0.0.1:8025) |

Mailpit captures outgoing application emails for development and testing. Its SMTP service is available on the configured SMTP port.

The actual host ports are determined by the values in `.env`.

## Persistent Data

Docker named volumes are used to preserve application and service data independently of container lifecycles.

The main persistent volumes include:

| Volume | Purpose |
|---|---|
| `app_storage` | Persists Laravel application storage data. |
| `app_public` | Stores public application files in Production. |
| `database_data` | Persists MySQL database files. |
| `redis_data` | Persists Redis data. |
| `meilisearch_data` | Persists Meilisearch data. |

Development-specific services may also use their own named volumes.

**Important:** Removing or recreating containers does not normally remove named volumes. However, running `docker compose down -v` removes the project's named volumes and permanently deletes the data stored in them.

### Production Public Files

In Production, the `app_public` volume is shared between the application and Nginx:

- The application container mounts the volume with read-write access.
- Nginx mounts the same volume with read-only access.

When Docker creates a new empty named volume and mounts it over a non-empty directory in the application image, Docker copies the existing directory contents into the volume.

Therefore, make sure the final application image contains the required public files and compiled frontend assets before the volume is initialized.

**Important:** Existing named volumes retain their contents when containers are rebuilt or recreated. New files from a rebuilt application image are not automatically copied into an existing `app_public` volume.

Whenever deploying a new application version, synchronize the updated `public` directory and compiled assets into the existing volume using your deployment procedure.

## OPcache Configuration

The PHP OPcache configuration differs between the Deployment and Production environments.

### Deployment

The following settings are enabled in `docker/configs/php.ini`:

```ini
opcache.validate_timestamps=1
opcache.revalidate_freq=0
```

These settings allow PHP to detect file changes immediately without manually restarting PHP-FPM.

### Production

For Production, timestamp validation is disabled:

```ini
opcache.validate_timestamps=0
```

This improves performance by preventing PHP from checking file modification timestamps on every request.

**Important:** After deploying PHP code changes, restart PHP-FPM or reset OPcache to ensure the updated code is loaded.

## Password Rotation

You may need to change the credentials used by MySQL and Redis for security or maintenance purposes.

### 1. Generate New Secret Values

Use the secret generator script to create new secret files for the desired credentials:

```bash
bash docker/scripts/secret-generator.sh database_password redis_password
```

This generates new values for the specified secret files.

**Important:** Updating a secret file does not automatically change the password of the corresponding MySQL or Redis user.

The official MySQL image applies `MYSQL_PASSWORD_FILE` only during the initial database setup. Changing the secret file afterward does not update the password of an existing MySQL user.

Similarly, Redis stores user credentials in its ACL configuration, which must be explicitly updated and saved.

### 2. Apply the New Credentials

Dedicated password rotation scripts are mounted into their respective containers through Docker Compose volumes.

These scripts are mounted rather than copied into the Docker images so they can be maintained and updated independently without requiring an image rebuild. They also execute inside the containers, allowing them to access the mounted secret files and the local database or Redis instance.

**MySQL:**

```bash
docker compose exec database /usr/local/bin/rotate-mysql-password.sh
```

**Redis:**

```bash
docker compose exec redis /usr/local/bin/rotate-redis-password.sh
```

Each script reads the updated secret value and applies it to the corresponding user inside the service.

### 3. Recreate Services

After successfully rotating the passwords, recreate the services so that the containers are restarted with the updated secret files and application configuration.

**Deployment Environment:**

```bash
docker compose -f compose.yaml -f compose.dev.yaml up -d --force-recreate
```

**Production Environment:**

```bash
docker compose up -d --force-recreate
```

**Important:** Ensure that Laravel and any other dependent services use the updated credentials. Verify connectivity after completing the rotation.

## Stopping the Application

To stop and remove the containers and network, use the corresponding command for each environment.

**Deployment:**

```bash
docker compose -f compose.yaml -f compose.dev.yaml down
```

**Production:**

```bash
docker compose down
```

These commands preserve named volumes and their data.

To remove the named volumes as well, use `-v`:

```bash
docker compose down -v
```

**Warning:** This permanently deletes the data stored in the project's named volumes. Use it only when you intentionally want to remove persistent application data.

## Useful Docker Commands

| Command | Description |
|---|---|
| `docker compose ps` | Lists the project's containers and their status. |
| `docker compose logs -f` | Follows logs from all services. |
| `docker compose restart` | Restarts the services. |
| `docker compose stop` | Stops the services without removing containers. |
| `docker compose start` | Starts previously stopped containers. |
| `docker compose down` | Stops and removes containers and the project network. |
| `docker compose up -d --build` | Builds images and starts services in the background. |
| `docker compose exec app bash` | Opens a Bash shell inside the application container. |