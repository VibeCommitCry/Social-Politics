# Testing

`Backend/tests/bootstrap.php` drops and recreates an empty test DB (`politiconnect_test`; Doctrine adds the `_test` suffix through `when@test`) before every run. No data is copied in, so each test seeds the entities it needs through the EntityManager.
