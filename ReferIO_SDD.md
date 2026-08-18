# ReferIO — Software Design Document (SDD)
### Sistema de Gestión de Referidos y Cupones de Descuento
Versión 1.0 · MVP · Stack: Symfony 7 (PHP 8.3) · MySQL 8 · Docker · Bootstrap 5

---

## 0. Cómo usar este documento (instrucciones para el agente OpenCode)

Este documento es la **fuente de verdad** para construir el MVP de ReferIO de forma autónoma. Debe seguirse en el orden de las **Fases** descritas en la Sección 16. Cada fase tiene:
- Objetivo
- Tareas concretas (checklist)
- Criterios de aceptación (Definition of Done)

Reglas generales para el agente:
1. No avanzar a la siguiente fase sin cumplir el Definition of Done de la fase actual.
2. Todo el código va con **strict_types**, tipado en PHP (property types, return types).
3. Toda entidad, controlador y servicio nuevo debe tener al menos un test asociado antes de cerrarse la fase correspondiente (Fase 9 se dedica a testing, pero no bloquea escribir tests desde antes).
4. Commits pequeños y descriptivos por tarea (Conventional Commits: `feat:`, `fix:`, `test:`, `chore:`, `docs:`).
5. Nada de lógica de negocio en controladores: controladores delgados, servicios con la lógica, entidades con invariantes propias.
6. Toda credencial sensible va en `.env.local` / variables de entorno de Docker, nunca hardcodeada.

---

## 1. Resumen Ejecutivo

**ReferIO** es una plataforma web para que empresas gestionen un programa de referidos con descuentos y beneficios. Los empleados, según su **nivel jerárquico**, pueden ofrecer/emitir cupones de descuento a clientes potenciales que ellos mismos refieren. El sistema controla qué tan grande puede ser el descuento otorgado según el rol del empleado, registra el ciclo de vida del referido (desde el registro hasta la conversión) y el ciclo de vida del cupón (emitido → usado/expirado).

## 2. Objetivos y Alcance del MVP

**Incluido en el MVP:**
- Autenticación de empleados (login/logout) con roles jerárquicos.
- Gestión de Organizaciones (multi-tenant simple: una empresa por instancia o varias organizaciones dentro de la misma DB).
- Gestión de Empleados y su jerarquía (Admin, Manager, Supervisor, Employee).
- Catálogo de Beneficios/Descuentos (creado por Admin/Manager) con límites máximos por nivel jerárquico.
- Registro de Referidos (potenciales clientes) por parte de un empleado.
- Emisión de Cupones a partir de un referido, validando que el descuento solicitado no exceda el límite permitido para el rol del empleado.
- Validación/canje de cupones (marcar como usado).
- Dashboard básico por rol (KPIs simples: referidos, cupones emitidos, cupones canjeados).
- UI responsive con Bootstrap 5.
- Despliegue reproducible con Docker Compose.

**Fuera de alcance del MVP** (documentar como backlog futuro):
- Notificaciones por email/SMS automatizadas.
- Integración con pasarelas de pago.
- Reportería avanzada / exportables.
- API pública versionada para terceros.
- Multi-idioma.

## 3. Stack Tecnológico

| Capa | Tecnología |
|---|---|
| Framework | Symfony 7.x (LTS más reciente disponible), PHP 8.3 |
| Arquitectura | MVC (Symfony Controllers + Twig Views + Doctrine ORM Models) |
| Base de datos | MySQL 8.0 |
| ORM | Doctrine ORM + Doctrine Migrations |
| Frontend/CSS | Bootstrap 5 (vía Webpack Encore o Asset Mapper) |
| Plantillas | Twig |
| Autenticación | Symfony Security Bundle (form_login) |
| Autorización | Roles + Voters personalizados |
| Testing | PHPUnit + Symfony WebTestCase + Doctrine Fixtures + Faker |
| Contenerización | Docker + Docker Compose |
| Servidor Web | Nginx + PHP-FPM |
| Gestión de dependencias | Composer |
| Calidad de código (opcional recomendado) | PHP-CS-Fixer, PHPStan (nivel 6+) |

---

