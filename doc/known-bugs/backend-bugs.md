# Backend bugs

Paths are relative to `Backend/`.

## Sync

- **`app:sync:vote` keeps re-fetching the same decisions.** It takes all decision ids by `modifiedOn DESC` and stops at `--max` 500, so later decisions are never reached. `DecisionRepository::findIdsToCheck()` exists but the command does not use it.

## Data

- **A renamed or merged party loses its vote history.** The API gives it a new `Fractie.Id`, so a query by fraction only returns votes from the new start date.

## Development

- **Large sync runs leak memory** on the development laptop. Do not raise `--max` above 500.
