
<?php
/**
 * GEO Research & Audit Module
 * Performs AI-powered brand research and site audits.
 */

if (!defined('ABSPATH')) {
    exit;
}

class GPGE_ResearchAudit {
    
    /** @var WPGEO_Core Core plugin instance */
    private $core;
    
    /**
     * Constructor
     * 
     * @param WPGEO_Core $core Core plugin instance
     */
    public function __construct($core) {
        $this->core = $core;
    }
    
    /**
     * Perform brand audit using AI
     * 
     * @param string $brand_name Brand/company name to research
     * @param string|null $website_url Website URL (optional)
     * @return array Audit results
     */
    public function perform_brand_audit($brand_name, $website_url = null) {
        // Get settings for API configuration
        $settings = $this->core->get_settings();
        
        // Determine which provider to use based on available API keys
        $provider = $settings->get('default_model_provider', 'openai');
        $api_key = $settings->get_api_key($provider);
        
        if (empty($api_key)) {
            return [
                'success' => false,
                'error' => __('No API key configured. Please configure an AI provider in settings.', 'wp-geo-insights'),
            ];
        }
        
        // Build research prompt
        $prompt = $this->build_brand_audit_prompt($brand_name, $website_url);
        
        // Make API request based on provider
        try {
            switch ($provider) {
                case 'openai':
                    $result = $this->call_openai_api($api_key, $prompt);
                    break;
                    
                case 'anthropic':
                    $result = $this->call_anthropic_api($api_key, $prompt);
                    break;
                    
                case 'google':
                    $result = $this->call_google_api($api_key, $prompt);
                    break;
                    
                default:
                    return [
                        'success' => false,
                        'error' => __('Unknown provider specified.', 'wp-geo-insights'),
                    ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
        
        // Parse the response
        $parsed_result = $this->parse_brand_audit_response($result);
        
        // Save to audit log
        if (isset($parsed_result['success']) && $parsed_result['success']) {
            $db = $this->core->get_db();
            $db->save_audit_log('brand_research', [
                'url' => $website_url ?? home_url(),
                'provider' => $provider,
                'response' => $result,
                'geo_score' => isset($parsed_result['geo_score']) ? $parsed_result['geo_score'] : 0,
            ]);
        }
        
        return $parsed_result;
    }
    
    /**
     * Build the brand audit prompt for AI
     * 
     * @param string $brand_name Brand name
     * @param string|null $website_url Website URL
     * @return string Formatted prompt
     */
    private function build_brand_audit_prompt($brand_name, $website_url) {
        $display_url = !empty($website_url) ? $website_url : 'Not provided';
        
        $prompt = <<<PROMPT
You are an expert AI researcher and brand analyst. Analyze the following brand/company information:

Brand/Company Name: {$brand_name}
Website URL: {$display_url}

Please provide a detailed analysis in JSON format with the following structure:

{
    "summary": "A brief 2-3 sentence summary of what you know about this brand",
    "factual_accuracy_check": {
        "industry": "What industry is the company in?",
        "description": "How would you describe their business?",
        "confidence_level": "HIGH/MEDIUM/LOW - How confident are you in your knowledge?"
    },
    "brand_sentiment": {
        "overall_tone": "positive/negative/neutral",
        "reputation_indicators": ["list", "of", "indicators"],
        "score": 0-100 (higher is more positive)
    },
    "ai_presence_analysis": {
        "mentioned_in_training_data": true/false,
        "citation_friendly_content": true/false,
        "entity_recognition_quality": "high/medium/low"
    },
    "recommendations": [
        "Specific action item 1",
        "Specific action item 2"
    ],
    "geo_score": 0-100 (overall Generative Engine Optimization score),
    "issues_found": ["list of any issues or concerns"]
}

Provide only valid JSON output, no additional text.
PROMPT;
        
        return $prompt;
    }
    
    /**
     * Call OpenAI API
     * 
     * @param string $api_key API key
     * @param string $prompt Prompt to send
     * @return array|null Response data or null on error
     */
    private function call_openai_api($api_key, $prompt) {
        $settings = $this->core->get_settings();
        $temperature = (float)$settings->get('model_temperature', 0.7);
        
        // Use GPT-4o for best results
        $models = ['gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo'];
        $model = 'gpt-4o'; // Default to newest
        
        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a helpful AI research assistant. Always respond with valid JSON.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => $temperature,
                'max_tokens' => 4096,
            ]),
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    /**
     * Call Anthropic API
     * 
     * @param string $api_key API key
     * @param string $prompt Prompt to send
     * @return array|null Response data or null on error
     */
    private function call_anthropic_api($api_key, $prompt) {
        $settings = $this->core->get_settings();
        $temperature = (float)$settings->get('model_temperature', 0.7);
        
        // Use Claude 3.5 Sonnet for best results
        $model = 'claude-3-5-sonnet-20241022';
        
        $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'headers' => [
                'x-api-key' => $api_key,
                'Content-Type' => 'application/json',
                'anthropic-version' => '2023-06-01',
            ],
            'body' => json_encode([
                'model' => $model,
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => $temperature,
                'max_tokens' => 4096,
            ]),
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    /**
     * Call Google Gemini API
     * 
     * @param string $api_key API key
     * @param string $prompt Prompt to send
     * @return array|null Response data or null on error
     */
    private function call_google_api($api_key, $prompt) {
        $model = 'gemini-1.5-pro';
        
        $response = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . rawurlencode($api_key), [
            'headers' => ['Content-Type' => 'application/json'],
            'body' => json_encode([
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
            ]),
            'timeout' => 30,
        ]);
        
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        
        $body = wp_remote_retrieve_body($response);
        return json_decode($body, true);
    }
    
    /**
     * Parse the AI response into structured data
     * 
     * @param array|null $raw_response Raw API response
     * @return array Parsed audit results
     */
    private function parse_brand_audit_response($raw_response) {
        if (empty($raw_response)) {
            return [
                'success' => false,
                'error' => __('Empty response from AI provider.', 'wp-geo-insights'),
            ];
        }
        
        // Extract text content based on API format
        $text_content = '';
        
        if (isset($raw_response['choices'][0]['message']['content'])) {
            // OpenAI format
            $text_content = $raw_response['choices'][0]['message']['content'];
        } elseif (isset($raw_response['content'][0]['text'])) {
            // Anthropic format
            $text_content = $raw_response['content'][0]['text'];
        } elseif (isset($raw_response['candidates'][0]['content']['parts'][0]['text'])) {
            // Google format
            $text_content = $raw_response['candidates'][0]['content']['parts'][0]['text'];
        }
        
        if (empty($text_content)) {
            return [
                'success' => false,
                'error' => __('Could not extract response content.', 'wp-geo-insights'),
            ];
        }
        
        // Remove markdown code blocks if present
        $text_content = preg_replace('/```json\s*/i', '', $text_content);
        $text_content = preg_replace('/```\s*$/i', '', $text_content);
        
        // Parse JSON
        $data = json_decode($text_content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => __('Failed to parse AI response as JSON: ' . json_last_error_msg(), 'wp-geo-insights'),
                'raw_response' => substr($text_content, 0, 500),
            ];
        }
        
        return [
            'success' => true,
            'data' => $data,
            'summary' => isset($data['summary']) ? $data['summary'] : '',
            'geo_score' => isset($data['geo_score']) ? (int)$data['geo_score'] : 0,
            'sentiment_score' => isset($data['brand_sentiment']['score']) ? (float)$data['brand_sentiment']['score'] : 0,
            'recommendations' => isset($data['recommendations']) ? $data['recommendations'] : [],
            'issues_found' => isset($data['issues_found']) ? $data['issues_found'] : [],
        ];
    }
    
    /**
     * Perform sentiment analysis on page content
     * 
     * @param string $content Content to analyze
     * @return array Sentiment analysis results
     */
    public function analyze_sentiment($content) {
        // Get settings
        $settings = $this->core->get_settings();
        
        // Truncate content if too long (limit token usage)
        $max_length = 5000;
        if (strlen($content) > $max_length) {
            $content = substr($content, 0, $max_length) . '...';
        }
        
        $prompt = <<<PROMPT
Analyze the sentiment and tone of the following text content:

{$content}

Provide a JSON response with:
{
    "sentiment": "positive/negative/neutral",
    "confidence": 0-100,
    "tone_descriptors": ["list", "of", "descriptors"],
    "ai_friendly_score": 0-100 (how well this content would be understood by AI),
    "issues": ["any", "concerns"]
}

Return only valid JSON.
PROMPT;
        
        // Use default provider
        $provider = $settings->get('default_model_provider', 'openai');
        $api_key = $settings->get_api_key($provider);
        
        if (empty($api_key)) {
            return [
                'success' => false,
                'error' => __('No API key configured.', 'wp-geo-insights'),
            ];
        }
        
        try {
            switch ($provider) {
                case 'openai':
                    $result = $this->call_openai_api($api_key, $prompt);
                    break;
                case 'anthropic':
                    $result = $this->call_anthropic_api($api_key, $prompt);
                    break;
                default:
                    return ['success' => false, 'error' => __('Provider not supported for sentiment analysis.', 'wp-geo-insights')];
            }
            
            // Extract and parse response
            if (isset($result['choices'][0]['message']['content'])) {
                $text = $result['choices'][0]['message']['content'];
                $text = preg_replace('/```json\s*/i', '', $text);
                $text = preg_replace('/```\s*$/i', '', $text);
                
                return json_decode($text, true);
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        
        return ['success' => false, 'error' => __('Failed to analyze sentiment.', 'wp-geo-insights')];
    }
    
    /**
     * Compare site with competitor
     * 
     * @param string $competitor_url Competitor website URL
     * @return array Comparison results
     */
    public function compare_with_competitor($competitor_url) {
        // Fetch both sites' content (simplified - would need proper scraping in production)
        $my_site_data = [
            'url' => home_url(),
            'title' => get_bloginfo('name'),
        ];
        
        $competitor_data = [
            'url' => $competitor_url,
            'title' => '', // Would need to fetch
        ];
        
        $prompt = <<<PROMPT
Compare these two websites for Generative Engine Optimization:

My Site: {$my_site_data['url']} ({$my_site_data['title']})
Competitor: {$competitor_data['url']}

Analyze based on:
1. Schema.org usage and quality
2. Content depth and structure
3. Entity recognition potential
4. Citation friendliness

Provide a JSON comparison with scores (0-100) for each site and recommendations.
PROMPT;
        
        // Get API settings
        $settings = $this->core->get_settings();
        $provider = $settings->get('default_model_provider', 'openai');
        $api_key = $settings->get_api_key($provider);
        
        if (empty($api_key)) {
            return [
                'success' => false,
                'error' => __('No API key configured.', 'wp-geo-insights'),
            ];
        }
        
        try {
            switch ($provider) {
                case 'openai':
                    $result = $this->call_openai_api($api_key, $prompt);
                    break;
                default:
                    return ['success' => false, 'error' => __('Provider not supported.', 'wp-geo-insights')];
            }
            
            if (isset($result['choices'][0]['message']['content'])) {
                $text = preg_replace('/```json\s*/i', '', $result['choices'][0]['message']['content']);
                $text = preg_replace('/```\s*$/i', '', $text);
                
                return json_decode($text, true);
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        
        return ['success' => false, 'error' => __('Failed to compare.', 'wp-geo-insights')];
    }
    
    /**
     * Render Research page UI
     */
    public function render_research_page() {
        ?>
        <div class="wrap wpgelo-research-page">
            <h1><?php _e('AI-Powered Brand Research & Audit', 'wp-geo-insights'); ?></h1>
            
            <!-- Brand Audit Section -->
            <div class="wpgelo-research-section">
                <h2><?php _e('Brand Presence Audit', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Analyze how your brand appears in AI training data and knowledge bases.', 'wp-geo-insights'); ?></p>
                
                <form id="brand-audit-form" style="margin-bottom: 20px;">
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Brand/Company Name', 'wp-geo-insights'); ?></th>
                            <td>
                                <input type="text" name="brand_name" value="<?php echo esc_attr(get_bloginfo('name')); ?>" 
 class="large-text" required/>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Website URL (Optional)', 'wp-geo-insights'); ?></th>
                            <td>
                                <input type="url" name="website_url" value="<?php echo esc_attr(home_url()); ?>" 
 class="large-text"/>
                            </td>
                        </tr>
                    </table>
                    
                    <p>
                        <button type="submit" class="button button-primary wpgelo-run-audit-btn">
                            <?php _e('Run Brand Audit', 'wp-geo-insights'); ?>
                        </button>
                        <span class="wpgelo-audit-status" style="margin-left: 10px;"></span>
                    </p>
                </form>
                
                <!-- Results Container -->
                <div id="audit-results-container" style="display: none;">
                    <?php $this->render_audit_results_template(); ?>
                </div>
            </div>
            
            <!-- Sentiment Analysis Section -->
            <div class="wpgelo-research-section">
                <h2><?php _e('Content Sentiment Analysis', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Analyze the sentiment and AI-friendliness of your page content.', 'wp-geo-insights'); ?></p>
                
                <!-- Would include form for entering URL or selecting post -->
            </div>
            
            <!-- Competitor Analysis Section -->
            <div class="wpgelo-research-section">
                <h2><?php _e('Competitor Comparison', 'wp-geo-insights'); ?></h2>
                <p class="description"><?php _e('Compare your GEO score with competitor websites.', 'wp-geo-insights'); ?></p>
                
                <!-- Would include form for entering competitor URL -->
            </div>
            
            <!-- Audit History Section -->
            <?php $this->render_audit_history(); ?>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#brand-audit-form').on('submit', function(e) {
                e.preventDefault();
                
                var form = $(this);
                var btn = $('.wpgelo-run-audit-btn');
                var statusSpan = $('.wpgelo-audit-status');
                
                btn.prop('disabled', true).text('<?php _e('Analyzing...', 'wp-geo-insights'); ?>');
                statusSpan.text('').css('color', '');
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'wpgelo_run_brand_audit',
                        brand_name: form.find('[name="brand_name"]').val(),
                        website_url: form.find('[name="website_url"]').val(),
                        nonce: '<?php echo wp_create_nonce('wpgelo_brand_audit'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            $('#audit-results-container').hide().html(response.data).fadeIn();
                            statusSpan.text('<?php _e('✓ Audit complete!', 'wp-geo-insights'); ?>').css('color', '#00a32a');
                        } else {
                            statusSpan.text(response.data || '<?php _e('Audit failed', 'wp-geo-insights'); ?>').css('color', '#d63638');
                        }
                    },
                    complete: function() {
                        btn.prop('disabled', false).text('<?php _e('Run Brand Audit', 'wp-geo-insights'); ?>');
                    }
                });
            });
        });
        </script>
        
