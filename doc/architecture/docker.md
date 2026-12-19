# Docker

`docker-compose.yml` runs three services on the `Social-Politics` network. Commands are in the [overview](overview.md#docker).

| Service | Image | Host port | Role |
|---|---|---|---|
| `backend` | built from `Backend/dockerfile`, target `development` (PHP 8.5 FPM) | none | runs the Symfony app |
| `nginx` | `nginx:alpine` | 8080 | serves `Backend/public`, passes PHP to `backend` |
| `db` | `mysql:26.7` | 3308 | database `politiconnect` |

- **Startup order:** `db` must be healthy before `backend` starts, and `backend` before `nginx`.
- **Entrypoint** (`Backend/docker-entrypoint.sh`): installs Composer packages if `vendor/` is missing, waits for the DB, then runs the migrations.
- **Volumes:** `./Backend` is mounted into `backend` and `nginx`. `db_data` keeps the database, `backend_cache` keeps `var/cache`.
- **Database URL:** `docker-compose.yml` sets `DATABASE_URL` for the containers. `Backend/.env` holds the host-side one (port 3308).
- **Test DB rights:** `Docker/mysql/01-grant-test-db.sql` lets `user` create and drop the test databases. It only runs on a fresh `db_data` volume; on an existing one, run the same `GRANT` as root.
- **Nginx config:** `Docker/nginx.conf`.
