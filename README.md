# ReferIO — Employee Referral & Coupon Management Platform

Symfony 7 application for managing employee referrals, benefits, and coupons with hierarchical access control.

## Quick Start (Docker)

```bash
# 1. Clone and start containers
docker compose up -d

# 2. Enter PHP container
docker compose exec php bash

# 3. Create database and run migrations
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction

# 4. Load sample data
php bin/console doctrine:fixtures:load --no-interaction

# 5. Open in browser
# Application: http://localhost:8080
# Adminer:     http://localhost:8081
```

## Test Credentials

All passwords: `password123`

| Email | Role | Hierarchy Level |
|-------|------|-----------------|
| ana.martinez@referio.demo | ROLE_ADMIN | 4 |
| carlos.lopez@referio.demo | ROLE_MANAGER | 3 |
| maria.garcia@referio.demo | ROLE_SUPERVISOR | 2 |
| juan.perez@referio.demo | ROLE_EMPLOYEE | 1 |

## Running Tests

```bash
# Inside PHP container
php bin/phpunit
```

## Architecture

- **Entities**: Organization, Employee, Benefit, Referral, Coupon
- **Services**: HierarchyPolicyService, CouponService, ReferralService
- **Voters**: BenefitVoter (CAN_OFFER), CouponVoter (CAN_REDEEM, CAN_CANCEL), ReferralVoter (CAN_EDIT)

## Business Rules

- Employees can only issue coupons for benefits where `minHierarchyLevelRequired <= employee.hierarchyLevel`
- `discountValueApplied` never exceeds `benefit.maxValue`
- Coupons can only be redeemed once (ACTIVE → USED)
- Coupon cancellation restricted to ROLE_MANAGER/ROLE_ADMIN

## Services

| Service | Port | Description |
|---------|------|-------------|
| Nginx | 8080 | Web server |
| PHP-FPM | - | Application server |
| MySQL | 3306 | Database |
| Adminer | 8081 | Database UI |
