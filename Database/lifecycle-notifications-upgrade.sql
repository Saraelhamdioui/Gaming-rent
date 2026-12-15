-- Migration idempotente pour les notifications d'annonces, réservations et évaluations.
USE gamingrent;

SET @notification_announcement_nullable = (
    SELECT IS_NULLABLE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'annonce_id'
);
SET @notification_announcement_ddl = IF(
    @notification_announcement_nullable = 'NO',
    'ALTER TABLE notification MODIFY COLUMN annonce_id INT NULL',
    'SELECT 1'
);
PREPARE allow_null_announcement FROM @notification_announcement_ddl;
EXECUTE allow_null_announcement;
DEALLOCATE PREPARE allow_null_announcement;

SET @has_notification_reservation = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'reservation_id'
);
SET @notification_reservation_ddl = IF(
    @has_notification_reservation = 0,
    'ALTER TABLE notification ADD COLUMN reservation_id INT NULL AFTER annonce_id',
    'SELECT 1'
);
PREPARE add_notification_reservation FROM @notification_reservation_ddl;
EXECUTE add_notification_reservation;
DEALLOCATE PREPARE add_notification_reservation;

SET @notification_type_data_type = (
    SELECT DATA_TYPE
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'type'
);
SET @notification_type_length = (
    SELECT COALESCE(CHARACTER_MAXIMUM_LENGTH, 0)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'type'
);
SET @notification_type_ddl = IF(
    @notification_type_data_type <> 'varchar' OR @notification_type_length < 48,
    'ALTER TABLE notification MODIFY COLUMN type VARCHAR(48) NOT NULL',
    'SELECT 1'
);
PREPARE expand_notification_type FROM @notification_type_ddl;
EXECUTE expand_notification_type;
DEALLOCATE PREPARE expand_notification_type;

SET @has_notification_event_key = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'event_key'
);
SET @notification_event_key_length = (
    SELECT COALESCE(CHARACTER_MAXIMUM_LENGTH, 0)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'event_key'
);
SET @notification_event_key_ddl = IF(
    @has_notification_event_key = 0,
    'ALTER TABLE notification ADD COLUMN event_key VARCHAR(160) NULL AFTER type',
    IF(
        @notification_event_key_length < 160,
        'ALTER TABLE notification MODIFY COLUMN event_key VARCHAR(160) NULL',
        'SELECT 1'
    )
);
PREPARE add_notification_event_key FROM @notification_event_key_ddl;
EXECUTE add_notification_event_key;
DEALLOCATE PREPARE add_notification_event_key;

SET @has_notification_email = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'email_envoye_le'
);
SET @notification_email_ddl = IF(
    @has_notification_email = 0,
    'ALTER TABLE notification ADD COLUMN email_envoye_le DATETIME NULL AFTER lue',
    'SELECT 1'
);
PREPARE add_notification_email FROM @notification_email_ddl;
EXECUTE add_notification_email;
DEALLOCATE PREPARE add_notification_email;

SET @has_notification_event_index = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND INDEX_NAME = 'uq_notification_event'
);
SET @notification_event_index_ddl = IF(
    @has_notification_event_index = 0,
    'ALTER TABLE notification ADD UNIQUE KEY uq_notification_event (utilisateur_id, event_key)',
    'SELECT 1'
);
PREPARE add_notification_event_index FROM @notification_event_index_ddl;
EXECUTE add_notification_event_index;
DEALLOCATE PREPARE add_notification_event_index;

SET @has_notification_unread_index = (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND INDEX_NAME = 'idx_notification_user_unread'
);
SET @notification_unread_index_ddl = IF(
    @has_notification_unread_index = 0,
    'ALTER TABLE notification ADD INDEX idx_notification_user_unread (utilisateur_id, lue, date_envoi)',
    'SELECT 1'
);
PREPARE add_notification_unread_index FROM @notification_unread_index_ddl;
EXECUTE add_notification_unread_index;
DEALLOCATE PREPARE add_notification_unread_index;

SET @has_notification_reservation_fk = (
    SELECT COUNT(*)
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'notification'
      AND COLUMN_NAME = 'reservation_id'
      AND REFERENCED_TABLE_NAME = 'reservation'
);
SET @notification_reservation_fk_ddl = IF(
    @has_notification_reservation_fk = 0,
    'ALTER TABLE notification ADD CONSTRAINT fk_notification_reservation FOREIGN KEY (reservation_id) REFERENCES reservation(id) ON DELETE CASCADE',
    'SELECT 1'
);
PREPARE add_notification_reservation_fk FROM @notification_reservation_fk_ddl;
EXECUTE add_notification_reservation_fk;
DEALLOCATE PREPARE add_notification_reservation_fk;