## 4. Arquitectura del Sistema

```
                      ┌─────────────────────────────┐
                      │           Browser            │
                      │   (Bootstrap 5 + Twig views) │
                      └───────────────┬──────────────┘
                                      │ HTTP
                      ┌───────────────▼──────────────┐
                      │      Nginx (reverse proxy)    │
                      └───────────────┬──────────────┘
                                      │ FastCGI
                      ┌───────────────▼──────────────┐
                      │        PHP-FPM (Symfony)      │
                      │  ┌──────────────────────────┐ │
                      │  │ Controller (Route/Http)  │ │
                      │  ├──────────────────────────┤ │
                      │  │ Service Layer (Business  │ │
                      │  │ logic: CouponService,    │ │
                      │  │ ReferralService, etc.)   │ │
                      │  ├──────────────────────────┤ │
                      │  │ Security Voters          │ │
                      │  ├──────────────────────────┤ │
                      │  │ Doctrine Entities (Model)│ │
                      │  └──────────────────────────┘ │
                      └───────────────┬──────────────┘
                                      │ Doctrine DBAL
                      ┌───────────────▼──────────────┐
                      │         MySQL 8 (data)        │
                      └────────────────────────────────┘
```

**Patrón MVC en Symfony:**
- **Model** → Entidades Doctrine (`src/Entity/*`) + Repositorios (`src/Repository/*`).
- **View** → Plantillas Twig (`templates/*`) con Bootstrap 5.
- **Controller** → `src/Controller/*`, delgados, delegan a servicios (`src/Service/*`).

---

## 5. Modelo de Dominio

### 5.1 Entidades principales

**Organization**
- `id` (uuid/int)
- `name` (string)
- `taxId` (string, nullable)
- `active` (bool, default true)
- `createdAt` (datetime_immutable)
- Relación: `OneToMany` → `Employee`, `Benefit`

**Employee** *(implementa `UserInterface` y `PasswordAuthenticatedUserInterface`)*
- `id`
- `email` (string, unique)
- `password` (string, hasheado)
- `firstName`, `lastName`
- `roles` (json — roles Symfony: `ROLE_ADMIN`, `ROLE_MANAGER`, `ROLE_SUPERVISOR`, `ROLE_EMPLOYEE`)
- `hierarchyLevel` (int — 1=Employee, 2=Supervisor, 3=Manager, 4=Admin; ver §7)
- `organization` (`ManyToOne` → Organization)
- `active` (bool)
- `createdAt`

**Benefit** *(catálogo de beneficios/descuentos disponibles)*
- `id`
- `organization` (`ManyToOne`)
- `name` (string)
- `description` (text)
- `type` (enum: `PERCENTAGE` | `FIXED_AMOUNT`)
- `value` (decimal — porcentaje o monto)
- `maxValue` (decimal — tope absoluto permitido para este beneficio)
- `minHierarchyLevelRequired` (int — nivel mínimo requerido para poder ofrecerlo)
- `validFrom`, `validTo` (datetime, nullable = sin vencimiento)
- `active` (bool)

**Referral** *(referido / cliente potencial)*
- `id`
- `referredBy` (`ManyToOne` → Employee)
- `organization` (`ManyToOne`)
- `customerName` (string)
- `customerEmail` (string)
- `customerPhone` (string, nullable)
- `status` (enum: `PENDING` | `CONTACTED` | `CONVERTED` | `EXPIRED` | `REJECTED`)
- `notes` (text, nullable)
- `createdAt`, `updatedAt`

**Coupon** *(cupón emitido a partir de un referido + un beneficio)*
- `id`
- `code` (string, unique — generado, ej. `RFIO-XXXXXXXX`)
- `referral` (`ManyToOne` → Referral)
- `benefit` (`ManyToOne` → Benefit)
- `issuedBy` (`ManyToOne` → Employee)
- `discountValueApplied` (decimal — valor efectivo otorgado, ≤ benefit.maxValue y dentro del límite del empleado)
- `status` (enum: `ACTIVE` | `USED` | `EXPIRED` | `CANCELLED`)
- `issuedAt`
- `expiresAt`
- `usedAt` (nullable)
- `redeemedBy` (string, nullable — quién lo canjeó, ej. nombre de cajero/empleado que valida)

