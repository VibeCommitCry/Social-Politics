# Backend

Symfony 8.1, Doctrine ORM 3, PHPUnit 13, in `Backend/`. All application code lives here. It syncs data from the Tweede Kamer OData API into MySQL and exposes it through a JSON API.

Commands are in [commands.md](../commands.md).

## Sync pipeline

Every entity goes through the same pipeline. To add an entity, copy the existing set of classes:

```
Command (src/Command/Sync*Command.php, app:sync:<entity>)
  → builds a Filter (src/Api/Odata/Filter/*Filter.php: endpoint, $filter/$orderby/$top)
  → OdataInterface::search(filter, DtoClass)   (ApiProvider: lazy Generator, paginates
                                                with $skip while withSkip() is true and full pages come back)
  → Dto::fromArray()                           (src/Dto: raw API array → typed readonly DTO)
  → ImporterService::importerForDto(DtoClass)  (picks the Importer tagged app.importer.tag whose supports() matches)
  → Importer::import() → Repository::saveDtoAsEntity()   (DTO → entity, persist, flush + clear)
```

- **Field enums** (`src/Enum/*Field.php`) map PHP names to Dutch OData property names. The `Endpoint` case holds the OData entity set name (`Besluit`, `Stemming`, `Fractie`, `Zaak`, `Commissie`). Filters and DTOs always go through these enums and never hard-code property strings.
- Implementations of `ImporterInterface` are auto-tagged through `#[AutoconfigureTag]` on the interface, so adding a new importer class is enough to register it.
- The HTTP clients are scoped clients (`goverment_odata_api.client`, `goverment_syncfeed_api.client`) defined in `config/packages/framework.yaml` and wired up in `config/services.yaml`. `XmlProvider` (SyncFeed) exists but no command uses it yet.

Entity mapping (Dutch name → class): Besluit → `Decision`, Stemming → `Vote`, Fractie → `Fraction`, Zaak → `GovermentCase`, Commissie → `Committee`. The many-to-many link between Zaak and Besluit uses the `GovermentCaseDecision` pivot entity (composite key). "Goverment" is a consistent typo across the codebase. Keep it so names stay consistent.

## Rules and decisions (don't re-litigate)

