<p align="center">
  <img src=".github/images/icon.jpg" alt="ReferIO Icon" width="120" style="border-radius: 50%;" />
</p>

<h1 align="center">ReferIO</h1>

<p align="center">
  <strong>Employee Referral & Coupon Management Platform</strong><br/>
  <em>Gestiona referidos, beneficios y cupones de descuento con control de acceso jerárquico.</em>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Symfony-7.x-000000?style=flat&logo=symfony&logoColor=white" alt="Symfony 7" />
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat&logo=php&logoColor=white" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white" alt="MySQL 8" />
  <img src="https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat&logo=bootstrap&logoColor=white" alt="Bootstrap 5" />
  <img src="https://img.shields.io/badge/Docker-Ready-2496ED?style=flat&logo=docker&logoColor=white" alt="Docker" />
  <img src="https://img.shields.io/badge/PHPUnit-12-3F7C3F?style=flat&logo=phpunit&logoColor=white" alt="PHPUnit" />
</p>

<p align="center">
  <img src="https://img.shields.io/github/license/cruz/ReferIO?style=flat" alt="License" />
  <img src="https://img.shields.io/badge/status-MVP-blue?style=flat" alt="Status" />
  <img src="https://img.shields.io/badge/contributions-welcome-green?style=flat" alt="Contributions" />
</p>

---

<p align="center">
  <img src=".github/images/cover.jpg" alt="ReferIO Cover" width="100%" />
</p>

---

## About

**ReferIO** is a web platform for companies to manage an **employee referral program** with discounts and benefits. Employees, based on their **hierarchy level**, can issue coupons to potential customers they refer.

The system enforces that the discount granted never exceeds the limit allowed for the employee's role, tracks the full lifecycle of referrals (from registration to conversion) and coupons (issued → used/expired).

### Key Features

- Role-based authentication with hierarchy levels (Admin, Manager, Supervisor, Employee)
- Referral management with status tracking (`PENDING` → `CONTACTED` → `CONVERTED`)
- Benefit catalog with hierarchy-level restrictions
- Coupon issuance with automatic validation of discounts and permissions
- Coupon redemption and cancellation with audit trail
- Responsive UI with Bootstrap 5 sidebar layout

### Hierarchy Model

| Role | Level | Capabilities |
|------|-------|-------------|
| `ROLE_ADMIN` | 4 | Full access — manage organizations, employees, all coupons |
| `ROLE_MANAGER` | 3 | Manage benefits, cancel any coupon |
| `ROLE_SUPERVISOR` | 2 | Issue coupons within limits, manage referrals |
| `ROLE_EMPLOYEE` | 1 | Register referrals, issue coupons within limits |

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Symfony 7.x · PHP 8.3 |
| Architecture | MVC (Controller → Service → Doctrine Entity) |
| Database | MySQL 8.0 |
| ORM | Doctrine ORM + Migrations |
| Frontend | Bootstrap 5 (AssetMapper) + Twig |
| Auth | Symfony Security Bundle (form_login) |
| Authorization | Roles + Custom Voters |
| Testing | PHPUnit + WebTestCase + Fixtures + Faker |
| Infra | Docker Compose (Nginx + PHP-FPM + MySQL) |

---

## Quick Start

### Prerequisites

- [Docker](https://docs.docker.com/get-docker/) & Docker Compose
- Git

### Installation

```bash
# Clone the repository
git clone https://github.com/cruz/ReferIO.git
cd ReferIO

# Start containers
docker compose up -d

# Enter the PHP container
docker compose exec php bash

# Create database & run migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction

# Load sample data
php bin/console doctrine:fixtures:load --no-interaction

# Done! Open in your browser
```

### Access

| Service | URL | Description |
|---------|-----|-------------|
| Application | [http://localhost:8080](http://localhost:8080) | Main app |
| Adminer | [http://localhost:8081](http://localhost:8081) | Database UI |

### Test Credentials

All passwords: `password123`

| Email | Role | Level |
|-------|------|-------|
| `ana.martinez@referio.demo` | ROLE_ADMIN | 4 |
| `carlos.lopez@referio.demo` | ROLE_MANAGER | 3 |
| `maria.garcia@referio.demo` | ROLE_SUPERVISOR | 2 |
| `juan.perez@referio.demo` | ROLE_EMPLOYEE | 1 |

---

## Running Tests

```bash
# Inside the PHP container
php bin/phpunit

# Single test file
php bin/phpunit tests/Unit/Service/CouponServiceTest.php
```

---

## Architecture

```
Browser
  └─► Nginx (reverse proxy, port 8080)
        └─► PHP-FPM (Symfony)
              ├─► Controller    ← HTTP routes
              ├─► Service       ← Business logic
              ├─► Voter         ← Authorization
              ├─► Entity        ← Doctrine ORM
              └─► Repository    ← Database queries
                    └─► MySQL 8 (port 3306)
```

### Project Structure

```
src/
├── Controller/       → Thin controllers (HTTP entry points)
├── Entity/           → Doctrine entities (Organization, Employee, Benefit, Referral, Coupon)
├── Repository/       → Auto-generated database queries
├── Service/          → Business logic (CouponService, ReferralService, HierarchyPolicyService)
├── Security/Voter/   → Fine-grained authorization (BenefitVoter, CouponVoter, ReferralVoter)
├── Form/             → Symfony form types
├── DataFixtures/     → Test data with Faker
templates/            → Twig templates (Bootstrap 5)
tests/
├── Unit/             → Service tests
└── Functional/       → WebTestCase controller tests
```

---

## Business Rules

1. **Hierarchy enforcement** — An employee can only offer benefits where `minHierarchyLevelRequired ≤ employee.hierarchyLevel`
2. **Discount cap** — `discountValueApplied` never exceeds `benefit.maxValue`
3. **Single-use coupons** — Coupons can only be redeemed once (`ACTIVE` → `USED`)
4. **Cancellation restricted** — Only `ROLE_MANAGER` and `ROLE_ADMIN` can cancel coupons
5. **Automatic expiry** — Coupons expire after 30 days from issuance

---

## Project Status

- [x] Phase 0: Project setup & Docker
- [x] Phase 1: Entities & Doctrine
- [x] Phase 2: Authentication
- [x] Phase 3: Employee & Organization CRUD
- [x] Phase 4: Benefit CRUD
- [x] Phase 5: Referral management
- [x] Phase 6: Coupon issuance & validation
- [x] Phase 7: Voters & authorization
- [x] Phase 8: Dashboard & KPIs
- [x] Phase 9: Testing
- [x] Phase 10: UI polish
- [ ] Phase 11: Production deployment

---

## Contributing

Contributions are welcome! Please read the `ReferIO_SDD.md` for the full design document and `AGENTS.md` for development guidelines.

1. Fork the repository
2. Create your feature branch (`git checkout -b feat/amazing-feature`)
3. Commit your changes (`git commit -m 'feat: add amazing feature'`)
4. Push to the branch (`git push origin feat/amazing-feature`)
5. Open a Pull Request

---

## License

This project is proprietary. All rights reserved.

---

<p align="center">
  Built with <strong>Symfony 7</strong> · <strong>PHP 8.3</strong> · <strong>MySQL 8</strong> · <strong>Bootstrap 5</strong> · <strong>Docker</strong>
</p>