### 5.2 Relaciones (resumen)

```
Organization 1───N Employee
Organization 1───N Benefit
Employee     1───N Referral   (referredBy)
Employee     1───N Coupon     (issuedBy)
Referral     1───N Coupon
Benefit      1───N Coupon
```

### 5.3 Diagrama Entidad-Relación (Mermaid)

```mermaid
erDiagram
    ORGANIZATION ||--o{ EMPLOYEE : tiene
    ORGANIZATION ||--o{ BENEFIT : ofrece
    EMPLOYEE ||--o{ REFERRAL : registra
    EMPLOYEE ||--o{ COUPON : emite
    REFERRAL ||--o{ COUPON : genera
    BENEFIT ||--o{ COUPON : aplica

    ORGANIZATION {
        int id PK
        string name
        string taxId
        bool active
    }
    EMPLOYEE {
        int id PK
        string email
        string password
        json roles
        int hierarchyLevel
        int organization_id FK
        bool active
    }
    BENEFIT {
        int id PK
        int organization_id FK
        string name
        string type
        decimal value
        decimal maxValue
        int minHierarchyLevelRequired
        bool active
    }
    REFERRAL {
        int id PK
        int referredBy_id FK
        int organization_id FK
        string customerName
        string customerEmail
        string status
    }
    COUPON {
        int id PK
        string code
        int referral_id FK
        int benefit_id FK
        int issuedBy_id FK
        decimal discountValueApplied
        string status
        datetime expiresAt
    }
```

---

## 6. Jerarquía de Roles y Reglas de Negocio

### 6.1 Niveles jerárquicos

| Nivel | Rol Symfony | Descripción | Límite típico de descuento (configurable) |
|---|---|---|---|
| 1 | `ROLE_EMPLOYEE` | Empleado base | Hasta el `maxValue` que el Benefit permita para nivel 1 |
| 2 | `ROLE_SUPERVISOR` | Supervisor de equipo | Puede ofrecer beneficios que requieran nivel ≤ 2 |
| 3 | `ROLE_MANAGER` | Gerente | Puede ofrecer beneficios que requieran nivel ≤ 3, y crear/editar el catálogo de Benefits |
| 4 | `ROLE_ADMIN` | Administrador de la organización | Acceso total: gestiona empleados, organización, catálogo, y puede anular cupones |

**Regla central del negocio (invariante):**
> Un `Employee` solo puede emitir un `Coupon` a partir de un `Benefit` cuyo `minHierarchyLevelRequired` sea **menor o igual** a su `hierarchyLevel`. Además, `discountValueApplied` nunca puede superar `benefit.maxValue`.

Esta regla se implementa en:
1. Un **Voter** (`BenefitVoter`) que responde a `CAN_OFFER` sobre una entidad `Benefit`.
2. Un **Service** (`CouponService::issueCoupon()`) que valida la regla de negocio antes de persistir, independientemente del voter (defensa en profundidad).

### 6.2 Máquina de estados

**Referral:** `PENDING → CONTACTED → (CONVERTED | REJECTED | EXPIRED)`

**Coupon:** `ACTIVE → (USED | EXPIRED | CANCELLED)`
- Solo se puede pasar a `USED` desde `ACTIVE` y antes de `expiresAt`.
- `CANCELLED` solo lo puede ejecutar `ROLE_ADMIN` o `ROLE_MANAGER`.

---

## 7. Casos de Uso (Historias de Usuario)

