# Testing

`Backend/tests/bootstrap.php` drops and recreates an empty test DB (`politiconnect_test`; Doctrine adds the `_test` suffix through `when@test`) before every run. No data is copied in, so each test seeds the entities it needs through the EntityManager.

For behaviour a visitor can see, extend `Backend/tests/Support/ApiTestCase.php`: `sync()` runs `app:sync:all` on fake OData records, `getJson()` calls the API, and the test asserts on the JSON. The fake pages with `$top`/`$skip` but ignores `$filter` and `$orderby`, so filters are tested on their own.
