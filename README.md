# OrderFlow

An order fulfillment engine built the way I would build one for production: business rules in a
framework-free domain layer, contexts talking to each other through events, and the architecture
checked by CI rather than trusted to discipline.

Laravel 12 · PHP 8.2+ · PHPStan level 8 · Deptrac · 90 tests

---

## What this project is for

Most Laravel codebases put business rules in controllers, models, or service classes that quietly
depend on the framework. That works until the rules get complicated — then nothing can be tested
without booting the framework, and no one can say where a rule actually lives.

OrderFlow is my answer to that. It models the full life of an order — placement, stock reservation,
payment, shipping, delivery — across three isolated business areas, and it keeps the rules
somewhere they can be read, tested, and defended.

## The domain

Three bounded contexts, each owning its own data and rules:

| Context | Owns |
|---|---|
| **Order** | The order lifecycle, line items, totals, who placed it |
| **Inventory** | Stock levels, the difference between *reserved* and *on hand* |
| **Shipping** | Shipments, delivery addresses, tracking numbers |

They never call each other. They react to each other's events:

```mermaid
flowchart TD
    A[POST /api/orders] --> B[OrderPlaced]
    B --> C{Enough stock?}
    C -- yes --> D[Stock reserved → OrderConfirmed]
    C -- no --> E[OrderCancelled with reason]
    D --> F[POST /pay → OrderPaid]
    F --> G[Shipment prepared]
    G --> H[POST /dispatch → ShipmentDispatched]
    H --> I[Order shipped + reserved stock committed]
    I --> J[POST /deliver → OrderCompleted]
    E --> K[Reservation released]
```

The rule I like most in here: `OrderCancelled` carries a `stockWasReserved` flag. Cancelling an
order that was never confirmed must not release stock that was never held. The event carries enough
information for the inventory context to decide on its own, without asking the order context
anything — which is what keeps the two genuinely decoupled.

## Architecture

All business code lives in `src/` under the `Orderflow` namespace. Laravel's `app/` holds only
framework glue: service providers and the authentication user model.

```
src/
├─ Domain/            pure PHP — no framework imports at all
│   ├─ Order/         Order aggregate, OrderStatus state machine, events, repository interface
│   ├─ Inventory/     StockItem aggregate: reserve / release / commit
│   ├─ Shipping/      Shipment aggregate, delivery address
│   └─ Shared/        Money, UUID identifiers, DomainEvent, RecordsEvents
├─ Application/       use cases
│   ├─ Port/          Clock, EventBus, TransactionBoundary — interfaces the domain layer needs
│   ├─ Order/         commands + handlers + queries
│   ├─ Inventory/     the listeners that reserve, release and commit stock
│   └─ Shipping/      shipment commands and the listener that prepares one
├─ Infrastructure/    Laravel adapters: Eloquent repositories, event bus, clock, transactions
└─ Presentation/      controllers and form requests
```

**The dependency rules, enforced by Deptrac on every push:**

| Layer | May depend on |
|---|---|
| Domain | nothing — pure PHP |
| Application | Domain only |
| Infrastructure | Domain, Application, the framework |
| Presentation | Application, the framework |

CI fails if a single `use Illuminate\...` appears in the domain layer. That check is the difference
between a codebase that *is* layered and one that merely started out that way.

## Design decisions, and why

**Aggregates own their invariants.** An order cannot be paid before it is confirmed; stock cannot be
reserved below zero. These rules live inside the aggregate, so no controller, job, or console command
can route around them. Illegal transitions throw, and the HTTP layer maps that to a 422.

**Ports and adapters for anything environmental.** Time, the event bus, and the transaction boundary
are interfaces defined by the application layer and implemented in infrastructure. The payoff is
concrete: the entire fulfillment saga is tested with in-memory fakes and a frozen clock — no
database, no queue, no `sleep()` — and the whole unit suite runs in well under a second.

**Contexts integrate through events, not calls.** Stock reservation is a listener on `OrderPlaced`,
not a method the order handler calls. Adding a new reaction (notifications, analytics) means adding
a listener, not editing existing code.

**Commands and queries take separate paths.** Writes go through command objects and single-purpose
handlers; reads go through query classes returning flat DTOs. One database, two clearly separated
routes — the useful 80% of CQRS without the operational cost of two datastores.

**The status timeline is a projection, not a column.** A listener records every status change into
`order_status_log`, so the history is derived from events rather than maintained by hand. Building
it surfaced a real ordering bug: Laravel dispatches events depth-first, so the timeline recorder has
to be registered *before* the process managers, or a cascaded `confirmed` gets logged before the
`placed` that caused it. The constraint is documented where the wiring happens.

