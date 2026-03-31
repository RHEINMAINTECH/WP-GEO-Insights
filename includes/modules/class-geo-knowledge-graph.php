
<?php
/**
 * GEO Knowledge Graph Module
 * Manages entities and relationships for knowledge graph optimization.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GPGE_KnowledgeGraph {
    
    /** @var WPGEO_Core Core plugin instance */
    private $core;
    
    /** @var array Entity types supported */
    const ENTITY_TYPES = [
        'Person' => 'Person',
        'Organization' => 'Organization',
        'Place' => 'Place',
        'Product' => 'Product',
        'Service' => 'Service',
        'Event' => 'Event',
        'Concept' => 'Concept',
        'Topic' => 'Topic',
    ];
    
    /**
     * Constructor
     * 
     * @param WPGEO_Core $core Core plugin instance
     */
    public function __construct($core) {
        $this->core = $core;
        
        // Hook into content save to extract entities
        add_action('save_post', [$this, 'extract_entities_from_content'], 20, 3);
    }
    
    /**
     * Extract entities from post content and save to knowledge graph
     * 
     * @param int $post_id Post ID
     * @param WP_Post $post Post object
     * @param bool $update Whether this is an update
     */
    public function extract_entities_from_content($post_id, $post, $update) {
        // Skip auto-saves and revisions
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (wp_is_post_revision($post_id)) {
            return;
        }
        
        // Get content to analyze
        $content = $post->post_title . ' ' . $post->post_content;
        
        // Extract keywords from GEO meta
        $keywords = get_post_meta($post_id, GPGE_PageEnhancer::META_FIELDS['geo_keywords'], true);
        
        if (!empty($keywords)) {
            $keyword_array = array_map('trim', explode(',', $keywords));
            
            foreach ($keyword_array as $keyword) {
                if (strlen($keyword) > 2) {
                    // Save as entity
                    $this->save_entity($keyword, [
                        'type' => 'Concept',
                        'post_id' => $post_id,
                        'description' => sprintf(
                            __('Mentioned in: %s', 'wp-geo-insights'),
                            $post->post_title
                        ),
                    ]);
                }
            }
        }
        
        // Extract named entities (simplified - in production would use NLP)
        $this->extract_named_entities($content, $post_id);
    }
    
    /**
     * Extract named entities from content
     * 
     * @param string $content Content to analyze
     * @param int $post_id Associated post ID
     */
    private function extract_named_entities($content, $post_id) {
        // Simple pattern matching for common entities
        // In production, this would use proper NLP or AI
        
        $patterns = [
            // Organizations (capitalized words followed by Inc, LLC, etc.)
            '/\b([A-Z][a-zA-Z]+(?:\s+[A-Z][a-zA-Z]+)*)\s+(?:Inc|LLC|Ltd|GmbH|Corp|Company)\b/',
            // Person names (simplified: capitalized word pairs)
            '/\b([A-Z][a-z]+\s+[A-Z][a-z]+)\b/',
        ];
        
        $found_entities = [];
        
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $content, $matches)) {
                foreach ($matches[1] as $entity_name) {
                    if (!in_array($entity_name, $found_entities) && strlen($entity_name) > 3) {
                        $found_entities[] = $entity_name;
                    }
                }
            }
        }
        
        // Save found entities
        foreach ($found_entities as $entity_name) {
            $this->save_entity($entity_name, [
                'type' => 'Concept',
                'post_id' => $post_id,
            ]);
        }
    }
    
    /**
     * Save an entity to the knowledge graph
     * 
     * @param string $name Entity name
     * @param array $data Entity data
     * @return int|false Entity ID or false on failure
     */
    public function save_entity($name, $data = []) {
        $db = $this->core->get_db();
        return $db->save_entity($name, $data);
    }
    
    /**
     * Get entity by name
     * 
     * @param string $name Entity name
     * @return object|null Entity object or null
     */
    public function get_entity($name) {
        $db = $this->core->get_db();
        return $db->get_entity($name);
    }
    
    /**
     * Get all entities of a specific type
     * 
     * @param string $type Entity type
     * @return array Array of entities
     */
    public function get_entities_by_type($type) {
        $db = $this->core->get_db();
        return $db->get_entities_by_type($type);
    }
    
    /**
     * Generate knowledge graph visualization data
     * 
     * @return array Graph data for visualization
     */
    public function get_graph_visualization_data() {
        $db = $this->core->get_db();
        $stats = $db->get_entity_statistics();
        
        $nodes = [];
        $edges = [];
        
        // Get all entities
        global $wpdb;
        $table = $wpdb->prefix . 'geo_entities';
        $entities = $wpdb->get_results("SELECT * FROM {$table} ORDER BY citation_count DESC LIMIT 100");
        
        foreach ($entities as $entity) {
            $nodes[] = [
                'id' => $entity->id,
                'label' => $entity->entity_name,
                'type' => $entity->entity_type,
                'weight' => $entity->citation_count,
            ];
            
            // Parse relationships if available
            if (!empty($entity->relationships)) {
                $relationships = json_decode($entity->relationships, true);
                if (is_array($relationships)) {
                    foreach ($relationships as $related_id) {
                        $edges[] = [
                            'from' => $entity->id,
                            'to' => $related_id,
                        ];
                    }
                }
            }
        }
        
        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'stats' => $stats,
        ];
    }
    
    /**
     * Calculate knowledge graph health score
     * 
     * @return int Score from 0-100
     */
    public function calculate_graph_score() {
        $db = $this->core->get_db();
        $stats = $db->get_entity_statistics();
        
        if (empty($stats)) {
            return 0;
        }
        
        $total_entities = 0;
        $total_citations = 0;
        $type_variety = count($stats);
        
        foreach ($stats as $stat) {
            $total_entities += $stat->count;
            $total_citations += $stat->total_citations;
        }
        
        // Score based on entity count (up to 40 points)
        $entity_score = min(40, $total_entities * 2);
        
        // Score based on citation count (up to 30 points)
        $citation_score = min(30, $total_citations);
        
        // Score based on type variety (up to 30 points)
        $variety_score = min(30, $type_variety * 10);
        
        return $entity_score + $citation_score + $variety_score;
    }
    
    /**
     * Get recommendations for knowledge graph improvement
     * 
     * @return array Array of recommendations
     */
    public function get_recommendations() {
        $recommendations = [];
        $db = $this->core->get_db();
        $stats = $db->get_entity_statistics();
        
        if (empty($stats)) {
            $recommendations[] = [
                'type' => 'warning',
                'title' => __('Build Your Knowledge Graph', 'wp-geo-insights'),
                'message' => __('No entities have been indexed yet. Add semantic keywords to your content to build the knowledge graph.', 'wp-geo-insights'),
                'action_url' => admin_url('edit.php'),
            ];
        }
        
        // Check entity variety
        $type_count = count($stats);
        if ($type_count < 3) {
            $recommendations[] = [
                'type' => 'info',
                'title' => __('Diversify Entity Types', 'wp-geo-insights'),
                'message' => __('Your knowledge graph has limited entity variety. Consider adding more semantic keywords across different topics.', 'wp-geo-insights'),
                'action_url' => admin_url('admin.php?page=wpgelo-knowledge-graph'),
            ];
        }
        
        return $recommendations;
    }
    
    /**
     * Render Knowledge Graph admin page
     */
    public function render_knowledge_graph() {
        $graph_data = $this->get_graph_visualization_data();
        $db = $this->core->get_db();
        $stats = $db->get_entity_statistics();
        ?>
        <div class="wrap wpgelo-knowledge-graph">
            <h1><?php _e('Knowledge Graph & Entity Management', 'wp-geo-insights'); ?></h1>
            
            <!-- Graph Statistics -->
            <div class="wpgelo-section">
                <h2><?php _e('Graph Statistics', 'wp-geo-insights'); ?></h2>
                
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 15px;">
                    <div class="wpgelo-stat-box">
                        <h3><?php _e('Total Entities', 'wp-geo-insights'); ?></h3>
                        <div class="wpgelo-stat-number"><?php echo count($graph_data['nodes']); ?></div>
                    </div>
                    
                    <div class="wpgelo-stat-box">
                        <h3><?php _e('Entity Types', 'wp-geo-insights'); ?></h3>
                        <div class="wpgelo-stat-number"><?php echo count($stats); ?></div>
                    </div>
                    
                    <div class="wpgelo-stat-box">
                        <h3><?php _e('Graph Score', 'wp-geo-insights'); ?></h3>
                        <div class="wpgelo-stat-number"><?php echo $this->calculate_graph_score(); ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Entity Types Breakdown -->
            <div class="wpgelo-section">
                <h2><?php _e('Entity Types Breakdown', 'wp-geo-insights'); ?></h2>
                
                <?php if (!empty($stats)): ?>
                    <table class="widefat" style="margin-top: 15px;">
                        <thead>
                            <tr>
                                <th><?php _e('Type', 'wp-geo-insights'); ?></th>
                                <th><?php _e('Count', 'wp-geo-insights'); ?></th>
                                <th><?php _e('Total Citations', 'wp-geo-insights'); ?></th>
                                <th><?php _e('Actions', 'wp-geo-insights'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats as $stat): ?>
                                <tr>
                                    <td><?php echo esc_html($stat->entity_type ?: 'Unknown'); ?></td>
                                    <td><?php echo esc_html($stat->count); ?></td>
                                    <td><?php echo esc_html($stat->total_citations); ?></td>
                                    <td>
                                        <button type="button" class="button button-small wpgelo-view-entities" 
                                                data-type="<?php echo esc_attr($stat->entity_type); ?>">
                                            <?php _e('View', 'wp-geo-insights'); ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="description"><?php _e('No entities have been indexed yet.', 'wp-geo-insights'); ?></p>
                <?php endif; ?>
            </div>
            
            <!-- Graph Visualization -->
            <div class="wpgelo-section">
                <h2><?php _e('Knowledge Graph Visualization', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Visual representation of your site\'s entity relationships.', 'wp-geo-insights'); ?></p>
                
                <div id="knowledge-graph-container" style="height: 400px; background: #f9fafb; border-radius: 8px; margin-top: 15px; display: flex; align-items: center; justify-content: center;">
                    <?php if (!empty($graph_data['nodes'])): ?>
                        <p><?php _e('Graph visualization would render here with a JavaScript library like D3.js or Vis.js', 'wp-geo-insights'); ?></p>
                    <?php else: ?>
                        <p class="description"><?php _e('Add entities to see the knowledge graph visualization.', 'wp-geo-insights'); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Entity Management -->
            <div class="wpgelo-section">
                <h2><?php _e('Entity Management', 'wp-geo-insights'); ?></h2>
                
                <!-- Add Entity Form -->
                <form id="add-entity-form" style="margin-bottom: 20px;">
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Add New Entity', 'wp-geo-insights'); ?></th>
                            <td>
                                <input type="text" name="entity_name" class="regular-text" 
                                       placeholder="<?php esc_attr_e('Entity name', 'wp-geo-insights'); ?>" required/>
                                <select name="entity_type" style="margin-left: 10px;">
                                    <?php foreach (self::ENTITY_TYPES as $type): ?>
                                        <option value="<?php echo esc_attr($type); ?>"><?php echo esc_html($type); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="button" style="margin-left: 10px;">
                                    <?php _e('Add Entity', 'wp-geo-insights'); ?>
                                </button>
                            </td>
                        </tr>
                    </table>
                </form>
                
                <!-- Entity List -->
                <div id="entity-list">
                    <?php $this->render_entity_list(); ?>
                </div>
            </div>
            
            <!-- Export/Import -->
            <div class="wpgelo-section">
                <h2><?php _e('Export & Import', 'wp-geo-insights'); ?></h2>
                
                <p>
                    <button type="button" class="button wpgelo-export-entities">
                        <?php _e('Export Entities (JSON)', 'wp-geo-insights'); ?>
                    </button>
                </p>
                
                <p class="description"><?php _e('Export your knowledge graph for backup or use on another site.', 'wp-geo-insights'); ?></p>
            </div>
        </div>
        
        <style>
        .wpgelo-section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .wpgelo-stat-box { background: #f9fafb; padding: 20px; border-radius: 8px; text-align: center; }
        .wpgelo-stat-number { font-size: 36px; font-weight: bold; color: #2271b1; }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Add entity form handler
            $('#add-entity-form').on('submit', function(e) {
                e.preventDefault();
                
                var form = $(this);
                var name = form.find('[name="entity_name"]').val();
                var type = form.find('[name="entity_type"]').val();
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'wpgelo_add_entity',
                        entity_name: name,
                        entity_type: type,
                        nonce: '<?php echo wp_create_nonce('wpgelo_entity_action'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert(response.data || '<?php _e('Failed to add entity.', 'wp-geo-insights'); ?>');
                        }
                    }
                });
            });
            
            // View entities by type
            $('.wpgelo-view-entities').on('click', function() {
                var type = $(this).data('type');
                $('#entity-list').load('<?php echo admin_url('admin-ajax.php'); ?>?action=wpgelo_get_entities&type=' + encodeURIComponent(type));
            });
            
            // Export entities
            $('.wpgelo-export-entities').on('click', function() {
                window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?action=wpgelo_export_entities&nonce=<?php echo wp_create_nonce('wpgelo_export'); ?>';
            });
        });
        </script>
        <?php
        
        // AJAX handlers
        add_action('wp_ajax_wpgelo_add_entity', function() {
            check_ajax_referer('wpgelo_entity_action', 'nonce');
            
            $name = isset($_POST['entity_name']) ? sanitize_text_field($_POST['entity_name']) : '';
            $type = isset($_POST['entity_type']) ? sanitize_text_field($_POST['entity_type']) : 'Concept';
            
            if (empty($name)) {
                wp_send_json_error(__('Entity name is required.', 'wp-geo-insights'));
                return;
            }
            
            $result = $this->save_entity($name, ['type' => $type]);
            
            if ($result) {
                wp_send_json_success(__('Entity added successfully.', 'wp-geo-insights'));
            } else {
                wp_send_json_error(__('Failed to add entity.', 'wp-geo-insights'));
            }
        });
        
        add_action('wp_ajax_wpgelo_get_entities', function() {
            $type = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';
            
            $entities = $this->get_entities_by_type($type);
            
            if (empty($entities)) {
                echo '<p class="description">' . __('No entities found.', 'wp-geo-insights') . '</p>';
                wp_die();
            }
            
            echo '<table class="widefat"><thead><tr><th>' . __('Name', 'wp-geo-insights') . '</th><th>' . __('Type', 'wp-geo-insights') . '</th><th>' . __('Citations', 'wp-geo-insights') . '</th></tr></thead><tbody>';
            
            foreach ($entities as $entity) {
                echo '<tr>';
                echo '<td>' . esc_html($entity->entity_name) . '</td>';
                echo '<td>' . esc_html($entity->entity_type) . '</td>';
                echo '<td>' . esc_html($entity->citation_count) . '</td>';
                echo '</tr>';
            }
            
            echo '</tbody></table>';
            wp_die();
        });
        
        add_action('wp_ajax_wpgelo_export_entities', function() {
            check_ajax_referer('wpgelo_export', 'nonce');
            
            global $wpdb;
            $table = $wpdb->prefix . 'geo_entities';
            $entities = $wpdb->get_results("SELECT * FROM {$table}");
            
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="knowledge-graph-export.json"');
            
            echo wp_json_encode($entities, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        });
    }
    
    /**
     * Render entity list table
     */
    private function render_entity_list() {
        global $wpdb;
        $table = $wpdb->prefix . 'geo_entities';
        $entities = $wpdb->get_results("SELECT * FROM {$table} ORDER BY citation_count DESC LIMIT 20");
        
        if (empty($entities)) {
            echo '<p class="description">' . __('No entities found. Add semantic keywords to your posts to build the knowledge graph.', 'wp-geo-insights') . '</p>';
            return;
        }
        
        echo '<table class="widefat"><thead><tr>';
        echo '<th>' . __('Name', 'wp-geo-insights') . '</th>';
        echo '<th>' . __('Type', 'wp-geo-insights') . '</th>';
        echo '<th>' . __('Citations', 'wp-geo-insights') . '</th>';
        echo '<th>' . __('Updated', 'wp-geo-insights') . '</th>';
        echo '</tr></thead><tbody>';
        
        foreach ($entities as $entity) {
            echo '<tr>';
            echo '<td><strong>' . esc_html($entity->entity_name) . '</strong></td>';
            echo '<td>' . esc_html($entity->entity_type ?: 'Unknown') . '</td>';
            echo '<td>' . esc_html($entity->citation_count) . '</td>';
            echo '<td>' . esc_html(human_time_diff(strtotime($entity->updated_at), current_time('timestamp'))) . ' ago</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
    }
}



