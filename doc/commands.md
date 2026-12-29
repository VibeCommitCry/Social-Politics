# Commands

## Backend

Run these from `Backend/`, either inside the container or on the host (database on port 3308).

```sh
php bin/console app:sync:all                  # committee → activity → agendapoint → decision → case → fraction → vote
php bin/console app:sync:decision --top=250 --max=500
php bin/console app:sync:vote --decision-limit=100
php bin/console make:migration
php bin/console doctrine:migrations:migrate

php bin/phpunit                               # all tests

composer cs-check                             # code style
composer cs-fix
composer stan                                 # PHPStan
composer pr-check                             # cs-check, stan and phpunit
```

Most sync commands accept `--top` (page size) and `--max` (cap on records per run).

## Docker

To run a console command in the container, from the repo root:

```sh
docker compose exec backend php bin/console <command>
```
