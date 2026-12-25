# Centralized Delay Analysis System

CDAS records equipment stoppages and summarizes downtime by shop, equipment, agency and duration. It runs on PHP and MySQL or MariaDB.

## Screenshots

These images come from the project report and show an earlier interface version.

| Sign in | Dashboard |
| --- | --- |
| [![CDAS sign-in page](docs/screenshots/01-login.png)](docs/screenshots/01-login.png) | [![CDAS dashboard](docs/screenshots/02-dashboard.png)](docs/screenshots/02-dashboard.png) |
| Delay entry | Reports and analysis |
| [![Delay entry form](docs/screenshots/03-delay-entry.png)](docs/screenshots/03-delay-entry.png) | [![Delay reports](docs/screenshots/04-reports.png)](docs/screenshots/04-reports.png) |
| User management | Edit user |
| [![User management](docs/screenshots/06-user-management.png)](docs/screenshots/06-user-management.png) | [![Edit user form](docs/screenshots/07-edit-user.png)](docs/screenshots/07-edit-user.png) |

The report uses the same image for its reports and analysis figures.

## Run locally

1. Install XAMPP with PHP 8 and MySQL or MariaDB.
2. Copy the project to `C:\xampp\htdocs\CDAS_Website`.
3. Start Apache and MySQL in the XAMPP Control Panel.
4. Import `schema.sql` using phpMyAdmin.
5. Check the database connection settings in `config.php`.
6. Open [CDAS](http://localhost/CDAS_Website/).

The schema creates a starter administrator account. The account details are in the comment beside its insert statement in `schema.sql`.

## Load example data

The repository includes a small fictional dataset for trying the dashboard and reports. From the project folder, run

```powershell
C:\xampp\php\php.exe tools\import_data.php --example
```

Example data is intended for a fresh local database. The importer does not remove existing records.

## Import project data

Place `equipment_master.csv` and `sample_delays_data.csv` in the local `data files for projects` folder, then run

```powershell
C:\xampp\php\php.exe tools\import_data.php
```

The project data folder is excluded from Git. To export the supplied legacy `master_data.xls`, install Python and `xlrd`, then run `python tools/export_master.py`. The export creates `equipment_master.csv` beside the spreadsheet.

The importer uses the source filename and row number to avoid duplicate delay records on repeat runs. It retains the original CSV fields for display in the delay register.

### Data conventions

- Shop codes are padded to two digits.
- Equipment names use the supplied equipment codes.
- Agency codes are displayed as supplied. No code-to-name mapping is included.
- Start times and durations are interpreted as `HH.MM`. If a duration cannot be read in that format, the importer uses `EFF_DURATION` as decimal hours when available.
- Missing start times use midnight. End timestamps are calculated from the start and duration.

Confirm these time conventions with the data owner before using historical records for operational decisions.

## Pages

- **Dashboard** shows summaries anchored to the latest recorded date.
- **Delay entry** records stoppages using the equipment master.
- **Reports** filters the delay register by date and shop.
- **Analysis** summarizes downtime by shop, equipment, agency, conveyor code and duration.
- **Users** manages application accounts.

## Project layout

| Path | Purpose |
| --- | --- |
| `assets/` | Styles, browser scripts and logo |
| `examples/` | Fictional sample data |
| `tools/` | Data import and spreadsheet export |
| `schema.sql` | Database tables and starter account |
