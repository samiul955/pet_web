-- Upgrade the earlier PetCare schema to match database/database.sql.
-- Back up the database before running this migration.
-- Run this while the target database is selected in phpMyAdmin.
-- Convert reviewer references only when the current FK points to shelter_staff.
SET @legacy_reviewer_fk = (
 SELECT CONSTRAINT_NAME
 FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA=DATABASE()
   AND TABLE_NAME='adoption_application'
   AND COLUMN_NAME='reviewed_by'
   AND REFERENCED_TABLE_NAME='shelter_staff'
 LIMIT 1
);
SET @ddl = IF(@legacy_reviewer_fk IS NULL,
 'SELECT 1',
 CONCAT('ALTER TABLE adoption_application DROP FOREIGN KEY `', REPLACE(@legacy_reviewer_fk, '`', '``'), '`'));
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Translate staff IDs only when the old staff_id relationship was present.
SET @ddl = IF(@legacy_reviewer_fk IS NULL,
 'SELECT 1',
 'UPDATE adoption_application aa JOIN shelter_staff ss ON ss.staff_id=aa.reviewed_by SET aa.reviewed_by=ss.user_id WHERE aa.reviewed_by IS NOT NULL');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Add the user relationship only if it is not already present.
SET @user_reviewer_fk = (
 SELECT CONSTRAINT_NAME
 FROM information_schema.KEY_COLUMN_USAGE
 WHERE TABLE_SCHEMA=DATABASE()
   AND TABLE_NAME='adoption_application'
   AND COLUMN_NAME='reviewed_by'
   AND REFERENCED_TABLE_NAME='user'
 LIMIT 1
);
SET @ddl = IF(@user_reviewer_fk IS NULL,
 'ALTER TABLE adoption_application ADD CONSTRAINT fk_adoption_application_reviewed_by_user FOREIGN KEY (reviewed_by) REFERENCES `user`(user_id)',
 'SELECT 1');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Remove legacy columns only when present, so a rerun does not fail here.
SET @drop_adopter_columns = (
 SELECT GROUP_CONCAT(CONCAT('DROP COLUMN `', COLUMN_NAME, '`') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adopter'
   AND COLUMN_NAME IN ('address','housing_type','experience_level','available_space')
);
SET @ddl = IF(@drop_adopter_columns IS NULL, 'SELECT 1', CONCAT('ALTER TABLE adopter ', @drop_adopter_columns));
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @drop_pet_columns = (
 SELECT GROUP_CONCAT(CONCAT('DROP COLUMN `', COLUMN_NAME, '`') ORDER BY ORDINAL_POSITION SEPARATOR ', ')
 FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pet'
   AND COLUMN_NAME IN ('category','image_path')
);
SET @ddl = IF(@drop_pet_columns IS NULL, 'SELECT 1', CONCAT('ALTER TABLE pet ', @drop_pet_columns));
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- The ER diagram models one optional preference record per adopter.
SET @preference_unique = (
 SELECT INDEX_NAME
 FROM information_schema.STATISTICS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='adopter_preference'
   AND COLUMN_NAME='adopter_id' AND NON_UNIQUE=0
 LIMIT 1
);
SET @ddl = IF(@preference_unique IS NULL,
 'ALTER TABLE adopter_preference ADD CONSTRAINT uq_adopter_preference_adopter UNIQUE (adopter_id)',
 'SELECT 1');
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
