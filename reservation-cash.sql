-- MariaDB, existing Admin V2 database. Run before uploading the updated PHP.
-- Preserve the original reference and room for receipts after operational deletion.
ALTER TABLE cash_entries
    ADD COLUMN IF NOT EXISTS archived_reference VARCHAR(24) CHARACTER SET ascii COLLATE ascii_bin NULL,
    ADD COLUMN IF NOT EXISTS archived_room VARCHAR(24) CHARACTER SET ascii NULL;
