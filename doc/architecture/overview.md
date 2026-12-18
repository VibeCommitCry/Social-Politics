# Architecture overview

**PolitiConnect** lets ordinary citizens follow Dutch national politics. The main question it answers is "how did my party vote, and on what". Search is out of scope for v1.

| Part | Document |
|---|---|
| Backend | [backend.md](backend.md) |
| Frontend | [frontend.md](frontend.md) |
| Docker | [docker.md](docker.md) |

See also the [roadmap](../use-case/ROADMAP.md) and the [project handover](Project-handover.md) (parts of it are stale, so check the code before trusting it).

## Commands

### Backend

Run these from `Backend/`, either inside the container or on the host (port 3308).

```sh
php bin/console app:sync:all                  # fraction → case → decision → agendapoint → activity → vote
php bin/console app:sync:decision --top=250 --max=500
php bin/console app:sync:vote --decision-limit=100
php bin/console make:migration                # review the generated diff before applying
php bin/console doctrine:migrations:migrate
php bin/console debug:router

php bin/phpunit                                          # all tests
php bin/phpunit tests/Controller/FractionControllerTest.php
php bin/phpunit --filter testIndex

composer cs-check                             # code style
composer cs-fix
composer stan                                 # PHPStan
composer pr-check                             # cs-check, stan and phpunit
```

Most sync commands accept `--top` (page size) and `--max` (cap on records per run).

### Frontend

None yet.

### Docker

Run these from the repo root.

```sh
docker compose up -d --build                             # build and start
docker compose exec backend php bin/console <command>    # run a console command
docker compose exec backend sh                           # shell in the backend
docker compose logs -f backend                           # follow the logs
docker compose down                                      # stop; the database is kept
```
