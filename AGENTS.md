# AGENTS.md

**PolitiConnect** lets ordinary citizens follow Dutch national politics. The Symfony backend is in `Backend/`, and PHP packages are managed with Composer.

Run `composer pr-check` in `Backend/` (code style, PHPStan, tests) before opening a PR.

Read what applies before changing code:

- [Commands](doc/commands.md)
- [Sync pipeline and its rules](doc/architecture/backend.md)
- [Testing](doc/testing.md)
- [Docker](doc/architecture/docker.md)
- [Frontend](doc/architecture/frontend.md)
- [Product goals and principles](doc/use-case/Project-Overview.md)
- [Known bugs](doc/known-bugs/): add new ones, remove fixed ones.
