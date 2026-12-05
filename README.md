<p align="center">
  <img src=".github/images/cover.jpg" alt="ReferIO — gestión de referidos y cupones de descuento" width="100%" />
</p>

<h1 align="center">ReferIO</h1>

<p align="center">
  <strong>Gestiona referidos y cupones de descuento con límites por nivel jerárquico.</strong><br/>
  <em>Una empresa, cuatro roles y una regla: nadie ofrece un descuento que su nivel no permite.</em>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/estado-MVP%20funcional-blue?style=flat" alt="Estado: MVP funcional" />
  <img src="https://img.shields.io/badge/Symfony-7.4-000000?style=flat&logo=symfony&logoColor=white" alt="Symfony 7.4" />
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat&logo=php&logoColor=white" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white" alt="MySQL 8" />
  <img src="https://img.shields.io/badge/pruebas-33%20casos-brightgreen?style=flat" alt="33 pruebas" />
  <img src="https://img.shields.io/badge/licencia-propietaria-lightgrey?style=flat" alt="Licencia propietaria" />
</p>

**Demo local:** [cómo ejecutarlo](#cómo-ejecutarlo) · **Código:** [GitHub](https://github.com/iCruzDaniel/refer-io) · **Stack:** Symfony 7.4 · PHP 8.3 · MySQL 8 · Bootstrap 5 · Docker

---

## El problema

RRHH y ventas gestionan referidos en hojas de cálculo y correos: no hay trazabilidad del cupón ni forma de impedir que un empleado ofrezca más descuento del que su rol permite. ReferIO centraliza el flujo y aplica ese límite en el servidor, no en la buena voluntad del usuario.

## Qué hace

- Emite cupones solo si el nivel del empleado alcanza el mínimo del beneficio y el descuento no supera su tope.
- Registra referidos y mueve su estado por `PENDING → CONTACTED → CONVERTED | REJECTED | EXPIRED`.
- Canjea un cupón una sola vez y bloquea los expirados, usados o cancelados.
- Restringe la cancelación a `ROLE_MANAGER` y `ROLE_ADMIN` mediante voters.
- Genera códigos `RFIO-XXXXXXXX` con vencimiento a 30 días.
- Administra organizaciones, empleados, beneficios y cupones desde un panel responsive.

**Jerarquía:** `ROLE_ADMIN` (4) > `ROLE_MANAGER` (3) > `ROLE_SUPERVISOR` (2) > `ROLE_EMPLOYEE` (1).

## Prueba visual

```mermaid
flowchart TD
    A[Empleado elige un referido] --> B[Catálogo filtra beneficios por nivel]
    B --> C{minHierarchyLevel ≤ nivel?}
    C -- No --> X[Beneficio no disponible]
    C -- Sí --> D{descuento ≤ maxValue?}
    D -- No --> Y[Rechazo con error]
    D -- Sí --> E[Cupón ACTIVE por 30 días]
```

La regla se aplica dos veces: el catálogo filtra beneficios por nivel y `CouponService` vuelve a validar antes de persistir.

## Stack

| Capa | Tecnología | Por qué |
|------|------------|---------|
| Backend | Symfony 7.4 · PHP 8.3 | Servicios, formularios y seguridad integrados sin framework propio. |
| Datos | MySQL 8 · Doctrine ORM + Migrations | Relaciones claras y migraciones reproducibles. |
| Interfaz | Twig · Bootstrap 5 (AssetMapper) | Panel responsive sin pipeline de Node. |
| Seguridad | Security Bundle · Voters | Roles jerárquicos y permisos finos por entidad. |
| Pruebas | PHPUnit 12 · WebTestCase · Faker | Unitarios de servicio y flujos HTTP reales. |
| Infra | Docker Compose · Nginx · PHP-FPM | Un comando levanta app, base de datos y Adminer. |

## Arquitectura

```mermaid
flowchart LR
    U[Navegador] --> N[Nginx]
    N --> C[Controllers]
    C --> S[Services]
    C --> V[Voters]
    S --> R[Repositories]
    R --> DB[(MySQL 8)]
```

Controladores delgados: reciben HTTP y delegan. La lógica de negocio vive en `src/Service`, los permisos en `src/Security/Voter` y los invariantes también en las entidades.

## Cómo ejecutarlo

```bash
docker compose up -d --build
docker compose exec php php bin/console doctrine:database:create --if-not-exists
docker compose exec php sh -c "php bin/console doctrine:migrations:migrate --no-interaction && php bin/console doctrine:fixtures:load --no-interaction"
```

Abre [http://localhost:8080](http://localhost:8080) y entra con `ana.martinez@referio.demo` / `password123` (Admin). Adminer queda en [http://localhost:8081](http://localhost:8081).

> Otros usuarios de demo: `carlos.lopez@referio.demo` (Manager), `maria.garcia@referio.demo` (Supervisor) y `juan.perez@referio.demo` (Employee). Todos usan `password123`.

## Decisiones técnicas

- **Doble validación de la jerarquía:** catálogo + servicio. Cuesta duplicar la regla, pero evita que un cambio de UI abra un bypass de permisos.
- **Controladores delgados y servicios explícitos:** más archivos, pero los flujos de cupón y referido se prueban sin HTTP.
- **Estados validados en la entidad y transiciones en el servicio:** un estado fuera del enum falla en el dominio; las reglas de canje y cancelación viven en el servicio.
- **Bootstrap vía AssetMapper:** sin build de Node; a cambio, no hay compilación de SCSS propia.
- **Docker como entorno reproducible:** los mismos contenedores en desarrollo y producción; a cambio, exige Docker instalado.

## Estado

- **Funciona hoy:** login, referidos, emisión/canje/cancelación de cupones y panel por rol. Suite: 33 pruebas y 93 aserciones.
- **Siguiente:** desplegar con `docker-compose.prod.yml` y resolver 2 deprecaciones de Symfony Validator para dejar la suite en verde.

## Contacto

[GitHub](https://github.com/iCruzDaniel) · [Repositorio](https://github.com/iCruzDaniel/refer-io) · [Issues](https://github.com/iCruzDaniel/refer-io/issues)

---

<sub>Licencia propietaria. Todos los derechos reservados.</sub>
