
<?php
/**
 * WPGEO Core Class
 * Main initialization and orchestration class for the plugin.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPGEO_Core {
    
    /** @var self Single instance of this class */
    private static $instance = null;
    
    /** @var array Module instances */
    private $modules = [];
    
    /** @var WPGEO_Settings Settings instance */
    private $settings;
    
    /** @var WPGEO_DB Database instance */
    private $db;
    
    /**
     * Get single instance of this class
     * 
     * @return self
     */
    public static function getInstance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor - Private to prevent direct instantiation
     */
    private function __construct() {
        $this->init_dependencies();
        $this->load_modules();
        $this->setup_hooks();
        $this->setup_llm_txt_endpoint();
    }
    
    /**
     * Initialize dependencies
     */
    private function init_dependencies() {
        // Load settings class
        if (!class_exists('WPGEO_Settings')) {
            require_once WPGEO_PLUGIN_DIR . 'includes/class-wp-geo-settings.php';
        }
        $this->settings = new WPGEO_Settings();
        
        // Load database class
        if (!class_exists('WPGEO_DB')) {
            require_once WPGEO_PLUGIN_DIR . 'includes/class-wp-geo-db.php';
        }
        $this->db = new WPGEO_DB();
    }
    
    /**
     * Load all plugin modules
     */
    private function load_modules() {
        // Use autoloader instead of manual require_once to prevent redeclaration errors
        $this->modules['llm_txt'] = new GPGE_llmTxtEngine($this);
        $this->modules['research'] = new GPGE_ResearchAudit($this);
        $this->modules['page_enhancer'] = new GPGE_PageEnhancer($this);
        $this->modules['knowledge_graph'] = new GPGE_KnowledgeGraph($this);
    }
    
    /**
     * Setup WordPress hooks
     */
    private function setup_hooks() {
        // Add admin menu
        add_action('admin_menu', [$this, 'add_admin_menu']);
        
        // Enqueue scripts/styles on front-end for schema injection
        add_action('wp_head', [$this->modules['page_enhancer'], 'inject_schema_markup'], 1);
        
        // Filter content for semantic improvements
        add_filter('the_content', [$this->modules['page_enhancer'], 'enhance_content_semantically'], 10, 2);
        
        // Add custom meta fields to post types
        add_action('add_meta_boxes', [$this->modules['page_enhancer'], 'add_geo_meta_boxes']);
        
        // Save geo meta on post save
        add_action('save_post', [$this->modules['page_enhancer'], 'save_geo_meta'], 10, 3);
        
        // Regenerate llm.txt when content changes
        add_action('transition_post_status', [$this->modules['llm_txt'], 'regenerate_on_publish'], 10, 3);
        add_action('clean_term_cache', [$this->modules['llm_txt'], 'regenerate_taxonomy_change'], 10, 2);
        
        // Add REST API endpoints
        add_action('rest_api_init', [$this, 'register_rest_routes']);
    }
    
    /**
     * Setup llm.txt endpoint handler
     */
    private function setup_llm_txt_endpoint() {
        // Handle llm.txt requests via template_redirect
        add_action('template_redirect', [$this->modules['llm_txt'], 'handle_llm_txt_request']);
    }
    
    /**
     * Add admin menu structure
     */
    public function add_admin_menu() {
        // Main parent menu
        add_menu_page(
            __('WP GEO-Insights', 'wp-geo-insights'),
            __('GEO Insights', 'wp-geo-insights'),
            'manage_options',
            'wp-geo-insights',
            [$this, 'render_dashboard'],
            'dashicons-analytics',
            30
        );
        
        // llm.txt Manager submenu
        add_submenu_page(
            'wp-geo-insights',
            __('llm.txt Manager', 'wp-geo-insights'),
            __('llm.txt Manager', 'wp-geo-insights'),
            'manage_options',
            'wpgelo-llm-txt',
            [$this->modules['llm_txt'], 'render_llm_txt_page']
        );
        
        // AI Research submenu
        add_submenu_page(
            'wp-geo-insights',
            __('AI Research & Audit', 'wp-geo-insights'),
            __('AI Research', 'wp-geo-insights'),
            'manage_options',
            'wpgelo-research',
            [$this->modules['research'], 'render_research_page']
        );
        
        // On-Page Optimizer submenu
        add_submenu_page(
            'wp-geo-insights',
            __('On-Page GEO', 'wp-geo-insights'),
            __('On-Page GEO', 'wp-geo-insights'),
            'manage_options',
            'wpgelo-page-optimize',
            [$this->modules['page_enhancer'], 'render_page_optimizer']
        );
        
        // Knowledge Graph submenu
        add_submenu_page(
            'wp-geo-insights',
            __('Knowledge Graph', 'wp-geo-insights'),
            __('Knowledge Graph', 'wp-geo-insights'),
            'manage_options',
            'wpgelo-knowledge-graph',
            [$this->modules['knowledge_graph'], 'render_knowledge_graph']
        );
        
        // Settings submenu
        add_submenu_page(
            'wp-geo-insights',
            __('GEO Settings', 'wp-geo-insights'),
            __('Settings', 'wp-geo-insights'),
            'manage_options',
            'wpgelo-settings',
            [$this->settings, 'render_settings_page']
        );
    }
    
    /**
     * Render main dashboard page
     */
    public function render_dashboard() {
        ?>
        <div class="wrap wpgelo-dashboard">
            <h1><?php _e('WP GEO-Insights Dashboard', 'wp-geo-insights'); ?></h1>
            
            <div class="wpgelo-hero">
                <p class="description">
                    <?php _e('Optimize your website for Generative Engine Optimization (GEO). Enhance AI discoverability and improve how LLMs understand your content.', 'wp-geo-insights'); ?>
                </p>
            </div>
            
            <!-- GEO Scorecard -->
            <div class="wpgelo-scorecard-container">
                <?php $this->render_geo_scorecard(); ?>
            </div>
            
            <!-- Quick Actions -->
            <div class="wpgelo-quick-actions">
                <h2><?php _e('Quick Actions', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Get started with GEO optimization', 'wp-geo-insights'); ?></p>
                
                <div class="wpgelo-action-cards">
                    <a href="<?php echo admin_url('admin.php?page=wpgelo-llm-txt'); ?>" class="wpgelo-action-card">
                        <span class="dashicons dashicons-admin-comments"></span>
                        <h3><?php _e('Setup llm.txt', 'wp-geo-insights'); ?></h3>
                        <p><?php _e('Configure AI crawler directives', 'wp-geo-insights'); ?></p>
                    </a>
                    
                    <a href="<?php echo admin_url('admin.php?page=wpgelo-research'); ?>" class="wpgelo-action-card">
                        <span class="dashicons dashicons-megaphone"></span>
                        <h3><?php _e('Run AI Audit', 'wp-geo-insights'); ?></h3>
                        <p><?php _e('Analyze brand presence in LLMs', 'wp-geo-insights'); ?></p>
                    </a>
                    
                    <a href="<?php echo admin_url('admin.php?page=wpgelo-page-optimize'); ?>" class="wpgelo-action-card">
                        <span class="dashicons dashicons-editor-code"></span>
                        <h3><?php _e('Optimize Schema', 'wp-geo-insights'); ?></h3>
                        <p><?php _e('Enhance structured data markup', 'wp-geo-insights'); ?></p>
                    </a>
                    
                    <a href="<?php echo admin_url('admin.php?page=wpgelo-settings'); ?>" class="wpgelo-action-card">
                        <span class="dashicons dashicons-admin-network"></span>
                        <h3><?php _e('Configure API Keys', 'wp-geo-insights'); ?></h3>
                        <p><?php _e('Set up OpenAI, Anthropic, Google', 'wp-geo-insights'); ?></p>
                    </a>
                </div>
            </div>
            
            <!-- Recommendations -->
            <?php $this->render_recommendations(); ?>
        </div>
        
        <style>
        .wpgelo-dashboard { max-width: 1200px; }
        .wpgelo-hero { margin-bottom: 30px; }
        .wpgelo-scorecard-container { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.1); margin-bottom: 30px; }
        .wpgelo-action-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .wpgelo-action-card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,.1); text-decoration: none; color: inherit; transition: transform 0.2s, box-shadow 0.2s; }
        .wpgelo-action-card:hover { transform: translateY(-2px); box-shadow: 0 4px 6px rgba(0,0,0,.15); }
        .wpgelo-action-card .dashicons { font-size: 32px; width: 32px; height: 32px; margin-bottom: 10px; color: #2271b1; }
        .wpgelo-action-card h3 { margin: 10px 0 5px; color: #1d2e54; font-size: 18px; }
        .wpgelo-action-card p { margin: 0; color: #646970; font-size: 13px; }
        </style>
        <?php
    }
    
    /**
     * Render GEO Scorecard
     */
    private function render_geo_scorecard() {
        // Calculate scores from each module
        $llm_txt_score = isset($this->modules['llm_txt']) ? $this->modules['llm_txt']->calculate_llm_txt_score() : 0;
        $schema_score = isset($this->modules['page_enhancer']) ? $this->modules['page_enhancer']->calculate_schema_score() : 0;
        $seo_readability_score = isset($this->modules['page_enhancer']) ? $this->modules['page_enhancer']->calculate_readability_score() : 0;
        
        // Overall score (weighted average)
        $overall_score = round(($llm_txt_score * 0.3) + ($schema_score * 0.4) + ($seo_readability_score * 0.3));
        
        // Score color determination
        $score_color = $overall_score >= 80 ? '#00a32a' : ($overall_score >= 60 ? '#ffb900' : '#d63638');
        
        echo '<div class="wpgelo-overall-score">';
        echo '<h2>' . __('GEO Health Score', 'wp-geo-insights') . '</h2>';
        $this->render_gauge($overall_score, $score_color);
        echo '</div>';
        
        echo '<div class="wpgelo-metric-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 30px;">';
        
        // llm.txt Status
        $llm_txt_status = isset($this->modules['llm_txt']) ? $this->modules['llm_txt']->get_status() : false;
        $llm_txt_color = $llm_txt_status ? '#00a32a' : '#d63638';
        echo '<div class="wpgelo-metric">';
        echo '<h4>' . __('llm.txt Status', 'wp-geo-insights') . '</h4>';
        echo '<div style="font-size: 24px; color: ' . esc_attr($llm_txt_color) . ';">' . ($llm_txt_status ? __('Active', 'wp-geo-insights') : __('Inactive', 'wp-geo-insights')) . '</div>';
        echo '</div>';
        
        // Schema Count
        $schema_count = isset($this->modules['page_enhancer']) ? $this->modules['page_enhancer']->get_schema_count() : 0;
        echo '<div class="wpgelo-metric">';
        echo '<h4>' . __('Schema Types Found', 'wp-geo-insights') . '</h4>';
        echo '<div style="font-size: 24px;">' . esc_html($schema_count) . '</div>';
        echo '</div>';
        
        // Model Compatibility
        $compatible_models = ['Google SGE', 'Perplexity', 'Bing Chat'];
        echo '<div class="wpgelo-metric">';
        echo '<h4>' . __('Model Compatibility', 'wp-geo-insights') . '</h4>';
        echo '<div style="display: flex; gap: 10px;">';
        foreach ($compatible_models as $model) {
            echo '<span class="wpgelo-model-badge" style="background: #f0f0f1; padding: 2px 8px; border-radius: 4px; font-size: 11px;">' . esc_html($model) . '</span>';
        }
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
    }
    
    /**
     * Render a simple gauge visualization
     */
    private function render_gauge($value, $color) {
        $percentage = max(0, min(100, $value));
        $radius = 70;
        $circumference = 2 * pi() * $radius;
        // Semi-circle math: we only show 180 degrees. 
        // We use a full circle but mask/offset it to look like a gauge.
        $dash_array = $circumference;
        $dash_offset = $circumference - ($circumference * ($percentage / 200)); 
        ?>
        <div class="wpgelo-gauge" style="position: relative; width: 200px; height: 110px; margin: 0 auto; overflow: hidden;">
            <svg width="200" height="200" viewBox="0 0 200 200" style="transform: rotate(-180deg);">
                <!-- Background track -->
                <circle cx="100" cy="100" r="<?php echo $radius; ?>" fill="none" stroke="#e0e0e0" 
                        stroke-width="20" stroke-dasharray="<?php echo $circumference / 2; ?> <?php echo $circumference / 2; ?>" />
                <!-- Progress track -->
                <circle cx="100" cy="100" r="<?php echo $radius; ?>" fill="none" stroke="<?php echo esc_attr($color); ?>" 
                        stroke-width="20" stroke-dasharray="<?php echo $circumference; ?>" 
                        stroke-dashoffset="<?php echo $dash_offset; ?>"
                        stroke-linecap="round"
                        style="transition: stroke-dashoffset 1s ease-out;" />
            </svg>
            <div style="position: absolute; bottom: 10px; left: 0; right: 0; text-align: center;">
                <span style="font-size: 36px; font-weight: 800; color: #1d2327;"><?php echo $value; ?></span>
                <span style="display: block; font-size: 13px; color: #646970; font-weight: 600; margin-top: -5px;">/ 100</span>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render recommendations section
     */
    private function render_recommendations() {
        $recommendations = [];
        
        // Check llm.txt status
        if (isset($this->modules['llm_txt'])) {
            $recs = $this->modules['llm_txt']->get_recommendations();
            $recommendations = array_merge($recommendations, $recs);
        }
        
        // Check schema issues
        if (isset($this->modules['page_enhancer'])) {
            $recs = $this->modules['page_enhancer']->get_recommendations();
            $recommendations = array_merge($recommendations, $recs);
        }
        
        // Check API keys configured
        if (!empty($this->settings) && !$this->settings->has_api_key_configured()) {
            $recommendations[] = [
                'type' => 'warning',
                'title' => __('Configure AI API Keys', 'wp-geo-insights'),
                'message' => __('Set up OpenAI, Anthropic, or Google API keys to enable AI-powered features.', 'wp-geo-insights'),
                'action_url' => admin_url('admin.php?page=wpgelo-settings')
            ];
        }
        
        if (empty($recommendations)) {
            echo '<div class="wpgelo-no-recommendations">';
            echo '<p style="color: #00a32a;">' . __('Great job! Your site is well optimized for GEO.', 'wp-geo-insights') . '</p>';
            echo '</div>';
            return;
        }
        
        echo '<div class="wpgelo-recommendations">';
        echo '<h2>' . __('Recommendations', 'wp-geo-insights') . '</h2>';
        
        foreach ($recommendations as $rec) {
            $icon = isset($rec['type']) && $rec['type'] === 'warning' ? 'dashicons-warning' : 'dashicons-info';
            $color = isset($rec['type']) && $rec['type'] === 'warning' ? '#d63638' : '#007cba';
            
            echo '<div class="wpgelo-rec-item" style="background: #fff; padding: 15px; border-left: 4px solid ' . esc_attr($color) . '; margin-bottom: 10px; border-radius: 4px;">';
            echo '<span class="dashicons ' . esc_attr($icon) . '" style="float: left; font-size: 20px; color: ' . esc_attr($color) . ';"></span>';
            echo '<strong>' . esc_html($rec['title']) . '</strong><br/>';
            echo '<small>' . esc_html($rec['message']) . '</small>';
            if (isset($rec['action_url'])) {
                echo ' <a href="' . esc_url($rec['action_url']) . '" style="margin-left: 10px; font-size: 12px;">' . __('Fix', 'wp-geo-insights') . '</a>';
            }
            echo '<br clear="all">';
            echo '</div>';
        }
        
        echo '</div>';
    }
    
    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        // llm.txt preview endpoint
        register_rest_route('wpgelo/v1', '/llm-txt/preview', [
            'methods' => 'GET',
            'callback' => [$this->modules['llm_txt'], 'rest_preview_llm_txt'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // AI research endpoint
        register_rest_route('wpgelo/v1', '/research/brand-audit', [
            'methods' => 'POST',
            'callback' => [$this->modules['research'], 'rest_brand_audit'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
        // Schema validation endpoint
        register_rest_route('wpgelo/v1', '/schema/validate', [
            'methods' => 'POST',
            'callback' => [$this->modules['page_enhancer'], 'rest_validate_schema'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
    }
    
    /**
     * Get a module instance
     * 
     * @param string $module_name Module name
     * @return object|null Module instance or null if not found
     */
    public function get_module($module_name) {
        return isset($this->modules[$module_name]) ? $this->modules[$module_name] : null;
    }
    
    /**
     * Get settings instance
     * 
     * @return WPGEO_Settings
     */
    public function get_settings() {
        return $this->settings;
    }
    
    /**
     * Get database instance
     * 
     * @return WPGEO_DB
     */
    public function get_db() {
        return $this->db;
    }
}



