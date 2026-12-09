<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations for Application Error Logs and Database Trigger Anomaly Logs.
     */
    public function up(): void
    {
        if (! Schema::hasTable('ob_app_error_logs')) {
            Schema::create('ob_app_error_logs', function (Blueprint $table) {
                $table->id();
                $table->string('level', 20)->default('error')->index();
                $table->string('http_method', 10)->nullable();
                $table->string('endpoint', 500)->nullable()->index();
                $table->unsignedSmallInteger('status_code')->default(500)->index();
                $table->string('exception_class', 255)->nullable();
                $table->text('message');
                $table->string('file_path', 500)->nullable();
                $table->unsignedInteger('line_number')->nullable();
                $table->longText('stack_trace')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->json('context')->nullable();
                $table->timestamp('logged_at')->useCurrent()->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('db_error_logs')) {
            Schema::create('db_error_logs', function (Blueprint $table) {
                $table->id();
                $table->string('trigger_name', 100)->index();
                $table->string('table_name', 100)->index();
                $table->string('operation', 20);
                $table->string('record_id', 64)->nullable();
                $table->string('error_code', 50)->index();
                $table->string('severity', 20)->default('ERROR');
                $table->text('error_message');
                $table->text('old_payload')->nullable();
                $table->text('new_payload')->nullable();
                $table->string('db_user', 100)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        $this->installDatabaseTriggers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->dropDatabaseTriggers();
        Schema::dropIfExists('db_error_logs');
        Schema::dropIfExists('ob_app_error_logs');
    }

    /**
     * Install database-level triggers on MySQL/MariaDB and SQLite (gracefully skipped if unsupported, e.g. TiDB).
     */
    private function installDatabaseTriggers(): void
    {
        $driver = DB::getDriverName();

        try {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->dropDatabaseTriggers();

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_before_insert_guard
                    BEFORE INSERT ON ob_products
                    FOR EACH ROW
                    BEGIN
                        IF NEW.avg_cost_price < 0 THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_products_before_insert_guard', 'ob_products', 'INSERT', NULL,
                                'ERR_NEGATIVE_COST_PRICE', 'ERROR',
                                CONCAT('Percobaan INSERT produk \"', COALESCE(NEW.name, ''), '\" dengan avg_cost_price negatif (', NEW.avg_cost_price, '). Nilai dikoreksi ke 0.00.'),
                                NULL,
                                JSON_OBJECT('name', NEW.name, 'category', NEW.category, 'attempted_avg_cost_price', NEW.avg_cost_price, 'stock_status', NEW.stock_status),
                                CURRENT_USER(), NOW()
                            );
                            SET NEW.avg_cost_price = 0.00;
                        END IF;
                    END
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_before_update_guard
                    BEFORE UPDATE ON ob_products
                    FOR EACH ROW
                    BEGIN
                        IF NEW.avg_cost_price < 0 THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS CHAR),
                                'ERR_NEGATIVE_COST_PRICE', 'ERROR',
                                CONCAT('Anomali harga modal negatif pada produk \"', OLD.name, '\" (input: ', NEW.avg_cost_price, '). Nilai ditahan pada ', OLD.avg_cost_price, '.'),
                                JSON_OBJECT('id', OLD.id, 'name', OLD.name, 'avg_cost_price', OLD.avg_cost_price, 'stock_status', OLD.stock_status),
                                JSON_OBJECT('id', OLD.id, 'name', NEW.name, 'attempted_avg_cost_price', NEW.avg_cost_price, 'stock_status', NEW.stock_status),
                                CURRENT_USER(), NOW()
                            );
                            SET NEW.avg_cost_price = OLD.avg_cost_price;
                        ELSEIF OLD.avg_cost_price > 0 AND NEW.avg_cost_price = 0 THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS CHAR),
                                'WARN_ZERO_COST_PRICE', 'WARNING',
                                CONCAT('Harga modal produk \"', OLD.name, '\" diubah dari ', OLD.avg_cost_price, ' menjadi 0.00.'),
                                JSON_OBJECT('id', OLD.id, 'avg_cost_price', OLD.avg_cost_price),
                                JSON_OBJECT('id', OLD.id, 'avg_cost_price', NEW.avg_cost_price),
                                CURRENT_USER(), NOW()
                            );
                        END IF;

                        IF TRIM(COALESCE(NEW.name, '')) = '' THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS CHAR),
                                'ERR_EMPTY_PRODUCT_NAME', 'ERROR',
                                CONCAT('Percobaan mengosongkan nama produk ID ', OLD.id, '. Nama lama dipertahankan.'),
                                JSON_OBJECT('id', OLD.id, 'name', OLD.name),
                                JSON_OBJECT('id', OLD.id, 'attempted_name', NEW.name),
                                CURRENT_USER(), NOW()
                            );
                            SET NEW.name = OLD.name;
                        END IF;

                        IF OLD.stock_status <> 'habis' AND NEW.stock_status = 'habis' THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS CHAR),
                                'WARN_PRODUCT_SOLD_OUT', 'WARNING',
                                CONCAT('Status stok produk \"', OLD.name, '\" berubah dari ', OLD.stock_status, ' menjadi habis (SOLD OUT).'),
                                JSON_OBJECT('id', OLD.id, 'stock_status', OLD.stock_status),
                                JSON_OBJECT('id', OLD.id, 'stock_status', NEW.stock_status),
                                CURRENT_USER(), NOW()
                            );
                        END IF;
                    END
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_before_delete_audit
                    BEFORE DELETE ON ob_products
                    FOR EACH ROW
                    BEGIN
                        INSERT INTO db_error_logs (
                            trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                        ) VALUES (
                            'trg_ob_products_before_delete_audit', 'ob_products', 'DELETE', CAST(OLD.id AS CHAR),
                            'CRITICAL_PRODUCT_DELETED', 'CRITICAL',
                            CONCAT('Penghapusan data master produk penting: \"', OLD.name, '\" (kategori: ', OLD.category, ').'),
                            JSON_OBJECT('id', OLD.id, 'name', OLD.name, 'category', OLD.category, 'brand', OLD.brand, 'stock_status', OLD.stock_status, 'avg_cost_price', OLD.avg_cost_price),
                            NULL,
                            CURRENT_USER(), NOW()
                        );
                    END
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_reviews_before_insert_guard
                    BEFORE INSERT ON ob_reviews
                    FOR EACH ROW
                    BEGIN
                        IF NEW.rating < 1 OR NEW.rating > 5 THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_reviews_before_insert_guard', 'ob_reviews', 'INSERT', NULL,
                                'ERR_INVALID_REVIEW_RATING', 'ERROR',
                                CONCAT('Anomali rating review di luar batas 1-5 (input: ', NEW.rating, ') dari \"', COALESCE(NEW.name, ''), '\". Nilai dinormalkan.'),
                                NULL,
                                JSON_OBJECT('name', NEW.name, 'attempted_rating', NEW.rating),
                                CURRENT_USER(), NOW()
                            );
                            SET NEW.rating = IF(NEW.rating < 1, 1, 5);
                        END IF;
                    END
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_reviews_before_delete_audit
                    BEFORE DELETE ON ob_reviews
                    FOR EACH ROW
                    BEGIN
                        IF OLD.status = 'approved' THEN
                            INSERT INTO db_error_logs (
                                trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                            ) VALUES (
                                'trg_ob_reviews_before_delete_audit', 'ob_reviews', 'DELETE', CAST(OLD.id AS CHAR),
                                'WARN_APPROVED_REVIEW_DELETED', 'WARNING',
                                CONCAT('Penghapusan ulasan pelanggan berstatus approved dari \"', OLD.name, '\" (rating: ', OLD.rating, ').'),
                                JSON_OBJECT('id', OLD.id, 'name', OLD.name, 'rating', OLD.rating, 'comment', OLD.comment, 'status', OLD.status),
                                NULL,
                                CURRENT_USER(), NOW()
                            );
                        END IF;
                    END
                ");
            } elseif ($driver === 'sqlite') {
                $this->dropDatabaseTriggers();

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_after_update_negative_price
                    AFTER UPDATE ON ob_products
                    FOR EACH ROW
                    WHEN NEW.avg_cost_price < 0
                    BEGIN
                        INSERT INTO db_error_logs (
                            trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                        ) VALUES (
                            'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS TEXT),
                            'ERR_NEGATIVE_COST_PRICE', 'ERROR',
                            'Anomali harga modal negatif pada produk ' || OLD.name || ' (input: ' || NEW.avg_cost_price || '). Nilai dikembalikan ke ' || OLD.avg_cost_price || '.',
                            json_object('id', OLD.id, 'name', OLD.name, 'avg_cost_price', OLD.avg_cost_price),
                            json_object('id', OLD.id, 'attempted_avg_cost_price', NEW.avg_cost_price),
                            'sqlite', CURRENT_TIMESTAMP
                        );
                        UPDATE ob_products SET avg_cost_price = OLD.avg_cost_price WHERE id = OLD.id;
                    END;
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_after_update_soldout
                    AFTER UPDATE ON ob_products
                    FOR EACH ROW
                    WHEN OLD.stock_status <> 'habis' AND NEW.stock_status = 'habis'
                    BEGIN
                        INSERT INTO db_error_logs (
                            trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                        ) VALUES (
                            'trg_ob_products_before_update_guard', 'ob_products', 'UPDATE', CAST(OLD.id AS TEXT),
                            'WARN_PRODUCT_SOLD_OUT', 'WARNING',
                            'Status stok produk ' || OLD.name || ' berubah menjadi habis (SOLD OUT).',
                            json_object('id', OLD.id, 'stock_status', OLD.stock_status),
                            json_object('id', OLD.id, 'stock_status', NEW.stock_status),
                            'sqlite', CURRENT_TIMESTAMP
                        );
                    END;
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_products_before_delete_audit
                    BEFORE DELETE ON ob_products
                    FOR EACH ROW
                    BEGIN
                        INSERT INTO db_error_logs (
                            trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                        ) VALUES (
                            'trg_ob_products_before_delete_audit', 'ob_products', 'DELETE', CAST(OLD.id AS TEXT),
                            'CRITICAL_PRODUCT_DELETED', 'CRITICAL',
                            'Penghapusan data master produk penting: ' || OLD.name,
                            json_object('id', OLD.id, 'name', OLD.name, 'category', OLD.category, 'brand', OLD.brand, 'stock_status', OLD.stock_status, 'avg_cost_price', OLD.avg_cost_price),
                            NULL,
                            'sqlite', CURRENT_TIMESTAMP
                        );
                    END;
                ");

                DB::unprepared("
                    CREATE TRIGGER trg_ob_reviews_before_delete_audit
                    BEFORE DELETE ON ob_reviews
                    FOR EACH ROW
                    WHEN OLD.status = 'approved'
                    BEGIN
                        INSERT INTO db_error_logs (
                            trigger_name, table_name, operation, record_id, error_code, severity, error_message, old_payload, new_payload, db_user, created_at
                        ) VALUES (
                            'trg_ob_reviews_before_delete_audit', 'ob_reviews', 'DELETE', CAST(OLD.id AS TEXT),
                            'WARN_APPROVED_REVIEW_DELETED', 'WARNING',
                            'Penghapusan ulasan pelanggan berstatus approved dari ' || OLD.name,
                            json_object('id', OLD.id, 'name', OLD.name, 'rating', OLD.rating, 'status', OLD.status),
                            NULL,
                            'sqlite', CURRENT_TIMESTAMP
                        );
                    END;
                ");
            }
        } catch (\Throwable) {
            // Silently skip trigger installation on distributed engines (e.g. TiDB Serverless) that do not support SQL triggers.
        }
    }

    private function dropDatabaseTriggers(): void
    {
        foreach ([
            'trg_ob_products_before_insert_guard',
            'trg_ob_products_before_update_guard',
            'trg_ob_products_after_update_negative_price',
            'trg_ob_products_after_update_soldout',
            'trg_ob_products_before_delete_audit',
            'trg_ob_reviews_before_insert_guard',
            'trg_ob_reviews_before_delete_audit',
        ] as $trigger) {
            try {
                DB::unprepared("DROP TRIGGER IF EXISTS {$trigger}");
            } catch (\Throwable) {
                // Ignore if trigger or engine support is unavailable.
            }
        }
    }
};
