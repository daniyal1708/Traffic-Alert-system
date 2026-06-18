# CLO4 Analysis

## Scenario 1: Traffic alert processing

This scenario examines how incoming camera events are processed with an event-driven pipeline. The system receives alerts from multiple sources, wraps them in `EventEnvelope`, and publishes them on the `EventBus`.

Key decisions:
- Use an event envelope for metadata like timestamp, source, and trace IDs.
- Separate event processing from persistence using subscribers.
- Store processed event IDs to support idempotent replay and prevent duplicates.

## Scenario 2: Database resilience

The application initializes both classic tables and event-system tables. This ensures the website can continue to run even when new event-driven features are added.

Important points:
- `init_db.sql` creates the core tables and sample data.
- `core/schema.php` extends the schema with event-specific tables.
- `setup.php` runs the SQL and verifies the schema.

## Scenario 3: Logging and audit

Each event is logged in a central audit trail.

Design notes:
- `LoggingService` writes audit events into `audit_log`.
- `AlertService` records penalty entries.
- `DashboardService` updates live statistics and congestion metrics.

## Outcome

The resulting architecture is resilient and maintainable:
- Events are decoupled from consumer logic.
- Subscribers can be added without changing publishers.
- Duplicate or replayed events are detected and ignored.
- Monitoring is separated from business logic.
