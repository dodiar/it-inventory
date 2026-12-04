# Hasil Uji & Quality Gate — Tahap 9 (`[TEST-009]`)

- **Tanggal Eksekusi:** 2026-12-04
- **Branch:** `feat/test-009-api-quality-gate`
- **Environment:** PHP 8.3.16, Laravel 13, MySQL 8.4.3 (`it_inventory_test`)

---

## Ringkasan Eksekusi Automated Tests

| Pemeriksaan | Hasil | Detail |
| :--- | :--- | :--- |
| `php artisan test` | **PASS** | **109 passed (768 assertions)** |
| `ApiContractAndSecurityTest` | **PASS** | 8 passed (401, 405, 429, SQLi, mass assignment, sensitive data, soft-delete 404, health) |
| `TransactionAtomicityTest` | **PASS** | 4 passed (rollback transfer & assignment, rekonsiliasi multi-lokasi, N+1 query <= 15) |
| `ConcurrencyTest` (MySQL 8.4 paralel) | **PASS** | 3 passed (parallel stock issue, parallel asset assignment, opposite transfer anti-deadlock) |
| `.\vendor\bin\pint --test` | **PASS** | Seluruh file terformat sesuai standar Laravel Pint |
| `postman/*.json` | **PASS** | Collection & Environment JSON valid |

---

## Matriks Acceptance Test (Panduan Teknis v1.3)

