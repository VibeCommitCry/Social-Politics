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
- [Glossary](GLOSSARY.md): use these terms.
- [Known bugs](doc/known-bugs/): add new ones, remove fixed ones.
- [Coding agents](doc/agents.md): which issues scheduled runs pick up and which PRs wait for the maintainer.

## Agent skills

### Issue tracker

Issues and specs are GitHub issues. See `doc/agents/issue-tracker.md`.

### Triage labels

The five default labels. See `doc/agents/triage-labels.md`.

### Domain docs

Single-context. See `doc/agents/domain.md`.
