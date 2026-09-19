# Unified Data Jemaat and Ignite Service

## Implemented structure

Personal information is stored in `jemaat`. Data Jemaat, Blesscomn membership, the two PA roles, and Ignite attendance reuse its ID. Only `nama` and `wilayah_id` are required for a new person. Phone numbers are normalized for matching and are deliberately not unique.

```mermaid
erDiagram
    wilayahs ||--o{ users : assigns
    wilayahs ||--o{ jemaat : owns
    jemaat ||--o{ blesscomn_memberships : membership_history
    blesscomns ||--o{ blesscomn_memberships : has_members
    jemaat ||--o{ pa_relationships : disciple
    jemaat ||--o{ pa_relationships : mentor
    jemaat ||--o{ data_pembimbing : role_and_legacy_aliases
    jemaat ||--o{ data_anak_pa : role_and_legacy_aliases
    data_pembimbing ||--o{ laporan_pa : reports
    laporan_pa ||--o{ laporan_pa_anak_pa : participants
    data_anak_pa ||--o{ laporan_pa_anak_pa : participates
    ignite_sessions ||--o{ ignite_attendances : attendance
    jemaat ||--o{ ignite_attendances : attends
    ignite_sessions ||--o{ ignite_submissions : regional_completion
    pending_registrations ||--o{ ignite_pending_attendances : provisional_attendance
    postal_locations ||--o{ ignite_attendances : historical_location
```

The nullable `active=1` column and unique `(jemaat_id, active)` indexes enforce one current Blesscomn membership and one main mentor. Ending an assignment sets `active=NULL` and `ended_at`, preserving previous assignments. A person can be both Anak PA and Pembimbing. Mentorship cannot contain a self-reference or cycle. `active_identity=1` identifies the current legacy role record; additional old role IDs remain available for report history.

Legacy personal columns remain frozen snapshots. Role accessors read Jemaat after mapping, and PA forms only select identities and manage ministry data. The cached wilayah/Blesscomn/mentor IDs on role records are synchronized for existing report and filter compatibility. Existing report URLs and all participant pivot IDs remain intact.

Blesscomn creation and split forms create the group, then open its membership page to choose a leader, assistant and members from Jemaat. Leader names are read from linked identities. Historical text references remain readable until migrated.

## Permissions

`RegionScoped` applies the authenticated API user's wilayah to list, search, route binding, nested relationship and record queries. PA role ownership follows the person's current Jemaat wilayah, including historic aliases. Ignite individual access also follows current ownership, while attendance retains the recorded wilayah and postal location.

`RegionalAccess` rejects inactive/unassigned users and forged relationship IDs before mutations. Every non-superadmin role, including `admin_pusat`, requires a wilayah. Operator input retains Blesscomn attendance and PA-report permissions. Viewers retain scoped read access. Jemaat and Ignite writes require administrators. Only superadmins manage global accounts, wilayah/books, postal reference imports, identity reconciliation, and shared session metadata.

Dashboard aggregate queries deliberately remove the region scope only where the result is reduced to numbers. Personal highlights and recent activities remain scoped. Ignite analytics likewise return aggregates only. Never remove the scope from an endpoint returning individual model records.

## Registration and attendance

Use **Cari Jemaat → Gunakan Jemaat yang Sudah Ada → Tambah Jemaat**. Same-name people are distinguished with their Jemaat ID, wilayah and optional contact/birth date. Local possible matches require an explicit distinct-person confirmation. Matching names or contacts never merge identities automatically.

Cross-wilayah matches produce a separate pending intake. Regional users cannot retrieve candidate names, contacts, or IDs. Different intakes are not collapsed by name/phone. A request UUID makes retries of the same submission idempotent. Pending attendance remains editable until a superadmin resolves the intake. Resolution links to an existing identity without transferring ownership, or approves a new identity. Duplicate visits consolidate with logical OR of presence; source pending attendance and audit entries are retained.

Each Asia/Jakarta calendar date has one shared session. Initial opening snapshots the expected wilayah submissions. Reopening a historical session does not silently add newly created regions; an explicitly participating region can be added. Superadmins may change the session name. Dates cannot be moved onto another session.

Attendance uses per-person PUTs with `hadir` and `version`. An identical retry returns the saved result; a stale conflicting edit returns HTTP 409. Saves never replace another person's row. The database identity lock serializes graph changes, reconciliation, transfers, attendance updates and completion. This is intentionally simple for the present app size; profile contention before scaling it to very large simultaneous events.

Each real correction clears the applicable regional completion and advances its revision. **Selesai mencatat** requires the displayed revision, so another administrator's intervening edit cannot be silently marked reviewed. “Belum ditandai” does not assert absence. Historical records for archived people can still be corrected; adding a new attendance entry requires restoring the profile.

## Metrics

- **Total kunjungan:** confirmed attendance visits on completed services within the date range and optional historical wilayah filter.
- **Jemaat unik:** distinct confirmed Jemaat IDs among those visits.
- **Rata-rata per ibadah:** visits divided by completed services, including completed services with zero attendance.
- **Pertumbuhan:** percent change in that average versus the preceding calendar month/year for full calendar periods; custom periods use an immediately preceding interval of equal length. Undefined when the previous average is zero or either period lacks completed services.
- **Incomplete services:** separate provisional visit counts, excluded from main totals. The trend still shows them with an asterisk.
- **Pending registrations:** provisional visits shown separately and excluded until identity resolution.
- **Average age:** whole-year age at the selected period end, once per unique attendee with known DOB. Coverage includes the known count and percentage.
- **Wilayah and domicile:** visit counts using attendance snapshots; changing current identity ownership/address does not rewrite them.
- **Pertama tercatat:** earliest available confirmed attendance date, not a first-time-visitor claim.