| ID | Historia | Rol |
|---|---|---|
| HU-01 | Como Admin, quiero crear/editar empleados y asignarles nivel jerárquico | Admin |
| HU-02 | Como Admin/Manager, quiero crear beneficios/descuentos con un nivel mínimo requerido | Admin, Manager |
| HU-03 | Como Employee, quiero registrar un nuevo referido (cliente potencial) | Todos |
| HU-04 | Como Employee, quiero emitir un cupón para un referido eligiendo un beneficio disponible para mi nivel | Todos |
| HU-05 | Como Employee, el sistema debe impedirme emitir un cupón fuera de mi límite jerárquico | Todos |
| HU-06 | Como cualquier empleado autorizado, quiero validar/canjear un cupón por su código | Todos (con permiso de canje) |
| HU-07 | Como Admin/Manager, quiero cancelar un cupón emitido por error | Admin, Manager |
| HU-08 | Como usuario autenticado, quiero ver un dashboard con mis referidos y cupones | Todos |
| HU-09 | Como Admin, quiero ver métricas globales de la organización | Admin |
| HU-10 | Como usuario, quiero iniciar/cerrar sesión de forma segura | Todos |

---

## 8. Diseño de Rutas y Controladores

| Ruta | Método | Controlador | Rol mínimo |
|---|---|---|---|
| `/login` | GET/POST | `SecurityController::login` | Público |
| `/logout` | GET | (manejado por Symfony Security) | — |
| `/dashboard` | GET | `DashboardController::index` | `ROLE_EMPLOYEE` |
| `/organizations` | GET/POST | `OrganizationController` | `ROLE_ADMIN` |
| `/employees` | GET/POST/PUT/DELETE | `EmployeeController` | `ROLE_ADMIN` |
| `/benefits` | GET/POST/PUT/DELETE | `BenefitController` | `ROLE_MANAGER` (lectura: todos) |
| `/referrals` | GET/POST | `ReferralController` | `ROLE_EMPLOYEE` |
| `/referrals/{id}` | GET/PUT | `ReferralController::show/update` | `ROLE_EMPLOYEE` (solo propios, salvo Admin/Manager) |
| `/coupons/new/{referralId}` | GET/POST | `CouponController::new` | `ROLE_EMPLOYEE` |
| `/coupons/{id}` | GET | `CouponController::show` | `ROLE_EMPLOYEE` |
| `/coupons/validate` | GET/POST | `CouponController::validateForm` | `ROLE_EMPLOYEE` |
| `/coupons/{id}/redeem` | POST | `CouponController::redeem` | `ROLE_EMPLOYEE` |
| `/coupons/{id}/cancel` | POST | `CouponController::cancel` | `ROLE_MANAGER` |

**Servicios clave (`src/Service`):**
- `CouponService`: `issueCoupon()`, `redeemCoupon()`, `cancelCoupon()`, `generateUniqueCode()`.
- `ReferralService`: `createReferral()`, `changeStatus()`.
- `HierarchyPolicyService`: `canEmployeeOfferBenefit(Employee $e, Benefit $b): bool`.

**Voters (`src/Security/Voter`):**
- `BenefitVoter` → atributo `CAN_OFFER`.
- `CouponVoter` → atributos `CAN_CANCEL`, `CAN_REDEEM`.
- `ReferralVoter` → atributo `CAN_EDIT` (dueño o superior jerárquico).

---

## 9. Estructura de Carpetas del Proyecto

```
referio/
├── docker/
│   ├── nginx/
│   │   └── default.conf
│   └── php/
│       ├── Dockerfile
│       └── php.ini
├── docker-compose.yml
├── .env
├── .env.docker
├── composer.json
├── symfony.lock
├── src/
│   ├── Controller/
│   │   ├── SecurityController.php
│   │   ├── DashboardController.php
│   │   ├── OrganizationController.php
│   │   ├── EmployeeController.php
│   │   ├── BenefitController.php
│   │   ├── ReferralController.php
│   │   └── CouponController.php
│   ├── Entity/
│   │   ├── Organization.php
│   │   ├── Employee.php
│   │   ├── Benefit.php
│   │   ├── Referral.php
│   │   └── Coupon.php
│   ├── Repository/
│   │   └── (auto-generado por `make:entity`)
│   ├── Service/
│   │   ├── CouponService.php
│   │   ├── ReferralService.php
│   │   └── HierarchyPolicyService.php
│   ├── Security/
│   │   └── Voter/
│   │       ├── BenefitVoter.php
│   │       ├── CouponVoter.php
│   │       └── ReferralVoter.php
│   ├── Form/
│   │   ├── EmployeeType.php
│   │   ├── BenefitType.php
│   │   ├── ReferralType.php
│   │   └── CouponType.php
│   └── DataFixtures/
│       └── AppFixtures.php
├── templates/
│   ├── base.html.twig
│   ├── security/login.html.twig
│   ├── dashboard/index.html.twig
│   ├── organization/*.html.twig
│   ├── employee/*.html.twig
│   ├── benefit/*.html.twig
│   ├── referral/*.html.twig
│   └── coupon/*.html.twig
├── assets/
│   └── styles/app.scss  (o uso de Bootstrap vía CDN/AssetMapper)
├── migrations/
├── tests/
│   ├── Unit/
│   │   ├── Service/CouponServiceTest.php
│   │   └── Service/HierarchyPolicyServiceTest.php
│   └── Functional/
│       ├── CouponControllerTest.php
│       ├── ReferralControllerTest.php
│       └── SecurityControllerTest.php
└── README.md
```

