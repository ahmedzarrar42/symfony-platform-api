# symfony-platform-api

> **Production-grade REST API Platform** built with **PHP 8.3 + Symfony 7**  
> MySQL · Redis · RabbitMQ · JWT Auth · PHPUnit · Docker

[![CI](https://github.com/ahmedzarrar42/symfony-platform-api/actions/workflows/ci.yml/badge.svg)](https://github.com/ahmedzarrar42/symfony-platform-api/actions)
[![PHP](https://img.shields.io/badge/PHP-8.3-blue)](https://php.net)
[![Symfony](https://img.shields.io/badge/Symfony-7.1-black)](https://symfony.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

---

## Overview

A fully production-ready e-commerce platform API demonstrating:

- **Clean Architecture** — Domain entities with business logic, service layer, DTOs, repositories
- **RESTful API Design** — Consistent JSON responses, proper HTTP status codes, pagination
- **Authentication** — JWT-based stateless auth via LexikJWTAuthenticationBundle
- **Async Processing** — RabbitMQ message queue for order events (notifications, invoices)
- **Caching** — Redis cache with TTL and cache invalidation strategies
- **Testing** — PHPUnit unit tests + functional API tests with 80%+ coverage
- **Docker** — Full development environment in one command

---

## Tech Stack

| Layer            | Technology                          |
|------------------|-------------------------------------|
| Language         | PHP 8.3 (readonly properties, enums, fibers) |
| Framework        | Symfony 7.1                         |
| Database         | MySQL 8.0 + Doctrine ORM            |
| Cache            | Redis 7 (PSR-6 CacheItemPool)       |
| Message Queue    | RabbitMQ 3 (Symfony Messenger)      |
| Authentication   | JWT (LexikJWTAuthenticationBundle)  |
| Testing          | PHPUnit 11 (Unit + Functional)      |
| Static Analysis  | PHPStan Level 8                     |
| Containerization | Docker + Docker Compose             |
| CI/CD            | GitHub Actions                      |

---

## Architecture

```
src/
├── Controller/          # HTTP layer — thin, delegates to Services
│   ├── AuthController.php
│   ├── ProductController.php
│   └── OrderController.php
├── Entity/              # Domain model — Doctrine ORM entities with business logic
│   ├── User.php
│   ├── Product.php
│   ├── Category.php
│   ├── Order.php        # State machine for order transitions
│   └── OrderItem.php
├── Service/             # Business logic layer
│   ├── AuthService.php
│   ├── ProductService.php   # Redis caching, soft delete
│   └── OrderService.php     # Transaction management, MQ dispatch
├── Repository/          # Data access layer
├── DTO/                 # Request/Response Data Transfer Objects
├── Message/             # Async message definitions
└── MessageHandler/      # Async message processors (RabbitMQ consumers)

tests/
├── Unit/                # Pure unit tests (no I/O, no framework)
│   ├── Entity/          # Domain logic tests (state machines, business rules)
│   └── Service/         # Service tests with mocked dependencies
└── Functional/          # Full HTTP request/response tests
    └── Controller/      # Endpoint tests with real DB
```

---

## API Endpoints

### Authentication
| Method | Endpoint              | Auth     | Description        |
|--------|-----------------------|----------|--------------------|
| POST   | `/api/v1/auth/register` | Public  | Register new user  |
| POST   | `/api/v1/auth/login`    | Public  | Get JWT token      |
| GET    | `/api/v1/auth/me`       | JWT     | Current user info  |

### Products
| Method | Endpoint                | Auth       | Description           |
|--------|-------------------------|------------|-----------------------|
| GET    | `/api/v1/products`      | Public     | List (paginated, filterable) |
| GET    | `/api/v1/products/{id}` | Public     | Get single product    |
| POST   | `/api/v1/products`      | ROLE_ADMIN | Create product        |
| PUT    | `/api/v1/products/{id}` | ROLE_ADMIN | Update product        |
| DELETE | `/api/v1/products/{id}` | ROLE_ADMIN | Soft-delete product   |

### Orders
| Method | Endpoint                       | Auth       | Description           |
|--------|--------------------------------|------------|-----------------------|
| GET    | `/api/v1/orders`               | JWT        | My orders (paginated) |
| GET    | `/api/v1/orders/{id}`          | JWT        | Get order details     |
| POST   | `/api/v1/orders`               | JWT        | Place new order       |
| PATCH  | `/api/v1/orders/{id}/status`   | ROLE_ADMIN | Update order status   |
| POST   | `/api/v1/orders/{id}/cancel`   | JWT        | Cancel own order      |

---

## Quick Start (Docker)

### Prerequisites
- Docker Desktop 4.x+
- Git

### 1. Clone & Start

```bash
git clone https://github.com/ahmedzarrar42/symfony-platform-api.git
cd symfony-platform-api

# Start all services (MySQL, Redis, RabbitMQ, App)
docker-compose up -d

# Check all containers are healthy
docker-compose ps
```

### 2. Generate JWT Keys

```bash
docker-compose exec app mkdir -p config/jwt
docker-compose exec app openssl genrsa -out config/jwt/private.pem 4096
docker-compose exec app openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem
```

### 3. Run Migrations & Load Fixtures

```bash
docker-compose exec app php bin/console doctrine:migrations:migrate --no-interaction
docker-compose exec app php bin/console doctrine:fixtures:load --no-interaction
```

### 4. Access the API

```
API:            http://localhost:8080/api/v1
RabbitMQ UI:    http://localhost:15672  (guest/guest)
MailHog:        http://localhost:8025
```

---

## Local Setup (Without Docker)

### Prerequisites

- PHP 8.3+ with extensions: `pdo_mysql`, `redis`, `mbstring`, `intl`, `bcmath`, `amqp`
- Composer 2.x
- MySQL 8.0
- Redis 7
- RabbitMQ 3 (optional — can use Doctrine transport fallback)

### Steps

```bash
# 1. Clone
git clone https://github.com/ahmedzarrar42/symfony-platform-api.git
cd symfony-platform-api

# 2. Install dependencies
composer install

# 3. Configure environment
cp .env .env.local
# Edit .env.local with your DB/Redis credentials

# 4. Generate JWT keys
mkdir -p config/jwt
openssl genrsa -out config/jwt/private.pem 4096
openssl rsa -pubout -in config/jwt/private.pem -out config/jwt/public.pem

# 5. Create database & run migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction

# 6. Load sample data
php bin/console doctrine:fixtures:load --no-interaction

# 7. Start development server
symfony server:start
# OR
php -S localhost:8080 -t public/

# 8. Start message queue worker (separate terminal)
php bin/console messenger:consume async -vv
```

---

## Running Tests

```bash
# All tests
php bin/phpunit

# Unit tests only (no DB required)
php bin/phpunit tests/Unit

# Functional tests (requires DB)
php bin/phpunit tests/Functional

# With coverage report
php bin/phpunit --coverage-html var/coverage

# Static analysis (PHPStan Level 8)
vendor/bin/phpstan analyse
```

---

## Key Design Decisions

### 1. Domain Logic in Entities
The `Order` entity contains its own state machine (`transitionTo`, `canTransitionTo`). This keeps business rules close to the data they protect, making them impossible to bypass from the service layer.

### 2. Redis Caching Strategy
`ProductService` caches paginated results and individual products with a 5-minute TTL. Cache is invalidated on any write (create/update/delete). In production, cache tags would provide more granular invalidation.

### 3. Async Order Processing
When an order is placed, a `OrderPlacedMessage` is dispatched to RabbitMQ. The `OrderPlacedHandler` processes it asynchronously — sending confirmation emails, generating invoices — without blocking the HTTP response.

### 4. Soft Deletion
Products are never hard-deleted. `delete()` sets `status = 'archived'`. This preserves data integrity for existing orders referencing those products.

### 5. Transactions in OrderService
`OrderService::create()` uses `beginTransaction/commit/rollback` to ensure stock is decreased and the order is saved atomically. If any product is out of stock, the entire transaction is rolled back.

---

## Testing Approach

- **Unit Tests** test pure domain logic with zero I/O — entities and services with mocked dependencies
- **Functional Tests** make real HTTP requests against a test database and assert responses
- **Data Providers** (`@DataProvider`) test state machine edge cases exhaustively
- **Mock Strategy** — concrete interfaces are mocked (Repository, Cache, Logger, MessageBus) to isolate the unit under test

---

## Related Projects

- [ecommerce-api](https://github.com/ahmedzarrar42/ecommerce-api) — Laravel 13 REST API
- [auth-microservice](https://github.com/ahmedzarrar42/auth-microservice) — JWT + 2FA + RBAC
- [laravel-microservices-starter](https://github.com/ahmedzarrar42/laravel-microservices-starter) — Microservices with RabbitMQ

---

## License

MIT