Trend dates link to the attendance page; its individual records remain subject to regional permissions. Maps and actual first-visit retention are deliberately deferred.

## Postal CSV

The superadmin page **Referensi Kode Pos** imports a complete local reference snapshot with UTF-8 headers:

```csv
kode_pos,kelurahan_desa,kecamatan,kota_kabupaten,provinsi
```

A postcode may have multiple matching villages, requiring explicit selection. Import validation is atomic. Identical files are idempotent. Locations are immutable and deduplicated; `postal_import_locations` records each version's membership. Lookups use the latest imported snapshot, while old IDs remain available for historical attendance. Unknown postcodes may be saved without a location. No address is inferred or invented.

## Controlled migration and rollout

The code and automated tests do not modify the configured live database. Before production rollout, rehearse these steps on a restored MySQL copy using the same server version as production. SQLite tests cover schema rollback/reapply and migration preservation, but do not substitute for a production MySQL restore or concurrent-worker rehearsal.

1. Install locked dependencies (`composer install`, `npm ci`), build the frontend, and take a full database backup using the deployment's authenticated backup mechanism. Store it outside the repository/web root. Verify that the backup restores successfully into an isolated database. Record its path and checksum. Do not use demo seeding on production.
2. During a controlled write pause (`php artisan down`, stop background writers), apply the additive schema with `php artisan migrate --force`. Keep the old application release and the verified pre-change backup available. MySQL DDL is not fully transactional, so rehearse schema application on the restored copy first.
3. Produce the inventory into a protected local file:

   ```sh
   php artisan jemaat:migrate --inventory=/secure/path/jemaat-mapping.json
   ```

   The inventory includes every Pembimbing/Anak PA row, including archived rows, and named Blesscomn leader/assistant references. `possible_matches` are suggestions only. By default every separate source remains a separate identity. There is no inferred general Blesscomn member roster.

4. A superadmin reviews the JSON. Each `identities` entry contains:
   - `key`: stable unique mapping key; `sources`: original `table:id` references.
   - `profile`: chosen canonical identity and wilayah.
   - `blesscomn_id`, `blesscomn_role`: explicitly chosen current assignment, or `null` for no current membership.
   - `mentor_key`: another reviewed identity key, or `null`.
   - `current_pembimbing_id`, `current_anak_pa_id`: which original active role records are current when several source records map to one identity.

   Combining identities requires moving their source references into one entry, retaining a single key, and updating every referring `mentor_key`. Resolve differing wilayah, group, mentor, and personal-information values explicitly. Clear obsolete assignments on archived sources; their original values are preserved in `jemaat_legacy_links.snapshot`. A source must appear exactly once. Choose only active groups and nonarchived current role IDs. Set `reviewed: true` only after all choices are approved.

5. Run the dry run and inspect its reconciliation report:

   ```sh
   php artisan jemaat:migrate --mapping=/secure/path/jemaat-mapping.json
   ```

   It executes the mapping inside a transaction and rolls it back. It verifies original PA record IDs, frozen personal fields, books, soft-deletion state, full report rows and every participant-pivot row. Proposed generated IDs in a dry run may differ when committed on MySQL. The report from the committed run is authoritative.

6. Commit the approved mapping while writes remain paused:

   ```sh
   php artisan jemaat:migrate --mapping=/secure/path/jemaat-mapping.json --apply --approved-by=SUPERADMIN_ID --backup=/secure/path/verified-backup.sql
   ```

   The command requires an existing superadmin, a reviewed mapping and a nonempty backup file. It records mapping/backup checksums, source-to-Jemaat IDs and reconciliation results. This verifies the supplied file exists; the successful restore rehearsal is an operational responsibility. The same mapping can be rerun without creating identities or changing newer ministry assignments. A different subsequent mapping is rejected for separate review.

7. Assign each non-superadmin account its wilayah in **Pengguna** before restoring access. Import the verified local postal dataset. Validate representative reports, member profiles, dual roles and counts against the reviewed report. Start with a limited set of wilayah administrators, then resume service with `php artisan up` after reconciliation and access checks pass.

**Rollback:** Before accepting new writes, restore the verified pre-change database backup and the prior app release together, then verify legacy report/pivot counts. A schema `down()` rehearsal exists in the automated tests, but using it after new Jemaat/Ignite writes would discard those new tables. If writes have resumed, keep the application paused, export/reconcile new entries and audits, and use a reviewed recovery plan; do not blindly roll back or rerun seeds. Legacy Blesscomn FK columns remain nullable after schema rollback so their existing values are preserved.

## Validation

Run:

```sh
php artisan test --compact
npx tsc --noEmit
npm run build
```

Tests cover original API workflows adapted to shared identity, scoped roles and forged IDs, simultaneous PA roles, optional Blesscomn membership, assignment history and cycles, same-name distinct people, request idempotency, pending consolidation, stale attendance/completion conflicts, transfer/history access, postal versions and atomic failure, metric reconciliation, reviewed backfill, repeatability and schema rollback/reapply. PHP 8.5 emits a pre-existing Collision `ReflectionMethod::setAccessible` deprecation; it does not fail assertions.

Browser checks use a separate synthetic SQLite preview: newcomer registration with attendance, reuse in Anak PA, completion and reopening after correction, regional-only checklists, aggregate charts, and responsive layout at 390px. Production MySQL concurrency and backup restore remain rollout checks.