---

## 10. Instalación y Configuración del Entorno

> Nota para el agente: ejecutar estos comandos dentro del contenedor PHP-FPM una vez levantado Docker (ver §11), o localmente si PHP 8.3 + Composer están disponibles, para luego contenerizar.

### 10.1 Creación del proyecto

```bash
composer create-project symfony/skeleton:"7.*" referio
cd referio
composer require webapp
```

### 10.2 Paquetes adicionales requeridos

```bash
# ORM y migraciones
composer require symfony/orm-pack
composer require --dev symfony/maker-bundle
composer require --dev doctrine/doctrine-fixtures-bundle

# Seguridad
composer require symfony/security-bundle

# Formularios y validación
composer require symfony/form
composer require symfony/validator
composer require symfony/twig-bundle

# Testing
composer require --dev symfony/test-pack
composer require --dev fakerphp/faker

# Calidad de código (recomendado)
composer require --dev friendsofphp/php-cs-fixer
composer require --dev phpstan/phpstan

# Frontend (Bootstrap 5)
composer require symfony/asset-mapper
php bin/console importmap:require bootstrap
```

### 10.3 Configuración de la base de datos (`.env`)

```
DATABASE_URL="mysql://referio_user:referio_pass@database:3306/referio_db?serverVersion=8.0"
```

### 10.4 Comandos de arranque del dominio

```bash
php bin/console make:entity Organization
php bin/console make:entity Employee
php bin/console make:entity Benefit
php bin/console make:entity Referral
php bin/console make:entity Coupon

php bin/console make:migration
php bin/console doctrine:migrations:migrate

php bin/console make:auth        # generar SecurityController + authenticator (form_login)
php bin/console make:voter BenefitVoter
php bin/console make:voter CouponVoter
php bin/console make:voter ReferralVoter
```

---

## 11. Dockerización

### 11.1 `docker-compose.yml`

```yaml
version: "3.8"

services:
  php:
    build:
      context: ./docker/php
    container_name: referio_php
    volumes:
      - ./:/var/www/referio
    environment:
      - APP_ENV=${APP_ENV:-dev}
    depends_on:
      - database
    networks:
      - referio_net

  nginx:
    image: nginx:1.27-alpine
    container_name: referio_nginx
    ports:
      - "8080:80"
    volumes:
      - ./:/var/www/referio
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf
    depends_on:
      - php
    networks:
      - referio_net

  database:
    image: mysql:8.0
    container_name: referio_db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: referio_db
      MYSQL_USER: referio_user
      MYSQL_PASSWORD: referio_pass
      MYSQL_ROOT_PASSWORD: root_pass
    volumes:
      - referio_db_data:/var/lib/mysql
    ports:
      - "3306:3306"
    networks:
      - referio_net

  adminer:
    image: adminer
    container_name: referio_adminer
    ports:
      - "8081:8080"
    depends_on:
      - database
    networks:
      - referio_net

networks:
  referio_net:
    driver: bridge

volumes:
  referio_db_data:
```

### 11.2 `docker/php/Dockerfile`

