<?php

declare(strict_types=1);

namespace Bookowl\Demo;

/**
 * Migration — ánh xạ specs/data-models.md §5 sang MySQL (chính) / SQLite (fallback).
 * Trong repo thật: SchemaMigrationManager quét database/migrations/ và chạy qua
 * MigrationInterface. Ở demo, DDL gộp trong một file cho gọn.
 *
 * Bảng dùng trong demo (4 luồng cốt lõi specs §5):
 *   §5.1 pw_posts, pw_post_book, bow_inventory_items, pw_post_bw_order, bow_order_items,
 *        bow_order_events, bow_conversations, bow_messages, bow_notifications, bow_stream_events
 *   §5.2 pw_post_bw_auction, bw_bids
 *   §5.4 bow_ai_rules, bow_ai_templates, bow_ai_cache, bow_ai_feedback
 *
 * Quy ước kiểu (data-models.md §1):
 *   - Tiền tệ DECIMAL(15,2) — nhưng VND là số nguyên, lưu BIGINT để tránh tràn số
 *   - Timestamp DATETIME mặc định CURRENT_TIMESTAMP
 *   - JSON: JSON (MySQL 8) / TEXT (SQLite)
 */
final class Migrator
{
    public static function migrate(Db $db): void
    {
        foreach (self::statements($db) as $sql) {
            $db->pdo()->exec($sql);
        }
    }

    public static function isInstalled(Db $db): bool
    {
        $table = $db->isMySql() ? 'bow_users' : 'bow_users';

        $row = $db->isMySql()
            ? $db->first('SELECT table_name AS t FROM information_schema.tables
                          WHERE table_schema = :db AND table_name = :t LIMIT 1',
                ['db' => Config::dbName(), 't' => $table])
            : $db->first("SELECT name AS t FROM sqlite_master WHERE type='table' AND name = :t LIMIT 1",
                ['t' => $table]);

        return $row !== null;
    }

    public static function reset(Db $db): void
    {
        $db->truncate(self::tables());
    }

    /** @return list<string> thứ tự xóa: con trước cha */
    public static function tables(): array
    {
        return [
            'bow_stream_events', 'bow_ai_feedback', 'bow_ai_cache', 'bow_ai_templates', 'bow_ai_rules',
            'bow_book_vectors',
            'bw_bids', 'pw_post_bw_auction',
            'bow_order_events', 'bow_order_merges', 'bow_order_items', 'pw_post_bw_order',
            'bow_messages', 'bow_conversations', 'bow_notifications',
            'bow_inventory_logs', 'bow_inventory_lots', 'bow_inventory_items',
            'bow_social_counts', 'bow_reactions', 'bow_comments', 'bow_follows', 'bow_club_members',
            'pw_term_relationships', 'pw_terms', 'pw_post_bw_post', 'pw_post_book',
            'bow_role_caps', 'bow_sellers', 'bow_users', 'pw_postmeta', 'pw_posts',
        ];
    }

    /** @return list<string> */
    private static function statements(Db $db): array
    {
        return $db->isMySql() ? self::mysqlStatements() : self::sqliteStatements();
    }

