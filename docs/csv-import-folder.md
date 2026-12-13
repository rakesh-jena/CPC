# CPC CSV folder import

The Artisan command reads private CSV files from `storage/app/cpc-imports`.
These files are outside the public web directory.

## Folder structure

```text
storage/app/cpc-imports/
├── biodata/
├── education/
├── work-history/
├── inferred-data/
├── network/
└── archive/
```

Put one or more `.csv` files in the matching folder. The command accepts the
five supplied formatted CSV templates. Keep their column names and column
order unchanged; the command checks each template's header fingerprint before
it accepts a file.

## Commands

From the Laravel project root:

```bash
# Create folders and validate every CSV; does not change the database.
php artisan cpc:import-csv

# Validate only Biodata.
php artisan cpc:import-csv biodata

# Import all validated CSVs in one database transaction.
php artisan cpc:import-csv --commit

# Import only Work History.
php artisan cpc:import-csv work-history --commit

# Replace existing career/education/inferred/network rows for the leader IDs
# present in those files, instead of updating matching records.
php artisan cpc:import-csv all --replace-related --commit
```

The default is always a dry run. A successful `--commit` archives the source
files under `storage/app/cpc-imports/archive`. If validation or the database
write fails, the database transaction is rolled back and source files remain
in their original folders.

## Important safeguards

- Do not put files in `public/`; the import directory is private.
- Back up MySQL before the first production import.
- Run the command first without `--commit` and inspect every validation result.
- Related datasets must reference existing leaders, or leaders included in the
  Biodata folder when running the full import.
- `--replace-related` is destructive for the related tables and should only
  be used when the incoming files are complete replacements for those leaders.
- The current command deliberately rejects reordered or renamed CSV headers.
  Update the command's approved template fingerprint and field mapping before
  using a changed CSV format.