```dockerfile
FROM php:8.3-fpm

RUN apt-get update && apt-get install -y \
    git unzip libicu-dev libzip-dev libpng-dev \
    && docker-php-ext-install pdo pdo_mysql intl zip opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/referio

COPY . .

RUN if [ -f composer.json ]; then composer install --no-interaction --optimize-autoloader; fi

CMD ["php-fpm"]
```

### 11.3 `docker/nginx/default.conf`

```nginx
server {
    listen 80;
    server_name localhost;
    root /var/www/referio/public;

    location / {
        try_files $uri /index.php$is_args$args;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass php:9000;
        fastcgi_split_path_info ^(.+\.php)(/.*)$;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $document_root;
        internal;
    }

    location ~ \.php$ {
        return 404;
    }
}
```

### 11.4 Comandos de operación

```bash
docker compose build
docker compose up -d
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec php php bin/console doctrine:fixtures:load --no-interaction
```

La app queda disponible en `http://localhost:8080` y Adminer en `http://localhost:8081`.

---

## 12. Frontend — Bootstrap 5

- Instalar Bootstrap vía **AssetMapper** (`importmap:require bootstrap`) o vía CDN en `templates/base.html.twig` para simplificar el MVP.
- `base.html.twig` define: navbar (con nombre de usuario, rol, logout), sidebar simple con enlaces según rol (`is_granted('ROLE_...')` en Twig), y bloque `{% block body %}`.
- Componentes Bootstrap a usar: `navbar`, `card` (dashboard KPIs), `table` (listados), `form` + `form-control` (formularios generados con Symfony Form + `form_theme` bootstrap 5), `badge` (estado de referidos/cupones), `modal` (confirmaciones de cancelación).
- Registrar el theme de formularios Bootstrap 5 en `config/packages/twig.yaml`:

```yaml
twig:
    form_themes: ['bootstrap_5_layout.html.twig']
```

---

## 13. Seguridad

- `config/packages/security.yaml`:
  - `password_hashers`: `auto` para `Employee`.
  - `providers`: `app_employee_provider` (entity provider sobre `Employee`, propiedad `email`).
  - `firewalls`: `main` con `form_login` (ruta `/login`), `logout` (ruta `/logout`), `remember_me` opcional.
  - `access_control`:
    ```yaml
    access_control:
        - { path: ^/login, roles: PUBLIC_ACCESS }
        - { path: ^/organizations, roles: ROLE_ADMIN }
        - { path: ^/employees, roles: ROLE_ADMIN }
        - { path: ^/benefits, roles: ROLE_EMPLOYEE }
        - { path: ^/, roles: ROLE_EMPLOYEE }
    ```
- Password hashing automático vía `PasswordHasherInterface` en el `make:auth` generado.
- CSRF habilitado por defecto en formularios Symfony (no desactivar).
- Los Voters son la capa de autorización fina (no solo `access_control`).

---

## 14. Testing

### 14.1 Estrategia

| Tipo | Herramienta | Cobertura objetivo (MVP) |
|---|---|---|
| Unitario | PHPUnit | Servicios de negocio: `CouponService`, `HierarchyPolicyService` |
| Funcional | `WebTestCase` | Controladores críticos: login, emisión de cupón, canje, control de acceso por rol |
| Fixtures | DoctrineFixturesBundle + Faker | Datos de prueba: organizaciones, empleados con distintos niveles, beneficios, referidos |

### 14.2 Casos de test obligatorios para el MVP

1. Un `Employee` de nivel 1 **no puede** emitir un cupón de un `Benefit` que requiere nivel 3 → excepción/denegación.
2. Un `Employee` de nivel 3 **sí puede** emitir cupones de beneficios que requieren nivel ≤ 3.
3. `discountValueApplied` nunca puede exceder `benefit.maxValue` (test de borde).
4. Un cupón `EXPIRED` no puede canjearse.
5. Un cupón `USED` no puede volver a canjearse (idempotencia del canje).
6. Solo `ROLE_MANAGER`/`ROLE_ADMIN` pueden cancelar cupones (test funcional con distintos roles).
7. Login exitoso y fallido (credenciales inválidas).
8. Acceso denegado (403) a `/employees` para un usuario con `ROLE_EMPLOYEE`.

### 14.3 Ejecución

