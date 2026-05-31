# Network Service Monitoring System

> Internship Project — Pusat Teknologi Informasi dan Komunikasi, Mahkamah Konstitusi RI

A web-based network service monitoring system that automatically collects and tracks bandwidth and connectivity data across internal network services. Designed to provide real-time visibility into network performance within a government institution environment.

---

## Overview

The system accepts manual input of service coordinates and location data, then automatically scrapes and records network metrics — including bandwidth throughput, hostname details, and interface status — from internal network sources. Data is stored with timestamps to support historical analysis and performance tracking.

---

## Features

- **Automated Data Collection** — Scrapes network service metrics automatically after coordinate input, eliminating manual data entry
- **Bandwidth Monitoring** — Tracks real-time RX/TX throughput (kbps) per service interface
- **Service Tracking** — Records hostname, circuit ID, interface details, and pooler assignment per service node
- **Geolocation Support** — Stores latitude and longitude coordinates for each monitored service location
- **Secure Access** — Built-in authentication with Two-Factor Authentication (2FA) support
- **API Token Management** — Personal access token system for secure API-based data retrieval

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend Framework | Laravel |
| Database | PostgreSQL |
| Authentication | Laravel Sanctum + 2FA |
| Frontend | Blade, Tailwind CSS |

---

## Database Schema

### `service_monitoring`
Stores scraped network service data per collection cycle:

| Field | Type | Description |
|---|---|---|
| `service_id` | string (unique) | Unique service identifier |
| `sid_id` | string | SID reference |
| `customer_name` | string | Service owner/customer |
| `circuit_id` | string | Network circuit identifier |
| `rx_hostname` / `tx_hostname` | string | Receive/transmit hostname |
| `rx_kbps` / `tx_kbps` | decimal | Bandwidth throughput in kbps |
| `rx_interface` / `tx_interface` | string | Network interface identifiers |
| `item_pooler` | integer | Pooler assignment |
| `latitude` / `longitude` | decimal | Geographic coordinates |
| `scraped_at` | timestamp | Collection timestamp |

---

## Installation

### Requirements
- PHP >= 8.0
- Composer
- PostgreSQL
- Laravel 10.x

### Steps

```bash
# 1. Clone the repository
git clone https://github.com/agilahmad/peta.git
cd peta

# 2. Install dependencies
composer install
npm install

# 3. Copy environment file
cp .env.example .env

# 4. Generate application key
php artisan key:generate

# 5. Run migrations
php artisan migrate

# 6. Build assets
npm run build

# 7. Start the server
php artisan serve
```

---

## Usage

1. Log in with your credentials (2FA required)
2. Input service coordinates and location data
3. The system automatically scrapes and records network metrics
4. View real-time bandwidth and connectivity status per service node

---

## Security

- Two-Factor Authentication (2FA) enforced for all users
- API access secured via personal access tokens (Laravel Sanctum)
- Internal network sources — not publicly accessible

---

## Project Background

Developed during an internship at **Pusat Teknologi Informasi dan Komunikasi, Mahkamah Konstitusi Republik Indonesia** as part of the MagangHub Kemnaker program. The system addresses the need for automated, centralised monitoring of internal network services across the institution.

> **Note:** The data sources for this system are accessible only within the Mahkamah Konstitusi internal network.
