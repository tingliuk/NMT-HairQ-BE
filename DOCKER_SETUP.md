# Docker Migration Guide

## Build and Start Services

```bash
docker-compose build php
docker-compose up -d
```

## Install Dependencies

```bash
# Install PHP dependencies
docker-compose exec php composer install
```

## Laravel Setup

```bash
# Generate application key
docker-compose exec php php artisan key:generate

# Run migrations with seeding
docker-compose exec php php artisan migrate --seed

# Clear and cache config
docker-compose exec php php artisan config:clear
docker-compose exec php php artisan cache:clear
docker-compose exec php php artisan config:cache
```

## Set Storage Permissions

```bash
# Set proper permissions for storage
docker-compose exec php chmod -R 775 storage bootstrap/cache
docker-compose exec php chown -R www-data:www-data storage bootstrap/cache
```

## Running Artisan Commands

```bash
# Run any artisan command
docker-compose exec php php artisan <command>
```

## Useful Commands

```bash
# Access PHP container shell
docker-compose exec php bash

# Access MySQL
docker-compose exec mysql mysql -u root -p
```

## Troubleshooting

### Database Connection Issues

Ensure your `.env` file has:

- `DB_HOST=mysql` (not `127.0.0.1` or `localhost`)
- `DB_PORT=3306`
- Database credentials match `MYSQL_DATABASE` and `MYSQL_ROOT_PASSWORD` in docker-compose.yml

### Port Conflicts

If port 80 is already in use, you can change it in docker-compose.yml:

```yaml
nginx:
    ports:
        - '8080:80' # Change 80 to 8080 or another port
```
