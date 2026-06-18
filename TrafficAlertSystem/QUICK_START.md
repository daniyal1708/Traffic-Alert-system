# Quick Start

1. Place the project in your local web server folder.
2. Open `http://localhost/TrafficAlertSystem/setup.php` to initialize the database.
3. Visit `http://localhost/TrafficAlertSystem/login.php`.
4. Login with:
   - Username: `traffic`
   - Password: `secure123`
5. Use the dashboard to monitor alerts and manage challans.

## Helpful URLs

- Initialize system: `core/init_system.php`
- Generate events: `core/camera_simulator.php`
- Run tests: `core/test_idempotent.php`
- Live dashboard: `dashboard_professional.php`
- Main app: `index.html`

## Notes

- `setup.php` ensures the database exists and creates tables.
- `core/` contains the event-driven system architecture.
- `docs/` contains supporting analysis and diagrams.
