# Implementation Guide

This guide explains the main architecture and how the Traffic Alert System works.

## Architecture overview

The system uses an event-driven design with the following components:

- `core/EventBus.php` — central event bus that publishes and dispatches events.
- `core/Events.php` — event types for traffic alerts and system actions.
- `core/EventEnvelope.php` — wraps events with metadata like timestamp and origin.
- `core/IEventSubscriber.php` — subscriber interface for event listeners.
- `core/Services.php` — concrete subscribers for logging, alerting, dashboard updates, and reporting.
- `core/schema.php` — schema creation for both legacy and event system tables.

## Setup flow

1. `setup.php` initializes the database using `init_db.sql`.
2. `core/init_system.php` registers event subscribers and creates schema tables.
3. `core/camera_simulator.php` can generate sample events for testing.
4. `core/test_idempotent.php` validates duplicate event handling.

## Pages

- `index.html` — public home and sample alert submission.
- `login.php` — officer login page.
- `dashboard.php` — protected officer dashboard with feeds, alerts, and challans.
- `dashboard_professional.php` — advanced analytics and live event display.
- `view_alerts.php` — alert browsing page.

## Database

`init_db.sql` creates the base database and sample data.
`core/schema.php` creates event-related tables including:

- `event_log`
- `audit_log`
- `penalties`
- `dashboard_vehicles`
- `dashboard_congestion`
- `traffic_statistics`
- `processed_events`
- `dropped_events`

## Developer notes

- Use `setup.php` to rebuild the database if the schema changes.
- Use the simulator to generate traffic events and verify dashboard updates.
- The event bus implements idempotent receivers so duplicate events do not create duplicate penalties.