        <style>
        .wpgelo-research-section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        </style>
        <?php
        
        // Handle AJAX brand audit action
        add_action('wp_ajax_wpgelo_run_brand_audit', function() {
            check_ajax_referer('wpgelo_brand_audit', 'nonce');
            
            $brand_name = isset($_POST['brand_name']) ? sanitize_text_field($_POST['brand_name']) : '';
            $website_url = isset($_POST['website_url']) ? esc_url_raw($_POST['website_url']) : null;
            
            if (empty($brand_name)) {
                wp_send_json_error(__('Brand name is required.', 'wp-geo-insights'));
                return;
            }
            
            // Perform audit
            $result = $this->perform_brand_audit($brand_name, $website_url);
            
            if (!isset($result['success']) || !$result['success']) {
                wp_send_json_error($result['error'] ?? __('Audit failed.', 'wp-geo-insights'));
                return;
            }
            
            // Render results HTML
            ob_start();
            $this->render_audit_results_html($result);
            $html = ob_get_clean();
            
            wp_send_json_success($html);
        });
    }
    
    /**
     * Render audit results template (hidden, shown via AJAX)
     */
    private function render_audit_results_template() {
        // This is a placeholder - actual content loaded via AJAX
    }
    
    /**
     * Render audit results HTML
     * 
     * @param array $result Audit result data
     */
    private function render_audit_results_html($result) {
        if (!isset($result['data'])) return;
        
        $data = $result['data'];
        ?>
        <div class="wpgelo-audit-results">
            <!-- Summary -->
            <?php if (isset($data['summary'])): ?>
                <div class="wpgelo-result-section">
                    <h4><?php _e('AI Knowledge Summary', 'wp-geo-insights'); ?></h4>
                    <p><?php echo esc_html($data['summary']); ?></p>
                </div>
            <?php endif; ?>
            
            <!-- GEO Score -->
            <div class="wpgelo-result-section">
                <h4><?php _e('GEO Score:', 'wp-geo-insights'); ?> 
                    <span style="color: <?php echo $result['geo_score'] >= 70 ? '#00a32a' : ($result['geo_score'] >= 50 ? '#ffb900' : '#d63638'); ?>">
                        <?php echo esc_html($result['geo_score']); ?>/100
                    </span>
                </h4>
            </div>
            
            <!-- Sentiment -->
            <?php if (isset($data['brand_sentiment'])): ?>
                <div class="wpgelo-result-section">
                    <h4><?php _e('Brand Sentiment', 'wp-geo-insights'); ?></h4>
                    <p><strong><?php _e('Overall Tone:', 'wp-geo-insights'); ?></strong> 
                        <?php echo esc_html($data['brand_sentiment']['overall_tone'] ?? ''); ?>
                    </p>
                    <p><strong><?php _e('Score:', 'wp-geo-insights'); ?></strong> 
                        <?php echo esc_html($result['sentiment_score']); ?>/100
                    </p>
                </div>
            <?php endif; ?>
            
            <!-- Recommendations -->
            <?php if (!empty($result['recommendations'])): ?>
                <div class="wpgelo-result-section">
                    <h4><?php _e('Recommendations', 'wp-geo-insights'); ?></h4>
                    <ul>
                        <?php foreach ($result['recommendations'] as $rec): ?>
                            <li><?php echo esc_html($rec); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <!-- Issues Found -->
            <?php if (!empty($result['issues_found'])): ?>
                <div class="wpgelo-result-section" style="border-left-color: #d63638;">
                    <h4><?php _e('Issues Identified', 'wp-geo-insights'); ?></h4>
                    <ul>
                        <?php foreach ($result['issues_found'] as $issue): ?>
                            <li><?php echo esc_html($issue); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
        
        <style>
        .wpgelo-result-section { padding: 15px; margin-bottom: 10px; border-left: 4px solid #2271b1; background: #f9fafb; }
        </style>
        <?php
    }
    
    /**
     * Render audit history section
     */
    private function render_audit_history() {
        $db = $this->core->get_db();
        $logs = $db->get_recent_audit_logs(5);
        
        if (empty($logs)) {
            echo '<div class="wpgelo-research-section">';
            echo '<h3>' . __('Audit History', 'wp-geo-insights') . '</h3>';
            echo '<p class="description">' . __('No audits have been run yet.', 'wp-geo-insights') . '</p>';
            echo '</div>';
            return;
        }
        
        echo '<div class="wpgelo-research-section">';
        echo '<h3>' . __('Recent Audits', 'wp-geo-insights') . '</h3>';
        echo '<table class="widefat">';
        echo '<thead><tr><th>Date</th><th>Type</th><th>Provider</th><th>GEO Score</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($logs as $log) {
            echo '<tr>';
            echo '<td>' . esc_html(date('Y-m-d H:i', strtotime($log->audit_date))) . '</td>';
            echo '<td>' . esc_html(ucwords(str_replace('_', ' ', $log->audit_type))) . '</td>';
            echo '<td>' . esc_html(ucfirst($log->provider)) . '</td>';
            echo '<td>' . ($log->geo_score ? esc_html($log->geo_score) . '/100' : '-') . '</td>';
            echo '</tr>';
        }
        
        echo '</tbody></table>';
        echo '</div>';
    }
    
    /**
     * REST API endpoint for brand audit
     * 
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response with audit results
     */
    public function rest_brand_audit($request) {
        $brand_name = $request->get_param('brand_name');
        $website_url = $request->get_param('website_url') ?? null;
        
        if (empty($brand_name)) {
            return new \WP_REST_Response([
                'success' => false,
                'error' => __('Brand name is required.', 'wp-geo-insights'),
            ], 400);
        }
        
        $result = $this->perform_brand_audit($brand_name, $website_url);
        
        return new \WP_REST_Response($result, isset($result['success']) ? 200 : 500);
    }
}
