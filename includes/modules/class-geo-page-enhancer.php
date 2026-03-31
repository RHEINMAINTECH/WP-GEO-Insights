
<?php
/**
 * GEO Page Enhancer Module
 * Handles on-page optimization, Schema.org injection, and content enhancement.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GPGE_PageEnhancer {
    
    /** @var WPGEO_Core Core plugin instance */
    private $core;
    
    /** @var array Custom meta field names for GEO data */
    const META_FIELDS = [
        'geo_summary' => '_wpgelo_geo_summary',
        'geo_keywords' => '_wpgelo_geo_keywords',
        'geo_faq_data' => '_wpgelo_geo_faq',
        'geo_schema_type' => '_wpgelo_schema_type',
    ];
    
    /**
     * Constructor
     * 
     * @param WPGEO_Core $core Core plugin instance
     */
    public function __construct($core) {
        $this->core = $core;
        
        // Register custom meta fields for post types
        add_action('init', [$this, 'register_geo_meta_fields']);
    }
    
    /**
     * Register GEO meta fields for all post types
     */
    public function register_geo_meta_fields() {
        $post_types = get_post_types(['public' => true], 'names');
        
        foreach ($post_types as $post_type) {
            // Summary field (for AI-friendly elevator pitch)
            register_post_meta($post_type, self::META_FIELDS['geo_summary'], [
                'show_in_rest' => true,
                'single' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field',
            ]);
            
            // Keywords field (semantic keywords for AI)
            register_post_meta($post_type, self::META_FIELDS['geo_keywords'], [
                'show_in_rest' => true,
                'single' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
            ]);
            
            // FAQ data field (for FAQPage schema)
            register_post_meta($post_type, self::META_FIELDS['geo_faq_data'], [
                'show_in_rest' => true,
                'single' => true,
                'type' => 'string',
                'sanitize_callback' => 'sanitize_textarea_field',
            ]);
            
            // Schema type override
            register_post_meta($post_type, self::META_FIELDS['geo_schema_type'], [
                'show_in_rest' => true,
                'single' => true,
                'type' => 'string',
                'default' => '',
            ]);
        }
    }
    
    /**
     * Add GEO meta boxes to post edit screen
     */
    public function add_geo_meta_boxes() {
        $post_types = get_post_types(['public' => true], 'names');
        
        foreach ($post_types as $post_type) {
            // Main GEO optimization box
            add_meta_box(
                'wpgelo_optimization',
                __('GEO Optimization', 'wp-geo-insights'),
                [$this, 'render_geo_meta_box'],
                $post_type,
                'advanced',
                'high'
            );
        }
    }
    
    /**
     * Render GEO meta box content
     * 
     * @param WP_Post $post Current post object
     */
    public function render_geo_meta_box($post) {
        wp_nonce_field('wpgelo_save_geo_meta', 'wpgelo_geo_nonce');
        
        // Get existing values
        $summary = get_post_meta($post->ID, self::META_FIELDS['geo_summary'], true);
        $keywords = get_post_meta($post->ID, self::META_FIELDS['geo_keywords'], true);
        $faq_data = get_post_meta($post->ID, self::META_FIELDS['geo_faq_data'], true);
        $schema_type = get_post_meta($post->ID, self::META_FIELDS['geo_schema_type'], true);
        ?>
        <div class="wpgelo-meta-box">
            <p class="description" style="margin-bottom: 15px;">
                <?php _e('Optimize this content for AI understanding and citation.', 'wp-geo-insights'); ?>
            </p>
            
            <!-- AI Summary Field -->
            <p>
                <label for="wpgelo_geo_summary"><strong><?php _e('AI Summary (Elevator Pitch)', 'wp-geo-insights'); ?></strong></label><br/>
                <textarea name="wpgelo_geo_summary" id="wpgelo_geo_summary" 
                          class="large-text" rows="3" 
                          placeholder="<?php esc_attr_e('A concise 1-2 sentence summary that AI can easily cite...', 'wp-geo-insights'); ?>"><?php echo esc_textarea($summary); ?></textarea>
                <span class="description"><?php _e('This summary is optimized for AI citation. Keep it factual and quotable.', 'wp-geo-insights'); ?></span>
            </p>
            
            <!-- Semantic Keywords -->
            <p>
                <label for="wpgelo_geo_keywords"><strong><?php _e('Semantic Keywords', 'wp-geo-insights'); ?></strong></label><br/>
                <input type="text" name="wpgelo_geo_keywords" id="wpgelo_geo_keywords" 
                       class="large-text" 
                       value="<?php echo esc_attr($keywords); ?>"
                       placeholder="<?php esc_attr_e('entity recognition, knowledge graph, structured data', 'wp-geo-insights'); ?>"/>
                <span class="description"><?php _e('Comma-separated semantic keywords for entity recognition.', 'wp-geo-insights'); ?></span>
            </p>
            
            <!-- Schema Type Selection -->
            <p>
                <label for="wpgelo_schema_type"><strong><?php _e('Schema Type Override', 'wp-geo-insights'); ?></strong></label><br/>
                <select name="wpgelo_schema_type" id="wpgelo_schema_type">
                    <option value=""><?php _e('Default (Auto-detect)', 'wp-geo-insights'); ?></option>
                    <?php
                    $schema_types = [
                        'Article' => __('Article', 'wp-geo-insights'),
                        'BlogPosting' => __('Blog Post', 'wp-geo-insights'),
                        'NewsArticle' => __('News Article', 'wp-geo-insights'),
                        'HowTo' => __('How-To Guide', 'wp-geo-insights'),
                        'FAQPage' => __('FAQ Page', 'wp-geo-insights'),
                        'Product' => __('Product', 'wp-geo-insights'),
                        'Service' => __('Service', 'wp-geo-insights'),
                        'Recipe' => __('Recipe', 'wp-geo-insights'),
                        'Review' => __('Review', 'wp-geo-insights'),
                        'LocalBusiness' => __('Local Business', 'wp-geo-insights'),
                    ];
                    foreach ($schema_types as $type_key => $type_label) {
                        echo '<option value="' . esc_attr($type_key) . '" ' . selected($schema_type, $type_key, false) . '>' . esc_html($type_label) . '</option>';
                    }
                    ?>
                </select>
            </p>
            
            <!-- FAQ Data (for FAQPage schema) -->
            <div id="wpgelo-faq-section" style="<?php echo $schema_type !== 'FAQPage' ? 'display:none;' : ''; ?>">
                <p>
                    <label><strong><?php _e('FAQ Data (JSON-LD)', 'wp-geo-insights'); ?></strong></label><br/>
                    <textarea name="wpgelo_geo_faq_data" id="wpgelo_geo_faq_data" 
                              class="large-text" rows="5" 
                              placeholder='<?php esc_attr_e('[{"question":"Q1?","answer":"A1"},{"question":"Q2?","answer":"A2"}]', 'wp-geo-insights'); ?>'><?php echo esc_textarea($faq_data); ?></textarea>
                    <span class="description"><?php _e('Enter FAQ data as JSON array for FAQPage schema.', 'wp-geo-insights'); ?></span>
                </p>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#wpgelo_schema_type').on('change', function() {
                if ($(this).val() === 'FAQPage') {
                    $('#wpgelo-faq-section').slideDown();
                } else {
                    $('#wpgelo-faq-section').slideUp();
                }
            });
        });
        </script>
        <?php
    }
    
    /**
     * Save GEO meta box data
     * 
     * @param int $post_id Post ID
     * @param WP_Post $post Post object
     * @param bool $update Whether this is an update
     */
    public function save_geo_meta($post_id, $post, $update) {
        // Verify nonce
        if (!isset($_POST['wpgelo_geo_nonce']) || 
            !wp_verify_nonce($_POST['wpgelo_geo_nonce'], 'wpgelo_save_geo_meta')) {
            return;
        }
        
        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save summary
        if (isset($_POST['wpgelo_geo_summary'])) {
            update_post_meta($post_id, self::META_FIELDS['geo_summary'], 
                sanitize_textarea_field($_POST['wpgelo_geo_summary']));
        }
        
        // Save keywords
        if (isset($_POST['wpgelo_geo_keywords'])) {
            update_post_meta($post_id, self::META_FIELDS['geo_keywords'], 
                sanitize_text_field($_POST['wpgelo_geo_keywords']));
        }
        
        // Save FAQ data
        if (isset($_POST['wpgelo_geo_faq_data'])) {
            update_post_meta($post_id, self::META_FIELDS['geo_faq_data'], 
                sanitize_textarea_field($_POST['wpgelo_geo_faq_data']));
        }
        
        // Save schema type
        if (isset($_POST['wpgelo_schema_type'])) {
            update_post_meta($post_id, self::META_FIELDS['geo_schema_type'], 
                sanitize_text_field($_POST['wpgelo_schema_type']));
        }
        
        // Clear schema cache for this post
        delete_transient('wpgelo_schema_' . $post_id);
    }
    
    /**
     * Inject Schema.org markup into page head
     */
    public function inject_schema_markup() {
        // Only on front-end
        if (is_admin()) {
            return;
        }
        
        $settings = $this->core->get_settings();
        
        // Check if auto-inject is enabled
        if (!$settings->get('schema_auto_inject', true)) {
            return;
        }
        
        $schema_data = [];
        
        // Add Organization schema on homepage
        if (is_front_page() || is_home()) {
            $schema_data[] = $this->generate_organization_schema();
        }
        
        // Add WebSite schema
        $schema_data[] = $this->generate_website_schema();
        
        // Add content-specific schema
        if (is_singular()) {
            $content_schema = $this->generate_content_schema(get_the_ID());
            if ($content_schema) {
                $schema_data[] = $content_schema;
            }
        }
        
        // Add BreadcrumbList schema
        if (!is_front_page()) {
            $breadcrumb_schema = $this->generate_breadcrumb_schema();
            if ($breadcrumb_schema) {
                $schema_data[] = $breadcrumb_schema;
            }
        }
        
        // Output all schemas
        if (!empty($schema_data)) {
            $output = [
                '@context' => 'https://schema.org',
                '@graph' => array_filter($schema_data),
            ];
            
            echo "\n<!-- WP GEO-Insights Schema.org Markup -->\n";
            echo '<script type="application/ld+json">' . "\n";
            echo wp_json_encode($output, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            echo "\n</script>\n";
        }
    }
    
    /**
     * Generate Organization schema
     * 
     * @return array Organization schema data
     */
    private function generate_organization_schema() {
        $settings = $this->core->get_settings();
        $org_type = $settings->get('schema_organization_type', 'Organization');
        
        $schema = [
            '@type' => $org_type,
            '@id' => home_url('/#organization'),
            'name' => get_bloginfo('name'),
            'url' => home_url('/'),
            'description' => get_bloginfo('description'),
        ];
        
        // Add logo if available
        $custom_logo_id = get_theme_mod('custom_logo');
        if ($custom_logo_id) {
            $logo_url = wp_get_attachment_image_url($custom_logo_id, 'full');
            if ($logo_url) {
                $schema['logo'] = [
                    '@type' => 'ImageObject',
                    'url' => $logo_url,
                ];
            }
        }
        
        // Add sameAs social profiles
        $social_profiles = $this->get_social_profiles();
        if (!empty($social_profiles)) {
            $schema['sameAs'] = $social_profiles;
        }
        
        return $schema;
    }
    
    /**
     * Generate WebSite schema
     * 
     * @return array WebSite schema data
     */
    private function generate_website_schema() {
        $schema = [
            '@type' => 'WebSite',
            '@id' => home_url('/#website'),
            'url' => home_url('/'),
            'name' => get_bloginfo('name'),
            'description' => get_bloginfo('description'),
            'publisher' => [
                '@id' => home_url('/#organization'),
            ],
        ];
        
        // Add potential search action
        $schema['potentialAction'] = [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => home_url('/?s={search_term_string}'),
            ],
            'query-input' => 'required name=search_term_string',
        ];
        
        return $schema;
    }
    
    /**
     * Generate content-specific schema for a post
     * 
     * @param int $post_id Post ID
     * @return array|null Schema data or null
     */
    private function generate_content_schema($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return null;
        }
        
        // Check for schema type override
        $override_type = get_post_meta($post_id, self::META_FIELDS['geo_schema_type'], true);
        
        // Determine schema type
        $schema_type = $this->determine_schema_type($post, $override_type);
        
        $schema = [
            '@type' => $schema_type,
            '@id' => get_permalink($post_id) . '#primary',
            'url' => get_permalink($post_id),
            'headline' => $post->post_title,
            'datePublished' => get_the_date('c', $post_id),
            'dateModified' => get_the_modified_date('c', $post_id),
            'author' => $this->get_author_schema($post->post_author),
            'publisher' => [
                '@id' => home_url('/#organization'),
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => get_permalink($post_id),
            ],
        ];
        
        // Add custom AI summary if available
        $geo_summary = get_post_meta($post_id, self::META_FIELDS['geo_summary'], true);
        if (!empty($geo_summary)) {
            $schema['description'] = $geo_summary;
        } else {
            $schema['description'] = wp_trim_words(strip_tags($post->post_content), 30);
        }
        
        // Add featured image
        $thumbnail_id = get_post_thumbnail_id($post_id);
        if ($thumbnail_id) {
            $image_url = wp_get_attachment_image_url($thumbnail_id, 'large');
            if ($image_url) {
                $schema['image'] = $image_url;
            }
        }
        
        // Add semantic keywords
        $keywords = get_post_meta($post_id, self::META_FIELDS['geo_keywords'], true);
        if (!empty($keywords)) {
            $schema['keywords'] = $keywords;
        }
        
        // Handle FAQPage schema
        if ($schema_type === 'FAQPage') {
            $faq_data = get_post_meta($post_id, self::META_FIELDS['geo_faq_data'], true);
            if (!empty($faq_data)) {
                $faq_items = json_decode($faq_data, true);
                if (is_array($faq_items)) {
                    $schema['mainEntity'] = [];
                    foreach ($faq_items as $item) {
                        $schema['mainEntity'][] = [
                            '@type' => 'Question',
                            'name' => $item['question'] ?? '',
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $item['answer'] ?? '',
                            ],
                        ];
                    }
                }
            }
        }
        
        // Handle HowTo schema
        if ($schema_type === 'HowTo') {
            $schema = array_merge($schema, $this->generate_howto_schema($post_id));
        }
        
        return $schema;
    }
    
    /**
     * Generate BreadcrumbList schema
     * 
     * @return array|null Breadcrumb schema or null
     */
    private function generate_breadcrumb_schema() {
        $breadcrumbs = [];
        
        // Home
        $breadcrumbs[] = [
            '@type' => 'ListItem',
            'position' => 1,
            'name' => __('Home', 'wp-geo-insights'),
            'item' => home_url('/'),
        ];
        
        $position = 2;
        
        // Add categories/terms if on single post
        if (is_singular('post')) {
            $categories = get_the_category();
            if (!empty($categories)) {
                $category = $categories[0];
                $breadcrumbs[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => $category->name,
                    'item' => get_category_link($category->term_id),
                ];
            }
        }
        
        // Add current page
        if (!is_front_page()) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'name' => get_the_title(),
                'item' => get_permalink(),
            ];
        }
        
        if (count($breadcrumbs) < 2) {
            return null;
        }
        
        return [
            '@type' => 'BreadcrumbList',
            '@id' => get_permalink() . '#breadcrumb',
            'itemListElement' => $breadcrumbs,
        ];
    }
    
    /**
     * Generate author schema
     * 
     * @param int $author_id Author user ID
     * @return array Author schema data
     */
    private function get_author_schema($author_id) {
        $author = get_userdata($author_id);
        
        return [
            '@type' => 'Person',
            '@id' => get_author_posts_url($author_id) . '#author',
            'name' => $author ? $author->display_name : __('Unknown Author', 'wp-geo-insights'),
        ];
    }
    
    /**
     * Determine the appropriate schema type for a post
     * 
     * @param WP_Post $post Post object
     * @param string $override Override schema type
     * @return string Schema type
     */
    private function determine_schema_type($post, $override = '') {
        if (!empty($override)) {
            return $override;
        }
        
        // Auto-detect based on post type and content
        $post_type = $post->post_type;
        
        $type_map = [
            'post' => 'BlogPosting',
            'page' => 'WebPage',
            'product' => 'Product',
            'recipe' => 'Recipe',
            'review' => 'Review',
        ];
        
        if (isset($type_map[$post_type])) {
            return $type_map[$post_type];
        }
        
        // Default to Article
        return 'Article';
    }
    
    /**
     * Generate HowTo schema data
     * 
     * @param int $post_id Post ID
     * @return array HowTo schema components
     */
    private function generate_howto_schema($post_id) {
        // This would parse content for steps in a real implementation
        return [
            'step' => [
                '@type' => 'HowToStep',
                'name' => __('Step 1', 'wp-geo-insights'),
                'text' => __('First step description', 'wp-geo-insights'),
            ],
        ];
    }
    
    /**
     * Get social profile URLs from theme settings
     * 
     * @return array Array of social profile URLs
     */
    private function get_social_profiles() {
        $profiles = [];
        
        // Common social profile options
        $social_sites = [
            'facebook',
            'twitter',
            'instagram',
            'linkedin',
            'youtube',
            'pinterest',
        ];
        
        foreach ($social_sites as $site) {
            $url = get_theme_mod($site . '_url');
            if (!empty($url)) {
                $profiles[] = esc_url($url);
            }
        }
        
        return $profiles;
    }
    
    /**
     * Enhance content semantically for better AI understanding
     * 
     * @param string $content Post content
     * @return string Enhanced content
     */
    public function enhance_content_semantically($content) {
        // Only on singular pages
        if (!is_singular()) {
            return $content;
        }
        
        $post_id = get_the_ID();
        
        // Get GEO summary and wrap it
        $geo_summary = get_post_meta($post_id, self::META_FIELDS['geo_summary'], true);
        
        if (!empty($geo_summary)) {
            // Add summary as a data attribute for AI extraction
            $summary_html = sprintf(
                '<div class="wpgelo-ai-summary" data-ai-summary="%s" style="display:none;" aria-hidden="true"></div>',
                esc_attr($geo_summary)
            );
            
            // Prepend to content
            $content = $summary_html . $content;
        }
        
        // Get keywords and add as semantic data
        $keywords = get_post_meta($post_id, self::META_FIELDS['geo_keywords'], true);
        
        if (!empty($keywords)) {
            $keywords_array = array_map('trim', explode(',', $keywords));
            $keywords_html = sprintf(
                '<div class="wpgelo-semantic-keywords" data-keywords="%s" style="display:none;" aria-hidden="true"></div>',
                esc_attr(wp_json_encode($keywords_array))
            );
            
            $content = $keywords_html . $content;
        }
        
        return $content;
    }
    
    /**
     * Calculate schema contribution to GEO score
     * 
     * @return int Score from 0-100
     */
    public function calculate_schema_score() {
        $score = 0;
        
        // Check if auto-inject is enabled (20 points)
        $settings = $this->core->get_settings();
        if ($settings->get('schema_auto_inject', true)) {
            $score += 20;
        }
        
        // Check Organization schema exists (20 points)
        $org_type = $settings->get('schema_organization_type');
        if (!empty($org_type)) {
            $score += 20;
        }
        
        // Check custom logo (10 points)
        if (get_theme_mod('custom_logo')) {
            $score += 10;
        }
        
        // Check recent posts have custom summaries (up to 50 points)
        $recent_posts = get_posts([
            'numberposts' => 10,
            'post_status' => 'publish',
        ]);
        
        $posts_with_summary = 0;
        foreach ($recent_posts as $post) {
            $summary = get_post_meta($post->ID, self::META_FIELDS['geo_summary'], true);
            if (!empty($summary)) {
                $posts_with_summary++;
            }
        }
        
        if (count($recent_posts) > 0) {
            $score += round(($posts_with_summary / count($recent_posts)) * 50);
        }
        
        return min(100, $score);
    }
    
    /**
     * Calculate readability score for AI
     * 
     * @return int Score from 0-100
     */
    public function calculate_readability_score() {
        // Simplified readability calculation
        // In production, this would use more sophisticated algorithms
        
        $recent_posts = get_posts([
            'numberposts' => 5,
            'post_status' => 'publish',
        ]);
        
        if (empty($recent_posts)) {
            return 50; // Default
        }
        
        $total_score = 0;
        
        foreach ($recent_posts as $post) {
            $content = $post->post_content;
            $word_count = str_word_count(strip_tags($content));
            $sentence_count = preg_match_all('/[.!?]+/', $content);
            $sentence_count = max(1, $sentence_count);
            
            // Average sentence length (ideal: 15-20 words)
            $avg_sentence_length = $word_count / $sentence_count;
            
            if ($avg_sentence_length <= 20) {
                $total_score += 100;
            } elseif ($avg_sentence_length <= 25) {
                $total_score += 80;
            } elseif ($avg_sentence_length <= 30) {
                $total_score += 60;
            } else {
                $total_score += 40;
            }
        }
        
        return round($total_score / count($recent_posts));
    }
    
    /**
     * Get count of schema types used on site
     * 
     * @return int Number of schema types
     */
    public function get_schema_count() {
        // Count unique schema types used
        $count = 2; // Organization and WebSite are always present
        
        // Check for various content types
        if (have_posts()) {
            $count++; // At least one content schema
        }
        
        return $count;
    }
    
    /**
     * Get recommendations for schema improvement
     * 
     * @return array Array of recommendations
     */
    public function get_recommendations() {
        $recommendations = [];
        $settings = $this->core->get_settings();
        
        // Check if auto-inject is disabled
        if (!$settings->get('schema_auto_inject', true)) {
            $recommendations[] = [
                'type' => 'warning',
                'title' => __('Enable Schema Auto-Injection', 'wp-geo-insights'),
                'message' => __('Schema markup is not being automatically injected. Enable this for better AI discoverability.', 'wp-geo-insights'),
                'action_url' => admin_url('admin.php?page=wpgelo-settings'),
            ];
        }
        
        // Check for custom logo
        if (!get_theme_mod('custom_logo')) {
            $recommendations[] = [
                'type' => 'info',
                'title' => __('Add a Site Logo', 'wp-geo-insights'),
                'message' => __('Adding a logo improves your Organization schema and brand recognition.', 'wp-geo-insights'),
                'action_url' => admin_url('customize.php?autofocus[control]=custom_logo'),
            ];
        }
        
        // Check recent posts for summaries
        $recent_posts = get_posts(['numberposts' => 5]);
        $missing_summaries = 0;
        
        foreach ($recent_posts as $post) {
            $summary = get_post_meta($post->ID, self::META_FIELDS['geo_summary'], true);
            if (empty($summary)) {
                $missing_summaries++;
            }
        }
        
        if ($missing_summaries > 0) {
            $recommendations[] = [
                'type' => 'info',
                'title' => __('Add AI Summaries to Content', 'wp-geo-insights'),
                'message' => sprintf(
                    _n('%d recent post is missing an AI-optimized summary.', '%d recent posts are missing AI-optimized summaries.', $missing_summaries, 'wp-geo-insights'),
                    $missing_summaries
                ),
                'action_url' => admin_url('edit.php'),
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Render Page Optimizer admin page
     */
    public function render_page_optimizer() {
        ?>
        <div class="wrap wpgelo-page-optimizer">
            <h1><?php _e('On-Page GEO Optimization', 'wp-geo-insights'); ?></h1>
            
            <!-- Schema Overview -->
            <div class="wpgelo-section">
                <h2><?php _e('Schema.org Status', 'wp-geo-insights'); ?></h2>
                
                <table class="widefat" style="margin-top: 15px;">
                    <thead>
                        <tr>
                            <th><?php _e('Schema Type', 'wp-geo-insights'); ?></th>
                            <th><?php _e('Status', 'wp-geo-insights'); ?></th>
                            <th><?php _e('Actions', 'wp-geo-insights'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php _e('Organization', 'wp-geo-insights'); ?></td>
                            <td>
                                <span style="color: #00a32a;">✓ <?php _e('Active', 'wp-geo-insights'); ?></span>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=wpgelo-settings'); ?>" class="button button-small">
                                    <?php _e('Configure', 'wp-geo-insights'); ?>
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('WebSite', 'wp-geo-insights'); ?></td>
                            <td>
                                <span style="color: #00a32a;">✓ <?php _e('Active', 'wp-geo-insights'); ?></span>
                            </td>
                            <td>
                                <span class="description"><?php _e('Auto-generated', 'wp-geo-insights'); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('BreadcrumbList', 'wp-geo-insights'); ?></td>
                            <td>
                                <span style="color: #00a32a;">✓ <?php _e('Active', 'wp-geo-insights'); ?></span>
                            </td>
                            <td>
                                <span class="description"><?php _e('Auto-generated', 'wp-geo-insights'); ?></span>
                            </td>
                        </tr>
                        <tr>
                            <td><?php _e('Article/BlogPosting', 'wp-geo-insights'); ?></td>
                            <td>
                                <span style="color: #00a32a;">✓ <?php _e('Active', 'wp-geo-insights'); ?></span>
                            </td>
                            <td>
                                <a href="<?php echo admin_url('edit.php'); ?>" class="button button-small">
                                    <?php _e('Edit Posts', 'wp-geo-insights'); ?>
                                </a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Content Optimization Status -->
            <div class="wpgelo-section">
                <h2><?php _e('Content Optimization Status', 'wp-geo-insights'); ?></h2>
                
                <?php
                $posts_without_summary = get_posts([
                    'numberposts' => 20,
                    'post_status' => 'publish',
                    'meta_query' => [
                        [
                            'key' => self::META_FIELDS['geo_summary'],
                            'compare' => 'NOT EXISTS',
                        ],
                    ],
                ]);
                
                $posts_without_keywords = get_posts([
                    'numberposts' => 20,
                    'post_status' => 'publish',
                    'meta_query' => [
                        [
                            'key' => self::META_FIELDS['geo_keywords'],
                            'compare' => 'NOT EXISTS',
                        ],
                    ],
                ]);
                ?>
                
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-top: 15px;">
                    <div class="wpgelo-stat-box">
                        <h3><?php _e('Missing AI Summaries', 'wp-geo-insights'); ?></h3>
                        <div class="wpgelo-stat-number"><?php echo count($posts_without_summary); ?></div>
                        <p class="description"><?php _e('Posts that need AI-friendly summaries', 'wp-geo-insights'); ?></p>
                    </div>
                    
                    <div class="wpgelo-stat-box">
                        <h3><?php _e('Missing Semantic Keywords', 'wp-geo-insights'); ?></h3>
                        <div class="wpgelo-stat-number"><?php echo count($posts_without_keywords); ?></div>
                        <p class="description"><?php _e('Posts without semantic keyword data', 'wp-geo-insights'); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Schema Validator -->
            <div class="wpgelo-section">
                <h2><?php _e('Schema Validator', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Test your schema markup for errors and optimization opportunities.', 'wp-geo-insights'); ?></p>
                
                <form id="schema-validator-form" style="margin-top: 15px;">
                    <input type="url" name="test_url" value="<?php echo esc_attr(home_url()); ?>" 
                           class="large-text" placeholder="<?php esc_attr_e('Enter a URL to validate', 'wp-geo-insights'); ?>"/>
                    <button type="submit" class="button button-primary" style="margin-top: 10px;">
                        <?php _e('Validate Schema', 'wp-geo-insights'); ?>
                    </button>
                </form>
                
                <div id="schema-validator-results" style="margin-top: 15px;"></div>
            </div>
            
            <!-- Bulk Optimization -->
            <div class="wpgelo-section">
                <h2><?php _e('Bulk Optimization', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Apply GEO optimizations to multiple posts at once.', 'wp-geo-insights'); ?></p>
                
                <p style="margin-top: 15px;">
                    <button type="button" class="button wpgelo-bulk-action" data-action="generate-summaries">
                        <?php _e('Generate AI Summaries', 'wp-geo-insights'); ?>
                    </button>
                    <button type="button" class="button wpgelo-bulk-action" data-action="extract-keywords">
                        <?php _e('Extract Keywords', 'wp-geo-insights'); ?>
                    </button>
                </p>
            </div>
        </div>
        
        <style>
        .wpgelo-section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .wpgelo-stat-box { background: #f9fafb; padding: 20px; border-radius: 8px; text-align: center; }
        .wpgelo-stat-number { font-size: 36px; font-weight: bold; color: #2271b1; }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            $('#schema-validator-form').on('submit', function(e) {
                e.preventDefault();
                
                var url = $(this).find('[name="test_url"]').val();
                var resultsDiv = $('#schema-validator-results');
                
                resultsDiv.html('<p><?php _e('Validating...', 'wp-geo-insights'); ?></p>');
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'wpgelo_validate_schema',
                        url: url,
                        nonce: '<?php echo wp_create_nonce('wpgelo_validate_schema'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            resultsDiv.html(response.data);
                        } else {
                            resultsDiv.html('<p style="color: #d63638;">' + response.data + '</p>');
                        }
                    }
                });
            });
        });
        </script>
        <?php
        
        // Handle AJAX schema validation
        add_action('wp_ajax_wpgelo_validate_schema', function() {
            check_ajax_referer('wpgelo_validate_schema', 'nonce');
            
            $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';
            
            if (empty($url)) {
                wp_send_json_error(__('Invalid URL provided.', 'wp-geo-insights'));
                return;
            }
            
            // Fetch the page
            $response = wp_remote_get($url, ['timeout' => 15]);
            
            if (is_wp_error($response)) {
                wp_send_json_error(__('Could not fetch the URL.', 'wp-geo-insights'));
                return;
            }
            
            $html = wp_remote_retrieve_body($response);
            
            // Extract JSON-LD
            $schemas_found = [];
            if (preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches)) {
                foreach ($matches[1] as $json) {
                    $data = json_decode($json, true);
                    if ($data) {
                        if (isset($data['@graph'])) {
                            foreach ($data['@graph'] as $item) {
                                $schemas_found[] = isset($item['@type']) ? $item['@type'] : 'Unknown';
                            }
                        } elseif (isset($data['@type'])) {
                            $schemas_found[] = $data['@type'];
                        }
                    }
                }
            }
            
            if (empty($schemas_found)) {
                wp_send_json_success('<p style="color: #d63638;">' . __('No schema markup found on this page.', 'wp-geo-insights') . '</p>');
                return;
            }
            
            $output = '<h4>' . __('Schemas Found:', 'wp-geo-insights') . '</h4>';
            $output .= '<ul>';
            foreach ($schemas_found as $type) {
                $output .= '<li><span style="color: #00a32a;">✓</span> ' . esc_html($type) . '</li>';
            }
            $output .= '</ul>';
            
            $output .= '<p><a href="https://validator.schema.org/?url=' . rawurlencode($url) . '" target="_blank" class="button">';
            $output .= __('Test on Google Rich Results Test', 'wp-geo-insights') . '</a></p>';
            
            wp_send_json_success($output);
        });
    }
    
    /**
     * REST API endpoint for schema validation
     * 
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response with validation results
     */
    public function rest_validate_schema($request) {
        $url = $request->get_param('url');
        
        if (empty($url)) {
            return new \WP_REST_Response([
                'success' => false,
                'error' => __('URL is required.', 'wp-geo-insights'),
            ], 400);
        }
        
        // Validate the URL
        $response = wp_remote_get(esc_url_raw($url), ['timeout' => 15]);
        
        if (is_wp_error($response)) {
            return new \WP_REST_Response([
                'success' => false,
                'error' => $response->get_error_message(),
            ], 500);
        }
        
        $html = wp_remote_retrieve_body($response);
        
        // Extract and analyze schema
        $schemas = [];
        if (preg_match_all('/<script type="application\/ld\+json"[^>]*>(.*?)<\/script>/s', $html, $matches)) {
            foreach ($matches[1] as $json) {
                $data = json_decode($json, true);
                if ($data) {
                    $schemas[] = $data;
                }
            }
        }
        
        return new \WP_REST_Response([
            'success' => true,
            'schemas_found' => count($schemas),
            'schemas' => $schemas,
            'url' => $url,
        ], 200);
    }
}



