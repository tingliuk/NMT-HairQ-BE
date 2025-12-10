# NMT-HairQ-BE

## Tools Required

- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [TablePlus](https://docs.tableplus.com/) or your preferred DB GUI
- [VS Code](https://code.visualstudio.com/download)
- [Firebase](https://console.firebase.google.com/)

---

## Versions

To ensure consistency across all development environments, please use the following software versions:

- **Docker:** 25.0.x (Required - all services run in Docker)
- **VS Code:** 1.100.x (Recommended)
- **Node.js:** 20.18.x

---

## Local Setup

### 1. Clone the Repo

```bash
    git clone https://github.com/tongjong/NMT-HairQ-BE.git
    cd NMT-HairQ-BE
```

### 2. Set up .env

```bash
    cp .env.example .env
    php artisan key:generate
```

**Note:** Add database details for **Docker** by referring to the database section in .env.example

### 3. Start MySQL

```bash
    docker-compose up -d
```

### 4. Connect to MySQL with TablePlus

### 5. Run default migrations

```bash
    php artisan migrate --seed
```

---

## Code Quality Tools

This project uses several tools to maintain code quality and consistency. Here's how to use them:

### JavaScript Code Quality

1. **ESLint** - For code linting

    ```bash
    # Check for issues
    npm run lint

    # Automatically fix issues
    npm run lint:fix
    ```

2. **Prettier** - For code formatting

    ```bash
    # Check formatting
    npm run format:check

    # Automatically format code
    npm run format
    ```

### PHP Code Quality

1. **PHP CS Fixer** - For PHP code formatting

    ```bash
    # Check formatting
    composer cs-check

    # Automatically fix formatting
    composer cs-fix
    ```

### VS Code Integration

Install these VS Code extensions:

- ESLint
- Prettier
- PHP CS Fixer

Recommended VS Code settings (add to `.vscode/settings.json`):

```json
{
    "editor.formatOnSave": true,
    "editor.codeActionsOnSave": {
        "source.fixAll.eslint": "explicit"
    },
    "prettier.requireConfig": true,
    "php-cs-fixer.executablePath": "${workspaceFolder}/vendor/bin/php-cs-fixer",
    "php-cs-fixer.onsave": true,
    "php-cs-fixer.rules": "@PSR2"
}
```

### CI/CD Pipeline

The project uses GitHub Actions to automatically run code quality checks and tests on:

- Every push to main, dev, and feature branches
- Every pull request to main and dev branches