| Test ID | Skenario | File & Method Bukti | Status | Catatan |
| :--- | :--- | :--- | :--- | :--- |
| `DB-01` | Duplikasi SKU / `asset_tag` ditolak | `DatabaseSchemaTest::test_unique_sku_is_protected_even_when_soft_deleted`, `AssetLifecycleTest::test_duplicate_asset_tag_and_serial_rejected_while_multiple_null_serials_allowed` | **PASS** | Unique constraint aktif |
| `DB-02` | Serial sama ditolak; `NULL` serial boleh ganda | `AssetLifecycleTest::test_duplicate_asset_tag_and_serial_rejected_while_multiple_null_serials_allowed` | **PASS** | |
| `DB-03` | Dua assignment aktif ditolak generated key | `DatabaseSchemaTest::test_asset_can_only_have_one_active_assignment_at_a_time`, `ConcurrencyTest::test_parallel_asset_assignments_allow_only_one_active_holder` | **PASS** | |
| `DB-04` | Gagal di tengah transfer → rollback utuh | `TransactionAtomicityTest::test_stock_transfer_rolls_back_completely_when_movement_creation_fails` | **PASS** | |
| `DB-05` | Transfer A→B atomik & paralel tanpa deadlock | `StockTransactionTest::test_transfer_is_atomic_and_preserves_total_stock`, `ConcurrencyTest::test_parallel_opposite_stock_transfers_preserve_total_without_deadlock` | **PASS** | Lock ordering konsisten |
| `DB-06` | Request paralel tidak oversell / double assign | `ConcurrencyTest::test_parallel_stock_issues_never_oversell_or_produce_negative_balance`, `ConcurrencyTest::test_parallel_asset_assignments_allow_only_one_active_holder` | **PASS** | Multi-proses MySQL 8.4 |
| `DB-07` | Item `QUANTITY` ditolak di `assets` | `AssetLifecycleTest::test_registering_quantity_item_as_asset_is_rejected` | **PASS** | `409 Conflict` |
| `DB-08` | Aset `RETIRED` ditolak di-assign | `MaintenanceAndReportTest::test_retired_asset_cannot_be_assigned_or_maintained` | **PASS** | `409 Conflict` |
| `DB-09` | FK invalid ditolak | `DatabaseSchemaTest::test_domain_schema_defines_expected_foreign_keys` | **PASS** | `ON DELETE RESTRICT` |
| `DB-10` | Pembatalan movement dua kali ditolak | `StockTransactionTest::test_adjustment_and_reversal_with_double_reversal_protection` | **PASS** | Single reversal |
| `DB-11` | Aset pernah dipakai ditolak soft delete | `AssetLifecycleTest::test_admin_can_soft_delete_unused_asset_only_and_used_asset_is_blocked` | **PASS** | `409 Conflict` |
| `DB-12` | Log tidak memuat password / token | `ApiContractAndSecurityTest::test_sensitive_fields_and_stack_traces_are_never_exposed_in_responses` | **PASS** | |
| `SD-01` | `DELETE` item tanpa histori mengisi `deleted_at` | `ItemSoftDeleteTest::test_admin_can_soft_delete_and_restore_unused_item_with_audit_logs` | **PASS** | |
| `SD-02` | `GET` item setelah delete → `404` & tersembunyi | `ApiContractAndSecurityTest::test_soft_deleted_records_return_404_on_normal_show_and_are_hidden_from_index` | **PASS** | |
| `SD-03` | Restore item oleh Admin + audit `RESTORE` | `ItemSoftDeleteTest::test_admin_can_soft_delete_and_restore_unused_item_with_audit_logs` | **PASS** | |
| `SD-04` | Delete item punya movement ditolak | `ItemSoftDeleteTest::test_cannot_delete_or_change_tracking_mode_of_item_with_history` | **PASS** | |
| `SD-05` | Login user soft-deleted ditolak + revoke token | `AuthTest::test_login_fails_for_soft_deleted_user`, `AuthTest::test_active_user_middleware_blocks_trashed_user` | **PASS** | |
| `SD-06` | Re-use SKU di Trash ditolak `UNIQUE` | `ItemSoftDeleteTest::test_trashed_item_sku_cannot_be_reused` | **PASS** | |
| `ST-01` | Issue melebihi saldo ditolak, saldo tetap | `StockTransactionTest::test_issue_exceeding_balance_is_rejected_with_409_and_balance_unchanged` | **PASS** | |
| `ST-02` | Transfer gagal di tengah → rollback semua | `TransactionAtomicityTest::test_stock_transfer_rolls_back_completely_when_movement_creation_fails` | **PASS** | |
| `ST-03` | Issue paralel tidak negatif / double spending | `ConcurrencyTest::test_parallel_stock_issues_never_oversell_or_produce_negative_balance` | **PASS** | |
| `AS-01` | Assign 2+ pegawai paralel → 1 sukses, lainnya ditolak | `ConcurrencyTest::test_parallel_asset_assignments_allow_only_one_active_holder` | **PASS** | |
| `AS-02` | Aset `RETIRED` di-assign ditolak | `AssetLifecycleTest::test_assigning_non_available_asset_is_rejected_with_409` | **PASS** | |
| `AUTH-01` | Akses tanpa sesi/token → `401` | `ApiContractAndSecurityTest::test_all_private_api_groups_return_401_json_when_unauthenticated` | **PASS** | |
| `AUTH-02` | `VIEWER` ubah master/stok/aset → `403` | `PolicyAuthorizationTest`, `StockTransactionTest`, `AssetLifecycleTest`, `MaintenanceAndReportTest` | **PASS** | |
| `AUTH-03` | User lokasi A akses lokasi B | — | **N/A** | Di luar baseline 16 tabel (`user_locations` belum diaktifkan pada rilis v1) |
| `AUTH-04` | CSRF tidak valid pada SPA → `419` | — | **Deferred to Tahap 10** | Sanctum SPA cookie/CSRF akan diaktifkan & diuji saat integrasi Vue/Vite |
| `API-01` | Payload invalid → `422` dengan pesan field | `AuthTest`, `MasterDataCrudTest`, `StockTransactionTest`, `AssetLifecycleTest`, `MaintenanceAndReportTest` | **PASS** | |
| `AU-01` | Log tidak memuat token/password | `MaintenanceAndReportTest::test_only_admin_can_read_audit_logs_and_no_sensitive_fields_exposed` | **PASS** | |
| `REPORT-01` | Saldo vs mutasi stok rekonsiliasi sama | `TransactionAtomicityTest::test_full_inventory_lifecycle_reconciliation_matches_across_multiple_locations` | **PASS** | `discrepancy = 0.000` |

---

## Daftar Defect & Resolusi

- **0 open critical/high defects.**
- Seluruh 109 test (768 assertions) lulus pada MySQL 8.4.3 (`it_inventory_test`) dan seluruh file terformat sesuai Laravel Pint.

---

## Keputusan Release Gate

**Status: `GO` untuk Tahap 10 (Frontend Vue 3 + Vite + SweetAlert2).**
