-- =============================================================================
-- OMAH BAUT SEMARANG — DATABASE LEVEL ERROR LOG & AUDIT TRIGGERS
-- File      : db_trigger_error_log.sql
-- Target DB : MySQL 8.0+ / MariaDB 10.6+ (Schema: omah_baut_semarang)
-- Tabel Inti: ob_products, ob_reviews, ob_gallery_items, db_error_logs
-- =============================================================================
-- Catatan Arsitektur Penting (MySQL InnoDB):
-- Pada engine transaksional InnoDB, pemanggilan SIGNAL SQLSTATE '45000' di dalam
-- BEFORE TRIGGER akan membatalkan (rollback) seluruh statement TERMASUK perintah
-- INSERT ke tabel log di dalam trigger yang sama.
-- Oleh karena itu, trigger di bawah ini menerapkan pola "Preventive Guard +
-- Persistent Audit Log": nilai anomali dicegah/ditahan ke nilai valid sebelumnya
-- (self-healing) sehingga baris log pada `db_error_logs` tetap tersimpan permanen.
-- =============================================================================

-- 1. Pembuatan Tabel Pencatat Anomali Database (`db_error_logs`)
CREATE TABLE IF NOT EXISTS `db_error_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `trigger_name` VARCHAR(100) NOT NULL,
    `table_name` VARCHAR(100) NOT NULL,
    `operation` VARCHAR(20) NOT NULL COMMENT 'INSERT, UPDATE, atau DELETE',
    `record_id` VARCHAR(64) NULL DEFAULT NULL,
    `error_code` VARCHAR(50) NOT NULL,
    `severity` VARCHAR(20) NOT NULL DEFAULT 'ERROR' COMMENT 'WARNING, ERROR, atau CRITICAL',
    `error_message` TEXT NOT NULL,
    `old_payload` TEXT NULL DEFAULT NULL COMMENT 'Snapshot JSON data sebelum perubahan',
    `new_payload` TEXT NULL DEFAULT NULL COMMENT 'Snapshot JSON data percobaan perubahan',
    `db_user` VARCHAR(100) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_db_error_logs_trigger` (`trigger_name`),
    INDEX `idx_db_error_logs_table` (`table_name`),
    INDEX `idx_db_error_logs_code` (`error_code`),
    INDEX `idx_db_error_logs_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bersihkan trigger lama jika skrip dijalankan ulang (idempotent)
DROP TRIGGER IF EXISTS `trg_ob_products_before_insert_guard`;
DROP TRIGGER IF EXISTS `trg_ob_products_before_update_guard`;
DROP TRIGGER IF EXISTS `trg_ob_products_before_delete_audit`;
DROP TRIGGER IF EXISTS `trg_ob_reviews_before_insert_guard`;
DROP TRIGGER IF EXISTS `trg_ob_reviews_before_delete_audit`;

DELIMITER $$

-- =============================================================================
-- TRIGGER 1: Validasi & Pencegahan Harga Modal Negatif saat INSERT Produk Baru
-- =============================================================================
CREATE TRIGGER `trg_ob_products_before_insert_guard`
BEFORE INSERT ON `ob_products`
FOR EACH ROW
BEGIN
    IF NEW.avg_cost_price < 0 THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_products_before_insert_guard',
            'ob_products',
            'INSERT',
            NULL,
            'ERR_NEGATIVE_COST_PRICE',
            'ERROR',
            CONCAT('Percobaan INSERT produk "', COALESCE(NEW.name, ''), '" dengan harga modal negatif (', NEW.avg_cost_price, '). Nilai dikoreksi otomatis ke 0.00.'),
            NULL,
            JSON_OBJECT(
                'name', NEW.name,
                'category', NEW.category,
                'brand', NEW.brand,
                'attempted_avg_cost_price', NEW.avg_cost_price,
                'stock_status', NEW.stock_status
            ),
            CURRENT_USER(),
            NOW()
        );

        SET NEW.avg_cost_price = 0.00;
    END IF;
END$$

-- =============================================================================
-- TRIGGER 2: Guard Harga Modal, Nama Produk Kosong, & Log Stok Habis (SOLD OUT)
-- =============================================================================
CREATE TRIGGER `trg_ob_products_before_update_guard`
BEFORE UPDATE ON `ob_products`
FOR EACH ROW
BEGIN
    -- 2A. Cegah harga modal baut/produk diubah menjadi minus (< 0)
    IF NEW.avg_cost_price < 0 THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_products_before_update_guard',
            'ob_products',
            'UPDATE',
            CAST(OLD.id AS CHAR),
            'ERR_NEGATIVE_COST_PRICE',
            'ERROR',
            CONCAT('Anomali harga modal negatif pada produk "', OLD.name, '" (input: ', NEW.avg_cost_price, '). Harga modal ditahan pada nilai sebelumnya (', OLD.avg_cost_price, ').'),
            JSON_OBJECT('id', OLD.id, 'name', OLD.name, 'avg_cost_price', OLD.avg_cost_price, 'stock_status', OLD.stock_status),
            JSON_OBJECT('id', OLD.id, 'name', NEW.name, 'attempted_avg_cost_price', NEW.avg_cost_price, 'stock_status', NEW.stock_status),
            CURRENT_USER(),
            NOW()
        );

        SET NEW.avg_cost_price = OLD.avg_cost_price;

    -- 2B. Catat peringatan jika harga modal yang sudah terisi (> 0) di-reset menjadi 0
    ELSEIF OLD.avg_cost_price > 0 AND NEW.avg_cost_price = 0 THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_products_before_update_guard',
            'ob_products',
            'UPDATE',
            CAST(OLD.id AS CHAR),
            'WARN_ZERO_COST_PRICE',
            'WARNING',
            CONCAT('Harga modal produk "', OLD.name, '" diubah dari Rp ', OLD.avg_cost_price, ' menjadi Rp 0.00.'),
            JSON_OBJECT('id', OLD.id, 'avg_cost_price', OLD.avg_cost_price),
            JSON_OBJECT('id', OLD.id, 'avg_cost_price', NEW.avg_cost_price),
            CURRENT_USER(),
            NOW()
        );
    END IF;

    -- 2C. Cegah pengosongan nama produk master katalog
    IF TRIM(COALESCE(NEW.name, '')) = '' THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_products_before_update_guard',
            'ob_products',
            'UPDATE',
            CAST(OLD.id AS CHAR),
            'ERR_EMPTY_PRODUCT_NAME',
            'ERROR',
            CONCAT('Percobaan mengosongkan nama produk ID ', OLD.id, '. Nama lama "', OLD.name, '" dipertahankan.'),
            JSON_OBJECT('id', OLD.id, 'name', OLD.name),
            JSON_OBJECT('id', OLD.id, 'attempted_name', NEW.name),
            CURRENT_USER(),
            NOW()
        );

        SET NEW.name = OLD.name;
    END IF;

    -- 2D. Catat peringatan operasional saat status stok produk berubah menjadi SOLD OUT ('habis')
    IF OLD.stock_status <> 'habis' AND NEW.stock_status = 'habis' THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_products_before_update_guard',
            'ob_products',
            'UPDATE',
            CAST(OLD.id AS CHAR),
            'WARN_PRODUCT_SOLD_OUT',
            'WARNING',
            CONCAT('Stok produk "', OLD.name, '" berubah dari "', OLD.stock_status, '" menjadi "habis" (SOLD OUT).'),
            JSON_OBJECT('id', OLD.id, 'name', OLD.name, 'stock_status', OLD.stock_status),
            JSON_OBJECT('id', OLD.id, 'name', NEW.name, 'stock_status', NEW.stock_status),
            CURRENT_USER(),
            NOW()
        );
    END IF;
END$$

-- =============================================================================
-- TRIGGER 3: Audit Snapshot saat Data Master Produk Katalog Dihapus (DELETE)
-- =============================================================================
CREATE TRIGGER `trg_ob_products_before_delete_audit`
BEFORE DELETE ON `ob_products`
FOR EACH ROW
BEGIN
    INSERT INTO `db_error_logs` (
        `trigger_name`, `table_name`, `operation`, `record_id`,
        `error_code`, `severity`, `error_message`,
        `old_payload`, `new_payload`, `db_user`, `created_at`
    ) VALUES (
        'trg_ob_products_before_delete_audit',
        'ob_products',
        'DELETE',
        CAST(OLD.id AS CHAR),
        'CRITICAL_PRODUCT_DELETED',
        'CRITICAL',
        CONCAT('Penghapusan data master produk katalog: "', OLD.name, '" (merek: ', OLD.brand, ', kategori: ', OLD.category, ').'),
        JSON_OBJECT(
            'id', OLD.id,
            'name', OLD.name,
            'category', OLD.category,
            'brand', OLD.brand,
            'stock_status', OLD.stock_status,
            'avg_cost_price', OLD.avg_cost_price
        ),
        NULL,
        CURRENT_USER(),
        NOW()
    );
END$$

-- =============================================================================
-- TRIGGER 4: Validasi Rentang Bintang Review Pelanggan (1 s.d. 5)
-- =============================================================================
CREATE TRIGGER `trg_ob_reviews_before_insert_guard`
BEFORE INSERT ON `ob_reviews`
FOR EACH ROW
BEGIN
    IF NEW.rating < 1 OR NEW.rating > 5 THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_reviews_before_insert_guard',
            'ob_reviews',
            'INSERT',
            NULL,
            'ERR_INVALID_REVIEW_RATING',
            'ERROR',
            CONCAT('Input rating ulasan tidak valid (', NEW.rating, ') dari "', COALESCE(NEW.name, ''), '". Rating dinormalkan ke rentang 1-5.'),
            NULL,
            JSON_OBJECT('name', NEW.name, 'attempted_rating', NEW.rating, 'source', NEW.source),
            CURRENT_USER(),
            NOW()
        );

        SET NEW.rating = IF(NEW.rating < 1, 1, 5);
    END IF;
END$$

-- =============================================================================
-- TRIGGER 5: Audit Penghapusan Review Pelanggan yang Sudah Disetujui (Approved)
-- =============================================================================
CREATE TRIGGER `trg_ob_reviews_before_delete_audit`
BEFORE DELETE ON `ob_reviews`
FOR EACH ROW
BEGIN
    IF OLD.status = 'approved' THEN
        INSERT INTO `db_error_logs` (
            `trigger_name`, `table_name`, `operation`, `record_id`,
            `error_code`, `severity`, `error_message`,
            `old_payload`, `new_payload`, `db_user`, `created_at`
        ) VALUES (
            'trg_ob_reviews_before_delete_audit',
            'ob_reviews',
            'DELETE',
            CAST(OLD.id AS CHAR),
            'WARN_APPROVED_REVIEW_DELETED',
            'WARNING',
            CONCAT('Ulasan pelanggan yang sudah tayang (approved) dari "', OLD.name, '" (rating: ', OLD.rating, ') telah dihapus.'),
            JSON_OBJECT(
                'id', OLD.id,
                'name', OLD.name,
                'rating', OLD.rating,
                'comment', OLD.comment,
                'status', OLD.status
            ),
            NULL,
            CURRENT_USER(),
            NOW()
        );
    END IF;
END$$

DELIMITER ;

-- =============================================================================
-- CONTOH SKENARIO PENGUJIAN TRIGGER (Jalankan Manual di MySQL Client / phpMyAdmin)
-- =============================================================================
-- 1) Uji harga modal negatif pada produk ID 1 (akan ditahan & tercatat di db_error_logs):
--    UPDATE ob_products SET avg_cost_price = -25000 WHERE id = 1;
--
-- 2) Uji perubahan status stok produk menjadi habis / SOLD OUT:
--    UPDATE ob_products SET stock_status = 'habis' WHERE id = 1;
--    UPDATE ob_products SET stock_status = 'ready' WHERE id = 1;
--
-- 3) Uji rating review di luar batas (misal rating = 9):
--    INSERT INTO ob_reviews (name, rating, comment, source, status, reviewed_at, created_at, updated_at)
--    VALUES ('Penguji Trigger', 9, 'Uji batas rating database trigger', 'website', 'pending', NOW(), NOW(), NOW());
--
-- 4) Lihat seluruh hasil rekaman anomali pada tabel db_error_logs:
--    SELECT id, trigger_name, operation, record_id, error_code, severity, error_message, created_at
--    FROM db_error_logs ORDER BY id DESC;
-- =============================================================================
