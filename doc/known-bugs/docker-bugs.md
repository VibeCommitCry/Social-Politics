# Docker bugs

- **The production image cannot build.** `Backend/dockerfile` copies `docker-entrypoint-prod.sh`, which does not exist.
- **MySQL versions differ.** `docker-compose.yml` runs a newer MySQL than CI (`mysql:8.0`) and than `DATABASE_URL` declares (`serverVersion=8.0`).
- **On an older database volume, `user` cannot create the test database.** `Docker/mysql/01-grant-test-db.sql` only runs on a fresh volume. Run its `GRANT` once as root.