- **OData literals:** quote `Edm.String` values (`Afkorting eq 'VVD'`, escaping `'` as `''`), but leave `Edm.Guid` values unquoted (`Besluit_Id eq b37b…`). The live API rejects `GuidField eq 'guid'` with a type error. `in (...)` accepts both forms. This was verified against the live API on 2026-10-05.
- **Only the current parliament is synced.** Activities, agenda points, decisions and cases are filtered on `PARLIAMENT_START` (decisions and agenda points through their activity's date). Parties and committees are all synced.
- **Those four syncs resume** (`src/Service/ResumableSync.php`): records are read oldest change first and `sync_cursor` remembers the last `GewijzigdOp` reached, so `--max` limits a run, not what gets synced. Deleting the row makes the next runs start over.
- **Sync all decisions**, including ones that aren't linked to a Zaak (procedural votes). Filtering on `caseId IS NOT NULL` belongs in the query/display layer, not in the sync.
- **Sync all fractions**, including dissolved ones. Old votes reference them, so the only exclusion is the `Verwijderd` (deleted) flag.
- `Vote.fractionSize` and `Vote.fractionName` are intentional **point-in-time snapshots** taken at vote time. They are not duplicates of the `Fraction` relation.
- Repositories resolve foreign keys during import with `getReference()`, not `find()`. As a result, a missing parent row only surfaces at flush time as a DB foreign-key exception. Sync order therefore matters: fraction/case/decision must run before vote.
- Keep the granular sync commands separate. `app:sync:all` only runs them in dependency order.
- Sync scope assumes the Tweede Kamer only (`room: 'Tweede Kamer'` on the case filter).
# Backend

Symfony 8.1, Doctrine ORM 3, PHPUnit 13, in `Backend/`. All application code lives here. It syncs data from the Tweede Kamer OData API into MySQL and exposes it through a JSON API.

Commands are in the [overview](overview.md#backend).

## Sync pipeline

Every entity goes through the same pipeline. To add an entity, copy the existing set of classes:

```
Command (src/Command/Sync*Command.php, app:sync:<entity>)
  → builds a Filter (src/Api/Odata/Filter/*Filter.php: endpoint, $filter/$orderby/$top)
  → OdataInterface::search(filter, DtoClass)   (ApiProvider: lazy Generator, paginates
                                                with $skip while withSkip() is true and full pages come back)
  → Dto::fromArray()                           (src/Dto: raw API array → typed readonly DTO)
  → ImporterService::importerForDto(DtoClass)  (picks the Importer tagged app.importer.tag whose supports() matches)
  → Importer::import() → Repository::saveDtoAsEntity()   (DTO → entity, persist, flush + clear)
```

- **Field enums** (`src/Enum/*Field.php`) map PHP names to Dutch OData property names. The `Endpoint` case holds the OData entity set name (`Besluit`, `Stemming`, `Fractie`, `Zaak`, `Commissie`). Filters and DTOs always go through these enums and never hard-code property strings.
- Implementations of `ImporterInterface` are auto-tagged through `#[AutoconfigureTag]` on the interface, so adding a new importer class is enough to register it.
- The HTTP clients are scoped clients (`goverment_odata_api.client`, `goverment_syncfeed_api.client`) defined in `config/packages/framework.yaml` and wired up in `config/services.yaml`. `XmlProvider` (SyncFeed) exists but no command uses it yet.

Entity mapping (Dutch name → class): Besluit → `Decision`, Stemming → `Vote`, Fractie → `Fraction`, Zaak → `GovermentCase`, Commissie → `Committee`. The many-to-many link between Zaak and Besluit uses the `GovermentCaseDecision` pivot entity (composite key). "Goverment" is a consistent typo across the codebase. Keep it so names stay consistent.

## Rules and decisions (don't re-litigate)

- **OData literals:** quote `Edm.String` values (`Afkorting eq 'VVD'`, escaping `'` as `''`), but leave `Edm.Guid` values unquoted (`Besluit_Id eq b37b…`). The live API rejects `GuidField eq 'guid'` with a type error. `in (...)` accepts both forms. This was verified against the live API on 2026-10-05.
- **Sync all decisions**, including ones that aren't linked to a Zaak (procedural votes). Filtering on `caseId IS NOT NULL` belongs in the query/display layer, not in the sync.
- **Sync all fractions**, including dissolved ones. Old votes reference them, so the only exclusion is the `Verwijderd` (deleted) flag.
- `Vote.fractionSize` and `Vote.fractionName` are intentional **point-in-time snapshots** taken at vote time. They are not duplicates of the `Fraction` relation.
- Repositories resolve foreign keys during import with `getReference()`, not `find()`. As a result, a missing parent row only surfaces at flush time as a DB foreign-key exception. Sync order therefore matters: fraction/case/decision must run before vote.
- Keep the granular sync commands separate. `app:sync:all` only runs them in dependency order.
- Sync scope assumes the Tweede Kamer only (`room: 'Tweede Kamer'` on the case filter).

## Tests

`tests/bootstrap.php` drops and recreates an empty test DB (`politiconnect_test`; Doctrine adds the `_test` suffix through `when@test`) before every run. No data is copied in, so each test seeds the entities it needs through the EntityManager.

For behaviour a visitor can see, extend `tests/Support/ApiTestCase.php`: `sync()` runs `app:sync:all` on fake OData records, `getJson()` calls the API, and the test asserts on the JSON. The fake pages with `$top`/`$skip` but ignores `$filter` and `$orderby`, so filters are tested on their own.
