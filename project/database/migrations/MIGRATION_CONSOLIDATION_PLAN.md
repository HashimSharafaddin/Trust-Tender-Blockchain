# Migration Consolidation Plan

## Goal
End with **only** `create_*` migrations that reflect the current final schema. All alter/update migrations will be merged into the corresponding create file, then redundant files deleted.

---

## Table-by-Table Analysis

### 1. **users** (0001_01_01_000000_create_users_table.php)
- **Creates:** `users`, `password_reset_tokens`, `sessions`
- **Alters:** None.
- **Action:** Keep as-is (no consolidation needed).

---

### 2. **admin_roles** (0003_01_01_000003_create_admin_roles_table.php)
- **Creates:** `admin_roles`
- **Alters:** None.
- **Action:** Keep as-is.

---

### 3. **admins** (0004_01_01_000004_create_admins_table.php)
- **Creates:** `admins` with `role_id` and FK to `admin_roles`.
- **Alters:**
  - `0012_01_01_000012_remove_role_id_foreign_key_from_admins.php` → **drops** FK on `role_id` (column stays).
- **Final state:** `role_id` remains as `unsignedBigInteger()->nullable()` with **no** foreign key.
- **Action:** In create_admins: keep `role_id` but remove `->constrained('admin_roles')` (i.e. no FK). Delete 0012_remove_role_id_foreign_key.

---

### 4. **clients** (0005_01_01_000005_create_clients_table.php)
- **Creates:** base clients columns.
- **Alters:**
  - `2025_01_02_000000_add_blockchain_columns_to_tables.php` → `public_key` (text, nullable).
  - `2026_01_26_000001_add_evm_wallet_columns_to_clients_and_contractors.php` → `evm_address` (string 42), `evm_encrypted_private_key` (text).
  - `2026_01_31_130000_update_schema_audit_cleanup.php` → **drops** `wallet_address`, `encrypted_private_key` (so we do **not** add them).
- **Final columns:** id, email, **public_key**, **evm_address**, **evm_encrypted_private_key**, password, phone_number, mobile_number, address, person_name, company_name, license_number, remember_token, verification_status, verified_at, logo, timestamps.
- **Action:** Merge public_key, evm_address, evm_encrypted_private_key into create_clients. Do not add wallet_address or encrypted_private_key.

---

### 5. **contractors** (0006_01_01_000006_create_contractors_table.php)
- **Creates:** base contractors columns.
- **Alters:**
  - `0012_01_01_000012_add_logo_to_contractors_table.php` → `logo` (string, nullable).
  - `2025_12_28_173317_add_logo_to_contractors_table.php` → **no-op** (empty body).
  - `2025_01_02_000000_add_blockchain_columns_to_tables.php` → `public_key` (text, nullable).
  - `2026_01_26_000001_add_evm_wallet_columns_to_clients_and_contractors.php` → `evm_address`, `evm_encrypted_private_key`.
  - Audit cleanup → drops `wallet_address`, `encrypted_private_key` (do not add).
- **Final columns:** id, person_name, email, **public_key**, **evm_address**, **evm_encrypted_private_key**, password, remember_token, phone_number, mobile_number, address, company_name, license_number, verification_status, verified_at, status, **logo**, timestamps.
- **Action:** Merge logo, public_key, evm_address, evm_encrypted_private_key into create_contractors.

---

### 6. **projects** (0007_01_01_000007_create_projects_table.php)
- **Creates:** projects (already has open_tx_hash, winner_tx_hash, project_info_hash in current create).
- **Alters:**
  - `0014_01_01_000014_add_sub_category_to_projects_table.php` → `sub_category` (string, nullable).
  - `0015_01_01_000015_add_condition_fields_to_projects_table.php` → `condition_fields` (text, nullable).
  - `0016_01_01_000016_add_min_amount_max_amount_major_to_projects_table.php` → `min_amount`, `max_amount` (double), `major` (string).
  - `2025_01_02_000000_add_blockchain_columns_to_tables.php` → `on_chain_id` (unsignedBigInteger), `transaction_hash` (string).
  - `2025_01_03_000001_update_projects_status_to_integer.php` → `status` as **integer** (default 1).
  - `2026_01_31_120000_add_project_info_hash_to_projects_table.php` → project_info_hash (already in create).
  - `2026_01_31_130000_update_schema_audit_cleanup.php` → **drops** `details`; ensures open_tx_hash, winner_tx_hash (already in create).
- **Final state:** No `details` column. status = integer. All other columns from create + sub_category, condition_fields, min_amount, max_amount, major, on_chain_id, transaction_hash.
- **Action:** Merge all into create_projects: add sub_category, condition_fields, min_amount, max_amount, major, on_chain_id, transaction_hash; set status to integer; do not add details.

---

