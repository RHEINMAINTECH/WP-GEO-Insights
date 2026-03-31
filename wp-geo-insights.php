
<?php
/**
 * Plugin Name: WP GEO-Insights
 * Description: Optimize your website for Generative Engine Optimization (GEO). Enhance AI discoverability, manage llm.txt, and improve LLM indexing.
 * Version: 1.0.0
 * Author: RheinMainTech GmbH
 * Author URI: https://www.rheinmaintech.com
 * Text Domain: wp-geo-insights
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Constants
 */
define('WPGEO_VERSION', '1.0.0');
define('WPGEO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WPGEO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WPGEO_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Autoloader for Plugin Classes
 */
if (!function_exists('wpgelo_autoload')) {
    function wpgelo_autoload($class_name) {
        $prefix = 'WPGEO_';
        $module_prefix = 'GPGE_';
        
        // Check if class uses our prefix
        if (strpos($class_name, $prefix) !== 0 && strpos($class_name, $module_prefix) !== 0) {
            return;
        }

        // Map classes to files
        $class_map = [
            'WPGEO_Core'           => 'includes/class-wp-geo-core.php',
            'WPGEO_Settings'       => 'includes/class-wp-geo-settings.php',
            'WPGEO_DB'             => 'includes/class-wp-geo-db.php',
            'GPGE_llmTxtEngine'    => 'includes/modules/class-gllm-txt-engine.php',
            'GPGE_ResearchAudit'   => 'includes/modules/class-geo-research-audit.php',
            'GPGE_PageEnhancer'    => 'includes/modules/class-geo-page-enhancer.php',
            'GPGE_KnowledgeGraph'  => 'includes/modules/class-geo-knowledge-graph.php',
            'WPGEO_Admin'          => 'includes/admin/class-wp-geo-admin.php',
        ];

        if (isset($class_map[$class_name])) {
            $file_path = WPGEO_PLUGIN_DIR . $class_map[$class_name];
            if (file_exists($file_path)) {
                require_once $file_path;
            }
        }
    }
    spl_autoload_register('wpgelo_autoload');
}

/**
 * Initialize Plugin on Plugins Loaded Hook
 */
if (!function_exists('wpgelo_init')) {
    function wpgelo_init() {
        // Load text domain for translations
        load_plugin_textdomain(
            'wp-geo-insights',
            false,
            dirname(WPGEO_PLUGIN_BASENAME) . '/languages'
        );
        
        // Initialize core plugin class
        if (class_exists('WPGEO_Core')) {
            WPGEO_Core::getInstance();
        }
    }
    add_action('plugins_loaded', 'wpgelo_init');
}

/**
 * Activation Hook - Create Database Tables and Set Defaults
 */
if (!function_exists('wpgelo_activate_plugin')) {
    function wpgelo_activate_plugin() {
        // Force require necessary files to bypass autoloader issues during activation
        require_once WPGEO_PLUGIN_DIR . 'includes/class-wp-geo-db.php';
        require_once WPGEO_PLUGIN_DIR . 'includes/class-wp-geo-settings.php';

        if (class_exists('WPGEO_DB')) {
            WPGEO_DB::create_tables();
        }
        
        if (class_exists('WPGEO_Settings')) {
            WPGEO_Settings::set_defaults();
        }
        
        // Add admin capabilities
        add_role(
            'geo_manager',
            __('GEO Manager', 'wp-geo-insights'),
            [
                'manage_options' => true,
                'edit_posts' => true,
                'publish_posts' => true,
                'read' => true,
                'upload_files' => true,
            ]
        );
        
        // Set transients for cache
        set_transient('wpgelo_activation_notice', true, HOUR_IN_SECONDS);
    }
}
register_activation_hook(__FILE__, 'wpgelo_activate_plugin');

/**
 * Deactivation Hook - Cleanup
 */
if (!function_exists('wpgelo_deactivate_plugin')) {
    function wpgelo_deactivate_plugin() {
        // Clear all transients
        delete_transient('wpgelo_activation_notice');
        delete_transient('wpgelo_llm_txt_cache');
        
        // Flush rewrite rules if llm.txt uses permalinks
        flush_rewrite_rules();
    }
}
register_deactivation_hook(__FILE__, 'wpgelo_deactivate_plugin');

/**
 * Uninstall Hook - Remove All Data
 */
if (!function_exists('wpgelo_uninstall_plugin')) {
    function wpgelo_uninstall_plugin() {
        global $wpdb;
        
        // Drop plugin tables
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}geo_settings");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}geo_audit_logs");
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}geo_entities");
        
        // Delete plugin options
        delete_option('wpgelo_options');
        delete_option('wpgelo_version');
        delete_option('_transient_wpgelo_llm_txt');
    }
}
register_uninstall_hook(__FILE__, 'wpgelo_uninstall_plugin');

/**
 * Enqueue Admin Assets
 */
if (!function_exists('wpgelo_enqueue_admin_assets')) {
    function wpgelo_enqueue_admin_assets($hook) {
        if (strpos($hook, 'wpgelo') === false && $hook !== 'toplevel_page_wp-geo-insights') {
            return;
        }
        
        wp_enqueue_style(
            'wpgelo-admin',
            WPGEO_PLUGIN_URL . 'assets/css/geo-insights.css',
            [],
            WPGEO_VERSION
        );
        
        wp_enqueue_script(
            'wpgelo-admin',
            WPGEO_PLUGIN_URL . 'assets/js/admin.js',
            ['jquery'],
            WPGEO_VERSION,
            true
        );
    }
    add_action('admin_enqueue_scripts', 'wpgelo_enqueue_admin_assets');
}