```bash
docker compose exec php php bin/phpunit
```

Configurar `DATABASE_URL` de test en `.env.test` apuntando a una base separada (`referio_db_test`), y usar `doctrine:database:create --env=test` + migraciones antes de correr la suite en CI.

---

## 15. Despliegue

### 15.1 Checklist previo a producción
- [ ] `APP_ENV=prod` y `APP_DEBUG=0`
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php bin/console cache:clear --env=prod`
- [ ] `php bin/console asset-map:compile` (si aplica)
- [ ] Variables sensibles (`DATABASE_URL`, `APP_SECRET`) inyectadas por entorno, no commiteadas
- [ ] Migraciones aplicadas: `doctrine:migrations:migrate --no-interaction --env=prod`
- [ ] Volumen persistente para MySQL configurado
- [ ] HTTPS terminado en el proxy (Nginx + certificado, o detrás de un balanceador)

### 15.2 Flujo de despliegue con Docker

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml build
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction --env=prod
```

Se recomienda crear `docker-compose.prod.yml` como override que fije `APP_ENV=prod`, desactive el bind-mount de código fuente (usar la imagen construida) y limite puertos expuestos.

---

## 16. Plan de Desarrollo por Fases (ruta de ejecución para el agente)

### Fase 0 — Bootstrap del proyecto
- [ ] Crear proyecto Symfony (§10.1–10.2)
- [ ] Configurar Docker Compose (§11) y validar `docker compose up` levanta Nginx+PHP+MySQL
- [ ] Página de bienvenida de Symfony accesible en `localhost:8080`
- **DoD:** contenedor corriendo, DB conectada, `php bin/console doctrine:database:create` exitoso.

### Fase 1 — Modelo de dominio
- [ ] Crear entidades: `Organization`, `Employee`, `Benefit`, `Referral`, `Coupon` (§5)
- [ ] Generar y aplicar migraciones
- [ ] Crear `AppFixtures` con datos de ejemplo (1 organización, 4 empleados con niveles 1-4, 3 beneficios, algunos referidos)
- **DoD:** `doctrine:fixtures:load` corre sin error; esquema en Adminer coincide con §5.

### Fase 2 — Seguridad y autenticación
- [ ] Configurar `security.yaml`, `make:auth` con `Employee` como `UserInterface`
- [ ] Login/logout funcionando con Bootstrap
- [ ] `access_control` básico por rol
- **DoD:** un usuario de fixtures puede loguearse; rutas admin devuelven 403 a roles inferiores.

### Fase 3 — Gestión de Empleados y Organizaciones (Admin)
- [ ] CRUD `OrganizationController`, `EmployeeController` (solo `ROLE_ADMIN`)
- [ ] Formularios Symfony con Bootstrap 5 theme
- **DoD:** Admin puede crear/editar/desactivar empleados y asignar `hierarchyLevel`.

### Fase 4 — Catálogo de Beneficios
- [ ] CRUD `BenefitController` (creación/edición: `ROLE_MANAGER`+; lectura: todos)
- [ ] Validaciones: `value` y `maxValue` > 0, `minHierarchyLevelRequired` entre 1 y 4
- **DoD:** catálogo visible según rol; validaciones cubiertas por tests.

### Fase 5 — Registro de Referidos
- [ ] `ReferralController` + `ReferralService`
- [ ] Formulario de alta de referido, listado propio (o global para Admin/Manager)
- [ ] `ReferralVoter` (edición solo dueño o jerarquía superior)
- **DoD:** un empleado registra un referido y lo ve en su listado; otro empleado no puede editarlo salvo que sea superior.

### Fase 6 — Emisión de Cupones (lógica central)
- [ ] `HierarchyPolicyService::canEmployeeOfferBenefit()`
- [ ] `BenefitVoter` (atributo `CAN_OFFER`)
- [ ] `CouponService::issueCoupon()` con generación de código único y validación de tope
- [ ] `CouponController::new` (selección de referido + beneficio disponible según rol)
- **DoD:** casos de test 1–3 de §14.2 pasan; UI impide seleccionar beneficios no permitidos.

