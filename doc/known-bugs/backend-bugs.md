# Backend bugs

Paths are relative to `Backend/`.

## Sync

- **`app:sync:vote` keeps re-fetching the same decisions.** It takes all decision ids by `modifiedOn DESC` and stops at `--max` 500, so later decisions are never reached. `DecisionRepository::findIdsToCheck()` exists but the command does not use it.
- **`app:sync:decision --since` does nothing.** The option is declared in `src/Command/SyncDecisionCommand.php` but never read.
- **`app:sync:case` fetches only the first page by default.** `--skip` defaults to `false`, so pagination is off and at most one page (250) is synced, whatever `--max` says.

## API

- **`GET /fraction` is a stub.** It returns a placeholder message, and `FractionService::getFractionsWithSeats()` always returns `[]`.

## Data

- **A renamed or merged party loses its vote history.** The API gives it a new `Fractie.Id`, so a query by fraction only returns votes from the new start date.

## Development

- **Large sync runs leak memory** on the development laptop, so `--max` stays at 500 (reported earlier, not re-checked).
