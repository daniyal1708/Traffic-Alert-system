# Traffic Alert System

A PHP-based traffic alert website for monitoring events, generating challans, and displaying dashboard analytics.

## Key features

- PHP + MySQL event-driven architecture
- Event bus and observer pattern
- Event envelope metadata and idempotent event handling
- Officer login, alert submission, and live alert dashboard
- Simulator and duplicate-event testing

## Core files

- `index.html` — public landing page and alert submission form
- `login.php` — officer login page
- `dashboard.php` — authenticated officer dashboard
- `dashboard_professional.php` — advanced live dashboard view
- `view_alerts.php` — live alert feed
- `save_alert.php` — alert submission handler
- `save_challan.php` — challan creation handler
- `setup.php` — database initialization helper
- `db.php` — database connection
- `init_db.sql` — base schema and sample data
- `core/` — event-driven system files

## Run the app

1. Place the project in your web server document root.
2. Open `http://localhost/TrafficAlertSystem/setup.php` and initialize the database.
3. Visit `http://localhost/TrafficAlertSystem/login.php`.
4. Use demo credentials: `traffic` / `secure123`.

## Additional resources

- `QUICK_START.md` — fast setup guide
- `IMPLEMENTATION_GUIDE.md` — detailed implementation walkthrough
- `PROJECT_COMPLETION_SUMMARY.md` — project summary and features
- `docs/CLO4_ANALYSIS.md` — scenario analysis documentation
- `docs/UML_DIAGRAM.md` — architecture diagram and design notes