**Money is integers.** Minor units and an ISO currency code, never a float, and mixing currencies
throws instead of silently converting.

## Why Laravel, and what I did differently

Laravel gives me routing, validation, an ORM, and a container for free, and it is what most teams in
this market actually run. The parts I deliberately did *not* accept:

- **No Eloquent in the domain.** Models are `Infrastructure/Persistence/Eloquent/*Record` classes;
  repositories map them to aggregates through `reconstitute()`. Active Record is a persistence
  detail, not the shape of the business.
- **No request data reaching models.** Input becomes typed command objects first, so mass assignment
  has no path to the database.
- **No facades or helpers below the presentation layer.** They are convenient and they are also how
  framework coupling spreads.

## Testing

| Kind | What it covers |
|---|---|
| Unit | Domain rules and application handlers against in-memory fakes — no framework boot |
| Saga | Every handler and listener wired over an in-memory bus, driving the full lifecycle |
| Feature | Real HTTP against SQLite: the whole flow, auto-cancellation, ownership, 401/403/404/422 |

One detail worth calling out: the in-memory repository fakes return cloned snapshots and strip
pending events on save, mirroring how a real repository rehydrates an aggregate. That fidelity
caught a genuine bug — a rolled-back stock reservation still appeared reserved because the fake was
handing back the same mutated object the handler had just discarded.

## Quality gates

Every push and pull request runs four jobs:

- `lint` — Laravel Pint, check mode
- `static-analysis` — Larastan (PHPStan) level 8 over `app/` and `src/`
- `architecture` — Deptrac, including `--fail-on-uncovered` so an undeclared dependency also fails
- `tests` — the full suite on PHP 8.2, 8.3 and 8.4

## API

All endpoints except register and login require a Sanctum bearer token. Orders are private to the
user who placed them: another user's order id returns 403, never a leak of its contents.

| Method | Endpoint | Purpose |
|---|---|---|
| POST | `/api/auth/register` | Create an account, returns a token |
| POST | `/api/auth/login` | Exchange credentials for a token |
| GET | `/api/auth/me` | Current user |
| POST | `/api/auth/logout` | Revoke the presented token |
| POST | `/api/orders` | Place an order — auto-confirms or auto-cancels |
| GET | `/api/orders?status=&page=` | The caller's orders, paginated |
| GET | `/api/orders/{id}` | Order details, lines, totals, status |
| GET | `/api/orders/{id}/timeline` | Status history with reasons and references |
| GET | `/api/orders/{id}/shipment` | Shipment status and tracking number |
| POST | `/api/orders/{id}/pay` | Confirm payment; triggers shipment preparation |
| POST | `/api/orders/{id}/cancel` | Cancel; releases any reservation |
| POST | `/api/shipments/{id}/dispatch` | Dispatch with a tracking number; commits stock |
| POST | `/api/shipments/{id}/deliver` | Mark delivered; completes the order |
| GET | `/api/stock`, `/api/stock/{sku}` | On hand, reserved, available |
| GET | `/api/dashboard/orders` | Counts per status |
| GET | `/api/dashboard/revenue` | Revenue per currency, paid orders only |
| GET | `/api/dashboard/low-stock?threshold=` | Items low on *available* stock |
| GET | `/api/notifications` | The caller's notification feed |
| POST | `/api/notifications/{id}/read` | Mark one as read |

## Running it

Locally, on SQLite:

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed
php artisan serve
```

With Docker, on MySQL:

```bash
cp .env.example .env && php artisan key:generate   # compose reads APP_KEY from .env
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

The API is then on `http://localhost:8080`. The images are self-contained
rather than bind-mounting the source: php-fpm ships the application, nginx
ships `public/`, and neither serves anything the build did not produce.

```bash
composer check   # pint + phpstan + deptrac + phpunit
```

## Trade-offs, and what I would change at scale

**Events are dispatched synchronously.** Placing an order reserves stock inside the same request.
That keeps the flow easy to reason about and test, but it means a slow listener slows the customer
down. At real volume I would move the listeners onto a queue and accept that an order is briefly
`placed` before it becomes `confirmed` — the state machine already models that.

**Stock reservation is optimistic, not locked.** Two simultaneous orders for the last unit can both
read the same availability. A single-row `UPDATE ... WHERE available >= qty` or a row lock would
close that window; I left it out because it would have obscured the domain model, which is what this
project is about.

**The dashboard is unscoped.** It aggregates every order in the system. In production it belongs
behind an admin role; the ownership model here covers customers, not staff.

**The read side shares the write database.** Fine at this size. The projection pattern used for the
timeline is deliberately the same one you would point at a separate read store later.