### Fase 7 — Validación y Canje de Cupones
- [ ] `CouponController::validateForm` (buscar por código)
- [ ] `CouponService::redeemCoupon()` (transición `ACTIVE → USED`, valida expiración)
- [ ] `CouponVoter` (`CAN_REDEEM`, `CAN_CANCEL`)
- [ ] Cancelación restringida a `ROLE_MANAGER`/`ROLE_ADMIN`
- **DoD:** casos de test 4–6 de §14.2 pasan.

### Fase 8 — UI/UX con Bootstrap
- [ ] `base.html.twig` con navbar + sidebar dinámica por rol
- [ ] Dashboard con tarjetas KPI (`ROLE_EMPLOYEE`: mis referidos/cupones; `ROLE_ADMIN`: totales de organización)
- [ ] Badges de estado (colores por status), tablas responsivas, mensajes flash Bootstrap (`alert`)
- **DoD:** flujo completo navegable visualmente sin errores de layout en desktop y mobile (breakpoints Bootstrap).

### Fase 9 — Testing integral
- [ ] Completar suite unitaria y funcional (§14.2 al 100%)
- [ ] Configurar entorno de test (`.env.test`, DB de test)
- **DoD:** `php bin/phpunit` verde; cobertura razonable en servicios de negocio.

### Fase 10 — Endurecimiento y Documentación
- [ ] `README.md` con instrucciones de instalación, Docker, testing y credenciales de fixtures
- [ ] Revisión de `access_control` y voters (pentest manual básico: probar acceder a rutas prohibidas)
- [ ] PHPStan/CS-Fixer (opcional pero recomendado) sin errores críticos
- **DoD:** documento README suficiente para que un tercero levante el proyecto desde cero solo con Docker.

### Fase 11 — Despliegue final
- [ ] `docker-compose.prod.yml` (§15.2)
- [ ] Ejecutar checklist de producción (§15.1)
- [ ] Smoke test post-despliegue: login, crear referido, emitir cupón, canjear cupón
- **DoD:** ambiente "productivo" local (o servidor destino) funcionando end-to-end vía Docker.

---

## 17. Criterios de Aceptación del MVP (Definition of Done global)

El MVP se considera completo cuando:
1. Un Admin puede crear una organización, empleados con distintos niveles jerárquicos y un catálogo de beneficios.
2. Un empleado de cualquier nivel puede registrar un referido.
3. Un empleado solo puede emitir cupones de beneficios permitidos para su nivel jerárquico (verificado por tests y por UI).
4. Un cupón puede canjearse una sola vez y no puede canjearse si está expirado o cancelado.
5. Toda la aplicación es navegable con Bootstrap 5, responsive, sin errores de consola críticos.
6. La suite de tests definida en §14.2 pasa completa.
7. El proyecto completo levanta con `docker compose up -d` sin pasos manuales adicionales más allá de migraciones/fixtures iniciales.
8. Existe un `README.md` claro con instrucciones de instalación y uso.

---

## 18. Backlog Post-MVP (referencia futura, no bloquea el MVP)

- Notificaciones por email al emitir/canjear cupones (Symfony Mailer).
- Exportes CSV/Excel de referidos y cupones.
- API REST (API Platform) para integraciones externas.
- Reportería y analítica avanzada (conversion rate por empleado).
- Auditoría (log de quién canceló/canjeó cada cupón).
- Multi-organización con subdominios (multi-tenant real).

---

## 19. Anexo — Comandos Útiles de Referencia Rápida

```bash
# Levantar entorno
docker compose up -d

# Entrar al contenedor PHP
docker compose exec php bash

# Crear entidad
php bin/console make:entity NombreEntidad

# Migraciones
php bin/console make:migration
php bin/console doctrine:migrations:migrate

# Fixtures
php bin/console doctrine:fixtures:load

# Tests
php bin/phpunit

# Cache
php bin/console cache:clear
```

---

**Fin del documento.** El agente OpenCode debe ejecutar las Fases 0–11 en orden, validando cada Definition of Done antes de continuar, y puede referirse a las secciones §5–§9 como diseño técnico autoritativo durante toda la implementación.
