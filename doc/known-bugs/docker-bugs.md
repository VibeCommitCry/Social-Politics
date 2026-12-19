# Docker bugs

- **The production image cannot build.** `Backend/dockerfile` copies `docker-entrypoint-prod.sh`, which does not exist.
- **MySQL versions differ.** `docker-compose.yml` runs `mysql:26.7`, but `DATABASE_URL` says `serverVersion=8.0`.
- **On an older database volume, `user` cannot create the test database.** `Docker/mysql/01-grant-test-db.sql` only runs on a fresh volume. Run its `GRANT` once as root.
