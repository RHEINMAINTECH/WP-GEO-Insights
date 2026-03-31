
<?php
/**
 * WPGEO Database Class
 * Handles database table creation and operations.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPGEO_DB {
    
    /** @var string Database prefix for plugin tables */
    const TABLE_PREFIX = 'geo_';
    
    /** @var array Table names */
    private static $tables = [
        'settings' => self::TABLE_PREFIX . 'settings',
        'audit_logs' => self::TABLE_PREFIX . 'audit_logs',
        'entities' => self::TABLE_PREFIX . 'entities',
    ];
    
    /**
     * Create all plugin database tables on activation
     */
    public static function create_tables() {
        global $wpdb;
        
        // Get charset and collate from WordPress configuration
        $charset_collate = $wpdb->get_charset_collate();
        
        // Settings table (for per-site geo settings beyond options)
        $sql_settings = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}" . self::$tables['settings'] . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            site_id bigint(20) unsigned DEFAULT 1 NOT NULL,
            setting_key varchar(100) NOT NULL,
            setting_value longtext,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_site_setting (site_id, setting_key)
        ) $charset_collate;";
        
        // Audit logs table
        $sql_audit_logs = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}" . self::$tables['audit_logs'] . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            audit_type varchar(50) NOT NULL,
            audit_date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            target_url text,
            provider varchar(50),
            request_data longtext,
            response_data longtext,
            sentiment_score decimal(5,2),
            geo_score int(3),
            issues_found json,
            metadata json,
            PRIMARY KEY (id),
            KEY audit_type_date (audit_type, audit_date),
            KEY target_url (target_url)
        ) $charset_collate;";
        
        // Entities table for knowledge graph
        $sql_entities = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}" . self::$tables['entities'] . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            entity_name varchar(255) NOT NULL,
            entity_type varchar(100),
            description text,
            url_slug varchar(255),
            post_id bigint(20) unsigned,
            relationships json,
            citation_count int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_entity_name (entity_name),
            KEY entity_type (entity_type),
            KEY post_id (post_id)
        ) $charset_collate;";
        
        // Execute table creation queries
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        
        dbDelta($sql_settings);
        dbDelta($sql_audit_logs);
        dbDelta($sql_entities);
        
        // Set version option to track database schema version
        update_option('wpgelo_db_version', '1.0.0');
    }
    
    /**
     * Get table name for a specific table
     * 
     * @param string $table Table identifier (settings, audit_logs, entities)
     * @return string Full table name with prefix
     */
    public static function get_table_name($table) {
        global $wpdb;
        return isset(self::$tables[$table]) ? $wpdb->prefix . self::$tables[$table] : '';
    }
    
    /**
     * Save an audit log entry
     * 
     * @param string $audit_type Type of audit (brand_research, sentiment_analysis, etc.)
     * @param array $data Audit data to store
     * @return int|false Inserted ID or false on failure
     */
    public function save_audit_log($audit_type, $data) {
        global $wpdb;
        
        $table = self::get_table_name('audit_logs');
        
        // Prepare data for insertion
        $insert_data = [
            'audit_type' => sanitize_text_field($audit_type),
            'target_url' => isset($data['url']) ? esc_url_raw($data['url']) : '',
            'provider' => isset($data['provider']) ? sanitize_text_field($data['provider']) : '',
            'request_data' => is_array($data) ? wp_json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) : '',
        ];
        
        // Additional fields if present
        if (isset($data['response'])) {
            $insert_data['response_data'] = wp_json_encode($data['response'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }
        
        if (isset($data['sentiment_score'])) {
            $insert_data['sentiment_score'] = floatval($data['sentiment_score']);
        }
        
        if (isset($data['geo_score'])) {
            $insert_data['geo_score'] = intval($data['geo_score']);
        }
        
        if (isset($data['issues'])) {
            $insert_data['issues_found'] = wp_json_encode($data['issues'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }
        
        if (isset($data['metadata']) && is_array($data['metadata'])) {
            $insert_data['metadata'] = wp_json_encode($data['metadata'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        }
        
        $result = $wpdb->insert($table, $insert_data);
        
        return $result ? $wpdb->insert_id : false;
    }
    
    /**
     * Get recent audit logs
     * 
     * @param int $limit Number of logs to retrieve
     * @return array Array of audit log entries
     */
    public function get_recent_audit_logs($limit = 10) {
        global $wpdb;
        
        $table = self::get_table_name('audit_logs');
        
        $query = "SELECT * FROM {$table} ORDER BY audit_date DESC LIMIT %d";
        
        return $wpdb->get_results($wpdb->prepare($query, $limit));
    }
    
    /**
     * Get audit logs by type and date range
     * 
     * @param string $audit_type Type of audit to filter by
     * @param string $start_date Start date (Y-m-d format)
     * @param string $end_date End date (Y-m-d format)
     * @return array Array of filtered audit logs
     */
    public function get_audit_logs_by_criteria($audit_type, $start_date = '', $end_date = '') {
        global $wpdb;
        
        $table = self::get_table_name('audit_logs');
        
        $query = "SELECT * FROM {$table} WHERE audit_type = %s";
        $params = [$audit_type];
        
        if (!empty($start_date)) {
            $query .= " AND audit_date >= %s";
            $params[] = $start_date;
        }
        
        if (!empty($end_date)) {
            $query .= " AND audit_date <= %s";
            $params[] = $end_date;
        }
        
        $query .= " ORDER BY audit_date DESC";
        
        return $wpdb->get_results($wpdb->prepare($query, ...$params));
    }
    
    /**
     * Calculate average GEO score over time
     * 
     * @param int $days Number of days to look back
     * @return float Average GEO score or 0 if no data
     */
    public function get_average_geo_score($days = 30) {
        global $wpdb;
        
        $table = self::get_table_name('audit_logs');
        $date_threshold = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        $query = "SELECT AVG(geo_score) as avg_score FROM {$table} 
                  WHERE geo_score IS NOT NULL AND audit_date >= %s";
        
        $result = $wpdb->get_row($wpdb->prepare($query, $date_threshold));
        
        return isset($result->avg_score) ? (float)$result->avg_score : 0;
    }
    
    /**
     * Save an entity to the knowledge graph
     * 
     * @param string $name Entity name
     * @param array $entity_data Entity data including type, description, etc.
     * @return int|false Inserted/updated ID or false on failure
     */
    public function save_entity($name, $entity_data) {
        global $wpdb;
        
        $table = self::get_table_name('entities');
        
        // Check if entity exists
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$table} WHERE entity_name = %s",
            $name
        ));
        
        // Prepare data
        $data = [
            'entity_name' => sanitize_text_field($name),
            'entity_type' => isset($entity_data['type']) ? sanitize_text_field($entity_data['type']) : '',
            'description' => isset($entity_data['description']) ? wp_kses_post($entity_data['description']) : '',
            'url_slug' => isset($entity_data['slug']) ? sanitize_title($entity_data['slug']) : '',
            'post_id' => isset($entity_data['post_id']) ? absint($entity_data['post_id']) : null,
            'relationships' => isset($entity_data['relationships']) && is_array($entity_data['relationships']) 
                ? wp_json_encode($entity_data['relationships'], JSON_UNESCAPED_SLASHES) : null,
        ];
        
        if (!empty($existing)) {
            // Update existing entity
            $wpdb->update($table, $data, ['id' => $existing]);
            return $existing;
        } else {
            // Insert new entity
            $result = $wpdb->insert($table, $data);
            return $result ? $wpdb->insert_id : false;
        }
    }
    
    /**
     * Get an entity by name
     * 
     * @param string $name Entity name
     * @return object|null Entity data or null if not found
     */
    public function get_entity($name) {
        global $wpdb;
        
        $table = self::get_table_name('entities');
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE entity_name = %s",
            $name
        ));
    }
    
    /**
     * Get entities by type
     * 
     * @param string $type Entity type to filter by
     * @return array Array of entities
     */
    public function get_entities_by_type($type) {
        global $wpdb;
        
        $table = self::get_table_name('entities');
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table} WHERE entity_type = %s ORDER BY citation_count DESC",
            $type
        ));
    }
    
    /**
     * Get all entities with their relationship counts
     * 
     * @return array Array of entities with stats
     */
    public function get_entity_statistics() {
        global $wpdb;
        
        $table = self::get_table_name('entities');
        
        return $wpdb->get_results("
            SELECT entity_type, COUNT(*) as count, SUM(citation_count) as total_citations 
            FROM {$table} 
            GROUP BY entity_type
        ");
    }
    
    /**
     * Increment citation count for an entity
     * 
     * @param string $name Entity name
     * @return bool Success status
     */
    public function increment_entity_citation($name) {
        global $wpdb;
        
        $table = self::get_table_name('entities');
        
        return (bool)$wpdb->query($wpdb->prepare(
            "UPDATE {$table} SET citation_count = citation_count + 1 WHERE entity_name = %s",
            $name
        ));
    }
    
    /**
     * Clear old audit logs (older than specified days)
     * 
     * @param int $days Keep logs newer than this many days
     * @return int Number of records deleted
     */
    public function clear_old_audit_logs($days = 90) {
        global $wpdb;
        
        $table = self::get_table_name('audit_logs');
        $date_threshold = date('Y-m-d H:i:s', strtotime("-{$days} days"));
        
        return (int)$wpdb->query($wpdb->prepare(
            "DELETE FROM {$table} WHERE audit_date < %s",
            $date_threshold
        ));
    }
    
    /**
     * Get database health status
     * 
     * @return array Health status information
     */
    public function get_db_health_status() {
        global $wpdb;
        
        $status = [];
        
        // Check each table exists and has correct structure
        foreach (self::$tables as $table_name => $table_key) {
            $full_table_name = $wpdb->prefix . $table_key;
            
            $exists = $wpdb->get_var("SHOW TABLES LIKE '{$full_table_name}'") !== null;
            
            if ($exists) {
                $row_count = $wpdb->get_var("SELECT COUNT(*) FROM {$full_table_name}");
                
                // Get table size (approximate)
                $table_info = $wpdb->get_row($wpdb->prepare(
                    "SHOW TABLE STATUS LIKE %s",
                    $full_table_name
                ), ARRAY_A);
                
                $status[$table_key] = [
                    'exists' => true,
                    'row_count' => (int)$row_count,
                    'size_kb' => isset($table_info['Data_length']) ? round($table_info['Data_length'] / 1024, 2) : 0,
                ];
            } else {
                $status[$table_key] = ['exists' => false];
            }
        }
        
        return $status;
    }
}



