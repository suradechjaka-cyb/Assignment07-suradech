# Lab07 Assignment — Containerized Student Dashboard

Quick steps to run locally:

1. Copy secrets into `secret/` (these files are required by compose):

   - `secret/.db_root_pass.txt` — MariaDB root password
   - `secret/.db_user_pass.txt` — MariaDB app user password

2. Copy or create a `.env` file (see `.env.example`) and adjust ports if needed.

3. Start the stack:

```bash
docker compose up --build
```

4. Open the app: http://localhost:8080
   Open phpMyAdmin: http://localhost:8081

Notes:
- The application will create the `students` table and seed sample rows automatically if the table is missing or empty.
- To stop and remove containers and volumes:

```bash
docker compose down -v
```