    /** @return list<string> */
    private static function mysqlStatements(): array
    {
        return [
            // ── PrestoCMS core: pw_posts ───────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS pw_posts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                post_type VARCHAR(30) NOT NULL,
                post_status VARCHAR(20) NOT NULL DEFAULT "publish",
                post_title TEXT NOT NULL,
                post_name VARCHAR(191) NOT NULL DEFAULT "",
                post_content MEDIUMTEXT NOT NULL,
                post_excerpt TEXT NOT NULL,
                post_author BIGINT UNSIGNED NOT NULL DEFAULT 0,
                post_parent BIGINT UNSIGNED NOT NULL DEFAULT 0,
                menu_order INT NOT NULL DEFAULT 0,
                post_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                post_modified DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                compact_meta JSON NULL,
                PRIMARY KEY (id),
                KEY pw_posts_type_status (post_type, post_status, post_date DESC),
                UNIQUE KEY pw_posts_name_type (post_name, post_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // attachment: PrestoWorld không có bảng media riêng (data-models §5.11)
            'CREATE TABLE IF NOT EXISTS pw_postmeta (
                post_id BIGINT UNSIGNED NOT NULL,
                meta_key VARCHAR(191) NOT NULL,
                meta_value LONGTEXT NULL,
                KEY pw_postmeta_post_key (post_id, meta_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── post type book → pw_post_book ─────────────────────────────────
            'CREATE TABLE IF NOT EXISTS pw_post_book (
                post_id BIGINT UNSIGNED NOT NULL,
                sku VARCHAR(60) NULL,
                isbn13 VARCHAR(20) NULL,
                author_name VARCHAR(191) NOT NULL DEFAULT "",
                publisher VARCHAR(191) NULL,
                pages INT NULL,
                language VARCHAR(10) NOT NULL DEFAULT "vi",
                condition_slug VARCHAR(30) NOT NULL DEFAULT "new",
                cover_attachment BIGINT UNSIGNED NULL,
                description MEDIUMTEXT NULL,
                sample_excerpt MEDIUMTEXT NULL,
                published_year SMALLINT NULL,
                rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00,
                rating_count INT NOT NULL DEFAULT 0,
                sold_count INT NOT NULL DEFAULT 0,
                PRIMARY KEY (post_id),
                KEY pw_post_book_isbn (isbn13),
                KEY pw_post_book_author (author_name)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS pw_terms (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                taxonomy VARCHAR(50) NOT NULL,
                slug VARCHAR(191) NOT NULL,
                name VARCHAR(191) NOT NULL,
                parent BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `count` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY pw_terms_tax_slug (taxonomy, slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS pw_term_relationships (
                post_id BIGINT UNSIGNED NOT NULL,
                term_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (post_id, term_id),
                KEY pw_term_relationships_term (term_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── bow_users / bow_role_caps (§5.1) ──────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_users (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                username VARCHAR(60) NOT NULL,
                display_name VARCHAR(191) NOT NULL,
                email VARCHAR(191) NOT NULL,
                phone VARCHAR(20) NULL,
                avatar_attachment BIGINT UNSIGNED NULL,
                role VARCHAR(30) NOT NULL DEFAULT "reader",
                status VARCHAR(20) NOT NULL DEFAULT "active",
                password_hash VARCHAR(255) NOT NULL DEFAULT "",
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY bow_users_username (username),
                UNIQUE KEY bow_users_email (email),
                KEY bow_users_phone (phone)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_role_caps (
                role VARCHAR(30) NOT NULL,
                capability VARCHAR(60) NOT NULL,
                PRIMARY KEY (role, capability)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── bow_sellers (§5.2) ────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_sellers (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                shop_name VARCHAR(191) NOT NULL,
                slug VARCHAR(191) NOT NULL,
                bio TEXT NULL,
                logo_attachment BIGINT UNSIGNED NULL,
                cover_attachment BIGINT UNSIGNED NULL,
                city VARCHAR(100) NULL,
                phone VARCHAR(20) NULL,
                zalo VARCHAR(60) NULL,
                facebook VARCHAR(191) NULL,
                instagram VARCHAR(191) NULL,
                tiktok VARCHAR(191) NULL,
                shopee VARCHAR(191) NULL,
                rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00,
                rating_count INT NOT NULL DEFAULT 0,
                response_rate INT NOT NULL DEFAULT 0,
                is_verified TINYINT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT "active",
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY bow_sellers_user (user_id),
                UNIQUE KEY bow_sellers_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS pw_post_bw_post (
                post_id BIGINT UNSIGNED NOT NULL,
                book_id BIGINT UNSIGNED NULL,
                action_type VARCHAR(30) NOT NULL DEFAULT "discussion",
                club_id BIGINT UNSIGNED NULL,
                category_tag VARCHAR(60) NULL,
                media_attachment BIGINT UNSIGNED NULL,
                PRIMARY KEY (post_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── bow_social_* (§5.3) ───────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_social_counts (
                object_type VARCHAR(30) NOT NULL,
                object_id BIGINT UNSIGNED NOT NULL,
                metric VARCHAR(20) NOT NULL,
                value INT NOT NULL DEFAULT 0,
                PRIMARY KEY (object_type, object_id, metric)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_reactions (
                object_type VARCHAR(30) NOT NULL,
                object_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                kind VARCHAR(10) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (object_type, object_id, user_id, kind)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_comments (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                object_type VARCHAR(30) NOT NULL,
                object_id BIGINT UNSIGNED NOT NULL,
                parent_id BIGINT UNSIGNED NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                body TEXT NOT NULL,
                like_count INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT "approved",
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_comments_object (object_type, object_id, status, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_follows (
                target_type VARCHAR(20) NOT NULL,
                target_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (target_type, target_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_club_members (
                club_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT "member",
                joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (club_id, user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_notifications (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                type VARCHAR(20) NOT NULL,
                title VARCHAR(191) NOT NULL,
                body TEXT NULL,
                object_type VARCHAR(30) NULL,
                object_id BIGINT UNSIGNED NULL,
                actor_id BIGINT UNSIGNED NULL,
                is_read TINYINT NOT NULL DEFAULT 0,
                read_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_notifications_user (user_id, is_read, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.4 Đấu giá ──────────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS pw_post_bw_auction (
                post_id BIGINT UNSIGNED NOT NULL,
                seller_id BIGINT UNSIGNED NOT NULL,
                book_id BIGINT UNSIGNED NULL,
                current_price BIGINT NOT NULL DEFAULT 0,
                starting_price BIGINT NOT NULL DEFAULT 0,
                min_bid_step BIGINT NOT NULL DEFAULT 10000,
                reserve_estimate BIGINT NULL,
                starts_at DATETIME NULL,
                ends_at DATETIME NOT NULL,
                status VARCHAR(20) NOT NULL DEFAULT "upcoming",
                winner_user_id BIGINT UNSIGNED NULL,
                bids_count INT NOT NULL DEFAULT 0,
                bidders_count INT NOT NULL DEFAULT 0,
                PRIMARY KEY (post_id),
                KEY pw_post_bw_auction_status (status, ends_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bw_bids (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                auction_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                amount BIGINT NOT NULL,
                max_amount BIGINT NULL,
                placed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                is_auto TINYINT NOT NULL DEFAULT 0,
                is_winning TINYINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY bw_bids_auction (auction_id, amount DESC, id DESC),
                UNIQUE KEY bw_bids_unique (auction_id, user_id, amount)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.5 Đơn hàng ─────────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS pw_post_bw_order (
                post_id BIGINT UNSIGNED NOT NULL,
                seller_id BIGINT UNSIGNED NULL,
                order_code VARCHAR(40) NOT NULL,
                buyer_user_id BIGINT UNSIGNED NULL,
                status VARCHAR(20) NOT NULL DEFAULT "pending",
                channel VARCHAR(20) NOT NULL DEFAULT "bookowl",
                conversation_id BIGINT UNSIGNED NULL,
                recipient_name VARCHAR(191) NOT NULL DEFAULT "",
                recipient_phone VARCHAR(20) NOT NULL DEFAULT "",
                recipient_address VARCHAR(500) NOT NULL DEFAULT "",
                payment_method VARCHAR(20) NOT NULL DEFAULT "cod",
                subtotal BIGINT NOT NULL DEFAULT 0,
                shipping_fee BIGINT NOT NULL DEFAULT 0,
                discount BIGINT NOT NULL DEFAULT 0,
                total_amount BIGINT NOT NULL DEFAULT 0,
                is_paid TINYINT NOT NULL DEFAULT 0,
                notes TEXT NULL,
                shipping_code VARCHAR(60) NULL,
                shipping_carrier VARCHAR(60) NULL,
                drafted_by_bookowl TINYINT NOT NULL DEFAULT 0,
                ai_confidence JSON NULL,
                hold_until VARCHAR(40) NULL,
                hold_reason VARCHAR(40) NULL,
                hold_notes VARCHAR(500) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (post_id),
                UNIQUE KEY pw_post_bw_order_code (order_code),
                KEY pw_post_bw_order_seller (seller_id, status, post_id),
                KEY pw_post_bw_order_buyer (buyer_user_id, post_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_order_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                book_id BIGINT UNSIGNED NULL,
                title_snapshot VARCHAR(500) NOT NULL,
                cover_snapshot BIGINT UNSIGNED NULL,
                unit_price BIGINT NOT NULL DEFAULT 0,
                quantity INT NOT NULL DEFAULT 1,
                line_total BIGINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY bow_order_items_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_order_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                actor_type VARCHAR(20) NOT NULL DEFAULT "system",
                actor_id BIGINT UNSIGNED NULL,
                type VARCHAR(40) NOT NULL,
                payload JSON NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_order_events_order (order_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_order_merges (
                parent_order_id BIGINT UNSIGNED NOT NULL,
                child_order_id BIGINT UNSIGNED NOT NULL,
                merged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                merged_by BIGINT UNSIGNED NULL,
                PRIMARY KEY (parent_order_id, child_order_id),
                UNIQUE KEY bow_order_merges_child (child_order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.6 Kho hàng ─────────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_inventory_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                seller_id BIGINT UNSIGNED NOT NULL,
                book_id BIGINT UNSIGNED NULL,
                sku VARCHAR(60) NOT NULL,
                condition_slug VARCHAR(30) NOT NULL DEFAULT "new",
                quantity INT NOT NULL DEFAULT 0,
                reserved_quantity INT NOT NULL DEFAULT 0,
                unit_price BIGINT NOT NULL DEFAULT 0,
                location VARCHAR(100) NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY bow_inventory_seller_sku (seller_id, sku),
                KEY bow_inventory_book (book_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_inventory_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                inventory_id BIGINT UNSIGNED NOT NULL,
                delta INT NOT NULL,
                reason VARCHAR(100) NOT NULL,
                actor_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_inventory_logs_item (inventory_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_inventory_lots (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                seller_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(191) NOT NULL,
                weight_kg DECIMAL(10,3) NOT NULL DEFAULT 0.000,
                price_per_kg BIGINT NOT NULL DEFAULT 0,
                total_price BIGINT NOT NULL DEFAULT 0,
                estimated_books INT NOT NULL DEFAULT 0,
                received_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                note TEXT NULL,
                PRIMARY KEY (id),
                KEY bow_inventory_lots_seller (seller_id, received_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.7 Chat đa kênh ─────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_conversations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                channel VARCHAR(20) NOT NULL,
                channel_account_id VARCHAR(191) NULL,
                external_thread_id VARCHAR(191) NULL,
                customer_user_id BIGINT UNSIGNED NULL,
                customer_name VARCHAR(191) NOT NULL DEFAULT "",
                customer_phone VARCHAR(20) NULL,
                customer_email VARCHAR(191) NULL,
                customer_address VARCHAR(500) NULL,
                social_handle VARCHAR(191) NULL,
                seller_id BIGINT UNSIGNED NOT NULL,
                linked_order_id BIGINT UNSIGNED NULL,
                unread_count INT NOT NULL DEFAULT 0,
                tags JSON NULL,
                is_online TINYINT NOT NULL DEFAULT 0,
                last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_conversations_seller (seller_id, last_message_at DESC),
                UNIQUE KEY bow_conversations_external (channel, external_thread_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_messages (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                conversation_id BIGINT UNSIGNED NOT NULL,
                sender_type VARCHAR(20) NOT NULL,
                sender_id BIGINT UNSIGNED NULL,
                body TEXT NOT NULL,
                media_attachment BIGINT UNSIGNED NULL,
                message_type VARCHAR(20) NOT NULL DEFAULT "text",
                linked_order_id BIGINT UNSIGNED NULL,
                draft_payload JSON NULL,
                order_action_type VARCHAR(30) NULL,
                is_read TINYINT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_messages_conv (conversation_id, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.10 Realtime ─────────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_stream_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                channel VARCHAR(100) NOT NULL,
                event_type VARCHAR(40) NOT NULL,
                payload JSON NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_stream_events_channel (channel, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            // ── §5.9 Engine AI ────────────────────────────────────────────────
            'CREATE TABLE IF NOT EXISTS bow_ai_rules (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                rule_key VARCHAR(191) NOT NULL,
                mode VARCHAR(20) NULL,
                kind VARCHAR(20) NOT NULL,
                pattern TEXT NOT NULL,
                weight DECIMAL(4,2) NOT NULL DEFAULT 1.00,
                enabled TINYINT NOT NULL DEFAULT 1,
                notes VARCHAR(255) NULL,
                PRIMARY KEY (id),
                UNIQUE KEY bow_ai_rules_key (rule_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_ai_templates (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                template_key VARCHAR(191) NOT NULL,
                mode VARCHAR(20) NOT NULL,
                intent VARCHAR(40) NOT NULL,
                text TEXT NOT NULL,
                slots JSON NULL,
                weight DECIMAL(4,2) NOT NULL DEFAULT 1.00,
                enabled TINYINT NOT NULL DEFAULT 1,
                PRIMARY KEY (id),
                UNIQUE KEY bow_ai_templates_key (template_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_ai_cache (
                cache_key VARCHAR(191) NOT NULL,
                mode VARCHAR(20) NOT NULL,
                payload JSON NOT NULL,
                ruleset_version VARCHAR(20) NOT NULL DEFAULT "1.0.0",
                hit_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at DATETIME NOT NULL,
                PRIMARY KEY (cache_key),
                KEY bow_ai_cache_expiry (mode, expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_ai_feedback (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                mode VARCHAR(20) NOT NULL,
                input_hash VARCHAR(64) NOT NULL,
                output_hash VARCHAR(64) NOT NULL,
                rating VARCHAR(20) NOT NULL,
                corrected_payload JSON NULL,
                actor_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY bow_ai_feedback_hash (mode, input_hash)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',

            'CREATE TABLE IF NOT EXISTS bow_book_vectors (
                book_id BIGINT UNSIGNED NOT NULL,
                genre_vector JSON NOT NULL,
                price_bucket INT NOT NULL DEFAULT 0,
                rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
                vector_version VARCHAR(20) NOT NULL DEFAULT "1.0.0",
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (book_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        ];
    }

    /** @return list<string> */
    private static function sqliteStatements(): array
    {
        return [
            'CREATE TABLE IF NOT EXISTS pw_posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                post_type TEXT NOT NULL,
                post_status TEXT NOT NULL DEFAULT "publish",
                post_title TEXT NOT NULL DEFAULT "",
                post_name TEXT NOT NULL DEFAULT "",
                post_content TEXT NOT NULL DEFAULT "",
                post_excerpt TEXT NOT NULL DEFAULT "",
                post_author INTEGER NOT NULL DEFAULT 0,
                post_parent INTEGER NOT NULL DEFAULT 0,
                menu_order INTEGER NOT NULL DEFAULT 0,
                post_date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                post_modified TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                compact_meta TEXT
            )',
            'CREATE INDEX IF NOT EXISTS pw_posts_type_status ON pw_posts (post_type, post_status, post_date DESC)',
            'CREATE UNIQUE INDEX IF NOT EXISTS pw_posts_name_type ON pw_posts (post_name, post_type)',
            'CREATE TABLE IF NOT EXISTS pw_postmeta (
                post_id INTEGER NOT NULL,
                meta_key TEXT NOT NULL,
                meta_value TEXT
            )',
            'CREATE INDEX IF NOT EXISTS pw_postmeta_post_key ON pw_postmeta (post_id, meta_key)',
            'CREATE TABLE IF NOT EXISTS pw_post_book (
                post_id INTEGER PRIMARY KEY,
                sku TEXT, isbn13 TEXT, author_name TEXT NOT NULL DEFAULT "",
                publisher TEXT, pages INTEGER, language TEXT DEFAULT "vi",
                condition_slug TEXT NOT NULL DEFAULT "new", cover_attachment INTEGER,
                description TEXT, sample_excerpt TEXT, published_year INTEGER,
                rating_avg REAL NOT NULL DEFAULT 0, rating_count INTEGER NOT NULL DEFAULT 0,
                sold_count INTEGER NOT NULL DEFAULT 0
            )',
            'CREATE INDEX IF NOT EXISTS pw_post_book_isbn ON pw_post_book (isbn13)',
            'CREATE INDEX IF NOT EXISTS pw_post_book_author ON pw_post_book (author_name)',
            'CREATE TABLE IF NOT EXISTS pw_terms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                taxonomy TEXT NOT NULL, slug TEXT NOT NULL, name TEXT NOT NULL,
                parent INTEGER NOT NULL DEFAULT 0, "count" INTEGER NOT NULL DEFAULT 0
            )',
            'CREATE UNIQUE INDEX IF NOT EXISTS pw_terms_tax_slug ON pw_terms (taxonomy, slug)',
            'CREATE TABLE IF NOT EXISTS pw_term_relationships (
                post_id INTEGER NOT NULL, term_id INTEGER NOT NULL, PRIMARY KEY (post_id, term_id)
            )',
            'CREATE TABLE IF NOT EXISTS bow_users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE, display_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE, phone TEXT, avatar_attachment INTEGER,
                role TEXT NOT NULL DEFAULT "reader", status TEXT NOT NULL DEFAULT "active",
                password_hash TEXT NOT NULL DEFAULT "",
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE TABLE IF NOT EXISTS bow_role_caps (role TEXT NOT NULL, capability TEXT NOT NULL, PRIMARY KEY (role, capability))',
            'CREATE TABLE IF NOT EXISTS bow_sellers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE, shop_name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE,
                bio TEXT, logo_attachment INTEGER, cover_attachment INTEGER, city TEXT,
                phone TEXT, zalo TEXT, facebook TEXT, instagram TEXT, tiktok TEXT, shopee TEXT,
                rating_avg REAL NOT NULL DEFAULT 0, rating_count INTEGER NOT NULL DEFAULT 0,
                response_rate INTEGER NOT NULL DEFAULT 0, is_verified INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT "active",
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE TABLE IF NOT EXISTS pw_post_bw_post (
                post_id INTEGER PRIMARY KEY, book_id INTEGER, action_type TEXT NOT NULL DEFAULT "discussion",
                club_id INTEGER, category_tag TEXT, media_attachment INTEGER
            )',
            'CREATE TABLE IF NOT EXISTS bow_social_counts (
                object_type TEXT NOT NULL, object_id INTEGER NOT NULL, metric TEXT NOT NULL,
                value INTEGER NOT NULL DEFAULT 0, PRIMARY KEY (object_type, object_id, metric)
            )',
            'CREATE TABLE IF NOT EXISTS bow_reactions (
                object_type TEXT NOT NULL, object_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
                kind TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (object_type, object_id, user_id, kind)
            )',
            'CREATE TABLE IF NOT EXISTS bow_comments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                object_type TEXT NOT NULL, object_id INTEGER NOT NULL, parent_id INTEGER,
                user_id INTEGER NOT NULL, body TEXT NOT NULL, like_count INTEGER NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT "approved",
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_comments_object ON bow_comments (object_type, object_id, status, id)',
            'CREATE TABLE IF NOT EXISTS bow_follows (
                target_type TEXT NOT NULL, target_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (target_type, target_id, user_id)
            )',
            'CREATE TABLE IF NOT EXISTS bow_club_members (
                club_id INTEGER NOT NULL, user_id INTEGER NOT NULL, role TEXT NOT NULL DEFAULT "member",
                joined_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (club_id, user_id)
            )',
            'CREATE TABLE IF NOT EXISTS bow_notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL, type TEXT NOT NULL, title TEXT NOT NULL, body TEXT,
                object_type TEXT, object_id INTEGER, actor_id INTEGER, is_read INTEGER NOT NULL DEFAULT 0,
                read_at TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_notifications_user ON bow_notifications (user_id, is_read, id)',
            'CREATE TABLE IF NOT EXISTS pw_post_bw_auction (
                post_id INTEGER PRIMARY KEY, seller_id INTEGER NOT NULL, book_id INTEGER,
                current_price INTEGER NOT NULL DEFAULT 0, starting_price INTEGER NOT NULL DEFAULT 0,
                min_bid_step INTEGER NOT NULL DEFAULT 10000, reserve_estimate INTEGER,
                starts_at TEXT, ends_at TEXT NOT NULL, status TEXT NOT NULL DEFAULT "upcoming",
                winner_user_id INTEGER, bids_count INTEGER NOT NULL DEFAULT 0, bidders_count INTEGER NOT NULL DEFAULT 0
            )',
            'CREATE INDEX IF NOT EXISTS pw_post_bw_auction_status ON pw_post_bw_auction (status, ends_at)',
            'CREATE TABLE IF NOT EXISTS bw_bids (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                auction_id INTEGER NOT NULL, user_id INTEGER NOT NULL, amount INTEGER NOT NULL,
                max_amount INTEGER, placed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                is_auto INTEGER NOT NULL DEFAULT 0, is_winning INTEGER NOT NULL DEFAULT 0
            )',
            'CREATE INDEX IF NOT EXISTS bw_bids_auction ON bw_bids (auction_id, amount DESC, id DESC)',
            'CREATE UNIQUE INDEX IF NOT EXISTS bw_bids_unique ON bw_bids (auction_id, user_id, amount)',
            'CREATE TABLE IF NOT EXISTS pw_post_bw_order (
                post_id INTEGER PRIMARY KEY, seller_id INTEGER, order_code TEXT NOT NULL UNIQUE,
                buyer_user_id INTEGER, status TEXT NOT NULL DEFAULT "pending",
                channel TEXT NOT NULL DEFAULT "bookowl", conversation_id INTEGER,
                recipient_name TEXT NOT NULL DEFAULT "", recipient_phone TEXT NOT NULL DEFAULT "",
                recipient_address TEXT NOT NULL DEFAULT "", payment_method TEXT NOT NULL DEFAULT "cod",
                subtotal INTEGER NOT NULL DEFAULT 0, shipping_fee INTEGER NOT NULL DEFAULT 0,
                discount INTEGER NOT NULL DEFAULT 0, total_amount INTEGER NOT NULL DEFAULT 0,
                is_paid INTEGER NOT NULL DEFAULT 0, notes TEXT, shipping_code TEXT, shipping_carrier TEXT,
                drafted_by_bookowl INTEGER NOT NULL DEFAULT 0, ai_confidence TEXT,
                hold_until TEXT, hold_reason TEXT, hold_notes TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS pw_post_bw_order_seller ON pw_post_bw_order (seller_id, status, post_id)',
            'CREATE INDEX IF NOT EXISTS pw_post_bw_order_buyer ON pw_post_bw_order (buyer_user_id, post_id)',
            'CREATE TABLE IF NOT EXISTS bow_order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, book_id INTEGER,
                title_snapshot TEXT NOT NULL, cover_snapshot INTEGER,
                unit_price INTEGER NOT NULL DEFAULT 0, quantity INTEGER NOT NULL DEFAULT 1,
                line_total INTEGER NOT NULL DEFAULT 0
            )',
            'CREATE INDEX IF NOT EXISTS bow_order_items_order ON bow_order_items (order_id)',
            'CREATE TABLE IF NOT EXISTS bow_order_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL,
                actor_type TEXT NOT NULL DEFAULT "system", actor_id INTEGER, type TEXT NOT NULL,
                payload TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_order_events_order ON bow_order_events (order_id, id)',
            'CREATE TABLE IF NOT EXISTS bow_order_merges (
                parent_order_id INTEGER NOT NULL, child_order_id INTEGER NOT NULL UNIQUE,
                merged_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, merged_by INTEGER
            )',
            'CREATE TABLE IF NOT EXISTS bow_inventory_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT, seller_id INTEGER NOT NULL, book_id INTEGER,
                sku TEXT NOT NULL, condition_slug TEXT NOT NULL DEFAULT "new",
                quantity INTEGER NOT NULL DEFAULT 0, reserved_quantity INTEGER NOT NULL DEFAULT 0,
                unit_price INTEGER NOT NULL DEFAULT 0, location TEXT,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE (seller_id, sku)
            )',
            'CREATE TABLE IF NOT EXISTS bow_inventory_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT, inventory_id INTEGER NOT NULL,
                delta INTEGER NOT NULL, reason TEXT NOT NULL, actor_id INTEGER,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_inventory_logs_item ON bow_inventory_logs (inventory_id, id)',
            'CREATE TABLE IF NOT EXISTS bow_inventory_lots (
                id INTEGER PRIMARY KEY AUTOINCREMENT, seller_id INTEGER NOT NULL, name TEXT NOT NULL,
                weight_kg REAL NOT NULL DEFAULT 0, price_per_kg INTEGER NOT NULL DEFAULT 0,
                total_price INTEGER NOT NULL DEFAULT 0, estimated_books INTEGER NOT NULL DEFAULT 0,
                received_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, note TEXT
            )',
            'CREATE TABLE IF NOT EXISTS bow_conversations (
                id INTEGER PRIMARY KEY AUTOINCREMENT, channel TEXT NOT NULL, channel_account_id TEXT,
                external_thread_id TEXT, customer_user_id INTEGER, customer_name TEXT NOT NULL DEFAULT "",
                customer_phone TEXT, customer_email TEXT, customer_address TEXT, social_handle TEXT,
                seller_id INTEGER NOT NULL, linked_order_id INTEGER, unread_count INTEGER NOT NULL DEFAULT 0,
                tags TEXT, is_online INTEGER NOT NULL DEFAULT 0,
                last_message_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_conversations_seller ON bow_conversations (seller_id, last_message_at DESC)',
            'CREATE UNIQUE INDEX IF NOT EXISTS bow_conversations_external ON bow_conversations (channel, external_thread_id)',
            'CREATE TABLE IF NOT EXISTS bow_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT, conversation_id INTEGER NOT NULL,
                sender_type TEXT NOT NULL, sender_id INTEGER, body TEXT NOT NULL DEFAULT "",
                media_attachment INTEGER, message_type TEXT NOT NULL DEFAULT "text",
                linked_order_id INTEGER, draft_payload TEXT, order_action_type TEXT,
                is_read INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_messages_conv ON bow_messages (conversation_id, id)',
            'CREATE TABLE IF NOT EXISTS bow_stream_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT, channel TEXT NOT NULL, event_type TEXT NOT NULL,
                payload TEXT NOT NULL DEFAULT "{}", created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_stream_events_channel ON bow_stream_events (channel, id)',
            'CREATE TABLE IF NOT EXISTS bow_ai_rules (
                id INTEGER PRIMARY KEY AUTOINCREMENT, rule_key TEXT NOT NULL UNIQUE, mode TEXT,
                kind TEXT NOT NULL, pattern TEXT NOT NULL, weight REAL NOT NULL DEFAULT 1,
                enabled INTEGER NOT NULL DEFAULT 1, notes TEXT
            )',
            'CREATE TABLE IF NOT EXISTS bow_ai_templates (
                id INTEGER PRIMARY KEY AUTOINCREMENT, template_key TEXT NOT NULL UNIQUE, mode TEXT NOT NULL,
                intent TEXT NOT NULL, text TEXT NOT NULL, slots TEXT,
                weight REAL NOT NULL DEFAULT 1, enabled INTEGER NOT NULL DEFAULT 1
            )',
            'CREATE TABLE IF NOT EXISTS bow_ai_cache (
                cache_key TEXT PRIMARY KEY, mode TEXT NOT NULL, payload TEXT NOT NULL,
                ruleset_version TEXT NOT NULL DEFAULT "1.0.0",
                hit_count INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                expires_at TEXT NOT NULL
            )',
            'CREATE INDEX IF NOT EXISTS bow_ai_cache_expiry ON bow_ai_cache (mode, expires_at)',
            'CREATE TABLE IF NOT EXISTS bow_ai_feedback (
                id INTEGER PRIMARY KEY AUTOINCREMENT, mode TEXT NOT NULL, input_hash TEXT NOT NULL,
                output_hash TEXT NOT NULL, rating TEXT NOT NULL, corrected_payload TEXT,
                actor_id INTEGER, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
            'CREATE INDEX IF NOT EXISTS bow_ai_feedback_hash ON bow_ai_feedback (mode, input_hash)',
            'CREATE TABLE IF NOT EXISTS bow_book_vectors (
                book_id INTEGER PRIMARY KEY, genre_vector TEXT NOT NULL DEFAULT "{}",
                price_bucket INTEGER NOT NULL DEFAULT 0, rating REAL NOT NULL DEFAULT 0,
                vector_version TEXT NOT NULL DEFAULT "1.0.0",
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )',
        ];
    }
}
