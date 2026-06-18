# TODO - Fix customer archive/restore

- [ ] Confirm DB schema for archived customers table (likely `archived_customers` but not present in database_setup.sql)
- [ ] Update `api/customers.php` to implement real `action=archive` and `archived=1` retrieval
- [ ] Update `api/customers.php` to keep `action=delete` as permanent delete (from archived table)
- [ ] Update `Customer/Customer.php` if needed to match API contract
- [ ] Add/adjust archived table creation in DB setup (or in API `ensure_*` function)
- [ ] Test flow:
  - [ ] Archive customer -> verify row in archived table
  - [ ] View Archive -> verify listed
  - [ ] Restore -> verify row returns to `customers`
  - [ ] Delete archived -> row removed permanently