### 7. **bids** (0009_01_01_000009_create_bids_table.php)
- **Creates:** bids (has encrypted_key as string, technical_status boolean, status integer(0)).
- **Alters:**
  - `0017_01_01_000017_add_conditions_to_bids_table.php` → `conditions` (text, nullable).
  - `0018_01_01_000018_add_amount_to_bids_table.php` → `amount` (double, nullable).
  - `2025_01_02_000000_add_blockchain_columns_to_tables.php` → `on_chain_hash`, `transaction_hash`, `encryption_iv`.
  - `2025_01_03_000002_update_bids_technical_status_to_integer.php` → `technical_status` as **integer** (default 0).
  - `2026_01_20_000001_add_technical_hash_to_bids_table.php` → `technical_hash` (string 255, nullable).
  - `2026_01_27_161600_modify_encrypted_key_column_in_bids_table.php` → `encrypted_key` as **text**.
  - Audit cleanup → ensures chain_block_number (already in create); drops submission_time (do not add); status INT default 0.
- **Final state:** conditions, amount, on_chain_hash, transaction_hash, encryption_iv, technical_status integer, technical_hash, encrypted_key text; no submission_time; status integer default 0.
- **Action:** Merge all into create_bids.

---

### 8. **archived_documents** (0010_01_01_000010_create_archived_documents_table.php)
- **Alters:** None.
- **Action:** Keep as-is.

---

### 9. **notifications** (0011_01_01_000011_create_notifications_table.php)
- **Creates:** notifications with `data` as json.
- **Alters:** `0013_01_01_000013_change_notifications_data_to_text.php` → `data` as **text**.
- **Action:** In create_notifications, define `data` as `$table->text('data')` (not json). Delete 0013.

---

### 10. **project_id_sequence** (2026_01_31_000001_create_project_id_sequence_table.php)
- **Creates:** `project_id_sequence` (single column next_id). Inserts initial row from max(projects.id)+1.
- **Alters:** None.
- **Action:** Keep as-is (single create, no merges).

---

### 11. **Dropped / No table**
- `2026_01_31_130000_update_schema_audit_cleanup.php` → **drops** table `smart_contracts`. So we do **not** have a create for smart_contracts. No action except to reflect in consolidated creates (no smart_contracts table).

---

## Creation Order (for FK constraints)
1. users, password_reset_tokens, sessions  
2. admin_roles  
3. admins  
4. clients  
5. contractors  
6. projects  
7. bids  
8. archived_documents  
9. notifications  
10. project_id_sequence  

---

## Files to Merge Into (update in place)
| File | Updates |
|------|--------|
| 0001_01_01_000000_create_users_table.php | None |
| 0003_01_01_000003_create_admin_roles_table.php | None |
| 0004_01_01_000004_create_admins_table.php | Remove FK on role_id (keep column) |
| 0005_01_01_000005_create_clients_table.php | Add public_key, evm_address, evm_encrypted_private_key |
| 0006_01_01_000006_create_contractors_table.php | Add logo, public_key, evm_address, evm_encrypted_private_key |
| 0007_01_01_000007_create_projects_table.php | Add sub_category, condition_fields, min_amount, max_amount, major, on_chain_id, transaction_hash; status integer |
| 0009_01_01_000009_create_bids_table.php | Add conditions, amount, on_chain_hash, transaction_hash, encryption_iv, technical_hash; technical_status integer; encrypted_key text |
| 0010_01_01_000010_create_archived_documents_table.php | None |
| 0011_01_01_000011_create_notifications_table.php | data as text |
| 2026_01_31_000001_create_project_id_sequence_table.php | None |

---

## Redundant Files (to delete after consolidation)
- 0012_01_01_000012_add_logo_to_contractors_table.php  
- 0012_01_01_000012_remove_role_id_foreign_key_from_admins.php  
- 0013_01_01_000013_change_notifications_data_to_text.php  
- 0014_01_01_000014_add_sub_category_to_projects_table.php  
- 0015_01_01_000015_add_condition_fields_to_projects_table.php  
- 0016_01_01_000016_add_min_amount_max_amount_major_to_projects_table.php  
- 0017_01_01_000017_add_conditions_to_bids_table.php  
- 0018_01_01_000018_add_amount_to_bids_table.php  
- 2025_01_02_000000_add_blockchain_columns_to_tables.php  
- 2025_01_03_000001_update_projects_status_to_integer.php  
- 2025_01_03_000002_update_bids_technical_status_to_integer.php  
- 2025_12_28_173317_add_logo_to_contractors_table.php  
- 2026_01_20_000001_add_technical_hash_to_bids_table.php  
- 2026_01_26_000001_add_evm_wallet_columns_to_clients_and_contractors.php  
- 2026_01_27_161600_modify_encrypted_key_column_in_bids_table.php  
- 2026_01_31_120000_add_project_info_hash_to_projects_table.php  
- 2026_01_31_130000_update_schema_audit_cleanup.php  

---

## Implementation steps
1. Update each create migration with the consolidated schema above.  
2. Delete the redundant migration files listed.  
3. Run `php artisan migrate:fresh` (or deploy to fresh DB) to verify.
