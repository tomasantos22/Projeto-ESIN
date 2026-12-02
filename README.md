# Gym Management Website

ESIN 2026/27 — Turma A, Grupo A7 (FEUP)

## Authors
- Tomás Pereira dos Santos — up202610133@up.pt
- Mariana Semedo Valente — up202603387@up.pt
- Vasco Faria da Silva — up202603386@up.pt

## How to run

Requires Docker. Open a terminal **inside this folder** (the one containing `index.php`) and run:

**Linux / macOS**
```
docker run -d -p 9000:8080 -it --name=php -v "$(pwd)":/var/www/html gfcg/vesica-php73:dev
```

**Windows (PowerShell)**
```
docker run -d -p 9000:8080 -it --name=php -v ${PWD}:/var/www/html gfcg/vesica-php73:dev
```

Then open <http://localhost:9000>. To stop and remove the container: `docker rm -f php`.

## Database
- SQLite file: `database/gym.db` (already created and populated).
- To recreate it from scratch: delete `database/gym.db` and reload the site (it is rebuilt from
  `database/schema.sql` + `database/seed.sql`), or run both scripts with any SQLite client.
- If the site reports that the database is read-only (Linux), run `chmod -R 777 database`.

## Demo accounts (password for all: `demo1234`)
| Email | Roles |
|---|---|
| admin@gym.pt | Administrator, Trainer, Member |
| rita@gym.pt / miguel@gym.pt | Trainer, Member |
| sofia@gym.pt | Nutritionist, Member |
| joao@gym.pt / ana@gym.pt | Member |

## Features
- Registration, login/logout, profile editing, password change.
- Users can hold several roles (Member, Trainer, Nutritionist, Administrator).
- Members: browse classes, enroll in / cancel sessions, rate and review classes (1-5), view staff and equipment, book personal training (with equipment) and nutrition consultations, manage their bookings.
- Trainers: view assigned classes and enrolled members, manage personal training sessions, edit profile.
- Nutritionists: manage consultations, edit profile.
- Administrators: manage users and roles, create classes and sessions, assign trainers, manage equipment.

## Security
Prepared statements (PDO), `password_hash`/`password_verify`, CSRF tokens on every POST, output escaping,
server-side validation, role checks on every restricted page, session ID regeneration on login.
No JavaScript, frameworks or external libraries are used.
