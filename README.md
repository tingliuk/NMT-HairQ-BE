# NMT-HairQ-BE

## Barber Virtual Queue Management System

**HairQ** is a modern virtual queue and scheduling system designed for multi location barber business. This application is a dedicated web application designed exclusively for staff members and administrators. It allows the team to efficiently manage daily operations and appointments across multiple barber locations. It implements authorisation and permission controls to ensure that only authorised staff and admins can access their respective features.

---

## Key Features

### For Staff
- Secure login with staff access
- View personal daily schedule
- Mark clients as **arrived**, **no-show**, or **done**
- Block out time (e.g. lunch breaks)
- View client profiles and service history
- Add notes for future reference

### For Admin
- Admin login and dashboard
- Manage branch locations and staff profiles
- Assign and edit staff working hours
- Monitor real-time queue status by location
- Edit or cancel bookings
- Generate reports (busiest hours, staff performance, customer volume)
- Set service offerings and pricing
- Send announcements (e.g. public holiday closures)

---

## Tools Required

- [Laravel Herd](https://laravel.com/docs/12.x) (Windows/macOS)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- [TablePlus](https://docs.tableplus.com/) or your preferred DB GUI
- [VS Code](https://code.visualstudio.com/download)
- [MailPit](https://mailpit.axllent.org/docs/install/)

---

## Versions

To ensure consistency across all development environments, please use the following software versions:

- **PHP:** 8.4.x
- **Laravel Herd:** 12.17.x
- **Docker:** 25.0.x
- **MySQL:** latest
- **Node.js:** 20.18.x
- **Composer:** 2.8.x
- **Vs Code** 1.100.x

---

## Local Setup

### 1. Clone the Repo
```bash
    git clone https://github.com/NM-TAFE/NMT-HairQ-BE.git
    cd NMT-HairQ-BE
```

### 2. Set up .env
```bash
    cp .env.example .env
    php artisan key:generate
```
__Note:__ Add database details for **Docker** by referring to the database section in .env.example

### 3. Start MySQL
```bash
    docker-compose up -d
```

### 4. Connect to MySQL with TablePlus

### 5. Run default migrations
```bash
    php artisan migrate
```
