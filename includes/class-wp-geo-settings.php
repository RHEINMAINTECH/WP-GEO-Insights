
<?php
/**
 * WPGEO Settings Class
 * Handles plugin configuration and API key management.
 */

if (!defined('ABSPATH')) {
    exit;
}

class WPGEO_Settings {
    
    /** @var string Option name for storing settings */
    const OPTION_NAME = 'wpgelo_options';
    
    /** @var array Default settings */
    private $defaults = [
        // General Settings
        'enabled' => true,
        'version' => WPGEO_VERSION,
        
        // llm.txt Settings
        'llm_txt_enabled' => true,
        'llm_txt_allow_all' => true,
        'llm_txt_allowed_paths' => [],
        'llm_txt_denied_paths' => ['/wp-admin', '/xmlrpc.php'],
        'llm_txt_usage_policy' => 'Allowed-For: *',
        
        // API Keys (encrypted)
        'api_openai_key' => '',
        'api_anthropic_key' => '',
        'api_google_key' => '',
        
        // AI Model Settings
        'default_model_provider' => 'openai',
        'model_temperature' => 0.7,
        
        // Schema Settings
        'schema_organization_type' => 'Organization',
        'schema_auto_inject' => true,
        
        // Research Settings
        'research_sentiment_enabled' => false,
        'research_competitor_url' => '',
    ];
    
    /** @var array Current settings */
    private $settings;
    
    /**
     * Constructor - Load settings from database
     */
    public function __construct() {
        $this->load_settings();
    }
    
    /**
     * Load settings from database
     */
    private function load_settings() {
        $this->settings = get_option(self::OPTION_NAME, []);
        
        // Merge with defaults for new options
        $this->settings = wp_parse_args($this->settings, $this->defaults);
    }
    
    /**
     * Set default settings on plugin activation
     */
    public static function set_defaults() {
        add_option(self::OPTION_NAME, [], '', false);
    }
    
    /**
     * Get a setting value
     * 
     * @param string $key Setting key
     * @param mixed $default Default value if not set
     * @return mixed Setting value or default
     */
    public function get($key, $default = null) {
        return isset($this->settings[$key]) ? $this->settings[$key] : $default;
    }
    
    /**
     * Set a setting value
     * 
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @return bool Success status
     */
    public function set($key, $value) {
        $this->settings[$key] = $value;
        return update_option(self::OPTION_NAME, $this->settings);
    }
    
    /**
     * Get all settings
     * 
     * @return array All settings
     */
    public function get_all() {
        return $this->settings;
    }
    
    /**
     * Set multiple settings at once
     * 
     * @param array $values Associative array of setting key => value pairs
     * @return bool Success status
     */
    public function set_multiple($values) {
        if (empty($values)) {
            return false;
        }
        
        foreach ($values as $key => $value) {
            $this->settings[$key] = $value;
        }
        
        return update_option(self::OPTION_NAME, $this->settings);
    }
    
    /**
     * Encrypt an API key before storage
     * 
     * @param string $key The API key to encrypt
     * @return string Encrypted key or original if encryption fails
     */
    public function encrypt_api_key($key) {
        if (empty($key)) {
            return '';
        }
        
        // Use WP_HASH_SALT as encryption key fallback
        $secret = defined('WP_HASH_SALT') ? WP_HASH_SALT : get_site_url();
        $iv_length = 16;
        $iv = openssl_random_pseudo_bytes($iv_length);
        
        $encrypted = openssl_encrypt(
            $key,
            'AES-256-CBC',
            hash('sha256', $secret),
            OPENSSL_RAW_DATA,
            $iv
        );
        
        if ($encrypted === false) {
            // Fallback to base64 encoding if encryption fails
            return base64_encode($key);
        }
        
        // Prepend IV to encrypted data for decryption later
        return base64_encode($iv . $encrypted);
    }
    
    /**
     * Decrypt an API key from storage
     * 
     * @param string $encrypted_key The encrypted API key
     * @return string Decrypted key or original if decryption fails
     */
    public function decrypt_api_key($encrypted_key) {
        if (empty($encrypted_key)) {
            return '';
        }
        
        try {
            // Decode base64 first
            $data = base64_decode($encrypted_key);
            
            // Extract IV and encrypted data
            $iv_length = 16;
            $iv = substr($data, 0, $iv_length);
            $encrypted_data = substr($data, $iv_length);
            
            // Use WP_HASH_SALT as encryption key fallback
            $secret = defined('WP_HASH_SALT') ? WP_HASH_SALT : get_site_url();
            
            $decrypted = openssl_decrypt(
                $encrypted_data,
                'AES-256-CBC',
                hash('sha256', $secret),
                OPENSSL_RAW_DATA,
                $iv
            );
            
            if ($decrypted !== false) {
                return $decrypted;
            }
        } catch (Exception $e) {
            // Ignore decryption errors
        }
        
        // Fallback: try base64 decode
        $decoded = base64_decode($encrypted_key);
        return ($decoded !== false) ? $decoded : $encrypted_key;
    }
    
    /**
     * Get an API key (decrypted)
     * 
     * @param string $provider Provider name (openai, anthropic, google)
     * @return string Decrypted API key or empty string
     */
    public function get_api_key($provider) {
        $key_name = 'api_' . $provider . '_key';
        return $this->decrypt_api_key($this->get($key_name, ''));
    }
    
    /**
     * Set an API key (encrypted before storage)
     * 
     * @param string $provider Provider name (openai, anthropic, google)
     * @param string $key The API key to store
     * @return bool Success status
     */
    public function set_api_key($provider, $key) {
        $key_name = 'api_' . $provider . '_key';
        
        if (empty(trim($key))) {
            return $this->set($key_name, '');
        }
        
        // Encrypt before storage
        $encrypted_key = $this->encrypt_api_key($key);
        return $this->set($key_name, $encrypted_key);
    }
    
    /**
     * Check if any API key is configured
     * 
     * @return bool True if at least one API key is set
     */
    public function has_api_key_configured() {
        $providers = ['openai', 'anthropic', 'google'];
        
        foreach ($providers as $provider) {
            $key = $this->get_api_key($provider);
            if (!empty($key)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get available AI model providers
     * 
     * @return array Array of provider configurations
     */
    public function get_model_providers() {
        return [
            'openai' => [
                'name' => __('OpenAI', 'wp-geo-insights'),
                'logo_url' => WPGEO_PLUGIN_URL . 'assets/images/openai.png',
                'models' => ['gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo'],
            ],
            'anthropic' => [
                'name' => __('Anthropic (Claude)', 'wp-geo-insights'),
                'logo_url' => WPGEO_PLUGIN_URL . 'assets/images/anthropic.png',
                'models' => ['claude-3-5-sonnet', 'claude-3-opus', 'claude-3-haiku'],
            ],
            'google' => [
                'name' => __('Google (Gemini)', 'wp-geo-insights'),
                'logo_url' => WPGEO_PLUGIN_URL . 'assets/images/google.png',
                'models' => ['gemini-1.5-pro', 'gemini-1.0-pro'],
            ],
        ];
    }
    
    /**
     * Render settings page UI
     */
    public function render_settings_page() {
        $providers = $this->get_model_providers();
        ?>
        <div class="wrap wpgelo-settings-page">
            <h1><?php _e('WP GEO-Insights Settings', 'wp-geo-insights'); ?></h1>
            
            <form method="post" action="options.php">
                <?php settings_fields(self::OPTION_NAME); ?>
                
                <!-- API Keys Section -->
                <div class="wpgelo-settings-section">
                    <h2><?php _e('AI Model Configuration', 'wp-geo-insights'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Default Provider', 'wp-geo-insights'); ?></th>
                            <td>
                                <select name="<?php echo self::OPTION_NAME; ?>[default_model_provider]" class="regular-text">
                                    <?php foreach ($providers as $provider_key => $provider_data): ?>
                                        <option value="<?php echo esc_attr($provider_key); ?>" <?php selected($this->get('default_model_provider'), $provider_key); ?>>
                                            <?php echo esc_html($provider_data['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row"><?php _e('Temperature', 'wp-geo-insights'); ?></th>
                            <td>
                                <input type="number" name="<?php echo self::OPTION_NAME; ?>[model_temperature]" 
 value="<?php echo esc_attr($this->get('model_temperature')); ?>" 
 min="0" max="1" step="0.1" class="small-text"/>
                                <span class="description"><?php _e('Controls randomness (0 = precise, 1 = creative)', 'wp-geo-insights'); ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- API Key Configuration -->
                <div class="wpgelo-settings-section">
                    <h2><?php _e('API Keys', 'wp-geo-insights'); ?></h2>
                    <p class="description"><?php _e('Enter your API keys for each provider. Keys are encrypted before storage.', 'wp-geo-insights'); ?></p>
                    
                    <?php foreach ($providers as $provider_key => $provider_data): ?>
                        <div class="wpgelo-provider-card">
                            <h3><?php echo esc_html($provider_data['name']); ?></h3>
                            
                            <table class="form-table">
                                <tr>
                                    <th scope="row"><?php _e('API Key', 'wp-geo-insights'); ?></th>
                                    <td>
                                        <?php 
                                        $current_key = $this->get_api_key($provider_key);
                                        ?>
                                        <input type="password" name="<?php echo self::OPTION_NAME; ?>[api_<?php echo esc_attr($provider_key); ?>_key]" value="" class="regular-text" placeholder="sk-..."/>
                                        <span class="description">
                                            <?php if (!empty($current_key)): ?>
                                                <span style="color: #00a32a;"><?php _e('✓ Configured', 'wp-geo-insights'); ?></span>
                                            <?php else: ?>
                                                <?php _e('Not configured', 'wp-geo-insights'); ?>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                </tr>
                                <tr>
 <th scope="row"><?php _e('Test Connection', 'wp-geo-insights'); ?></th>
 <td>
 <button type="button" class="button wpgelo-test-api-btn" 
 data-provider="<?php echo esc_attr($provider_key); ?>">
 <?php _e('Test API Connection', 'wp-geo-insights'); ?>
 </button>
 <span class="wpgelo-test-result" style="margin-left: 10px;"></span>
 </td>
                                </tr>
                            </table>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- llm.txt Settings -->
                <div class="wpgelo-settings-section">
                    <h2><?php _e('llm.txt Configuration', 'wp-geo-insights'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Enable llm.txt', 'wp-geo-insights'); ?></th>
                            <td>
                                <label>
 <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[llm_txt_enabled]" 
 value="1" <?php checked($this->get('llm_txt_enabled'), true); ?>/>
 <?php _e('Generate llm.txt for AI crawlers', 'wp-geo-insights'); ?>
                                </label>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row"><?php _e('Default Policy', 'wp-geo-insights'); ?></th>
                            <td>
                                <select name="<?php echo self::OPTION_NAME; ?>[llm_txt_allow_all]" class="regular-text">
 <option value="1" <?php selected($this->get('llm_txt_allow_all'), true); ?>>
 <?php _e('Allow All AI Crawlers', 'wp-geo-insights'); ?>
 </option>
 <option value="0" <?php selected(!$this->get('llm_txt_allow_all')); ?>>
 <?php _e('Restrict Access (Configure Paths)', 'wp-geo-insights'); ?>
 </option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row"><?php _e('Usage Policy Header', 'wp-geo-insights'); ?></th>
                            <td>
                                <input type="text" name="<?php echo self::OPTION_NAME; ?>[llm_txt_usage_policy]" 
 value="<?php echo esc_attr($this->get('llm_txt_usage_policy')); ?>" 
 class="large-text"/>
                                <span class="description"><?php _e('Example: "Allowed-For: Analysis only" or "Usage-For: Training"', 'wp-geo-insights'); ?></span>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Schema Settings -->
                <div class="wpgelo-settings-section">
                    <h2><?php _e('Schema.org Configuration', 'wp-geo-insights'); ?></h2>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Auto-inject Schema Markup', 'wp-geo-insights'); ?></th>
                            <td>
                                <label>
 <input type="checkbox" name="<?php echo self::OPTION_NAME; ?>[schema_auto_inject]" 
 value="1" <?php checked($this->get('schema_auto_inject'), true); ?>/>
 <?php _e('Automatically add Organization schema to all pages', 'wp-geo-insights'); ?>
                                </label>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row"><?php _e('Organization Schema Type', 'wp-geo-insights'); ?></th>
                            <td>
                                <select name="<?php echo self::OPTION_NAME; ?>[schema_organization_type]" class="regular-text">
 <?php 
 $org_types = [
 'Organization' => __('Generic Organization', 'wp-geo-insights'),
 'Company' => __('Company', 'wp-geo-insights'),
 'LocalBusiness' => __('Local Business', 'wp-geo-insights'),
 'ProfessionalService' => __('Professional Service', 'wp-geo-insights'),
 ]; 
 ?>
 <?php foreach ($org_types as $type_key => $type_label): ?>
 <option value="<?php echo esc_attr($type_key); ?>" 
 <?php selected($this->get('schema_organization_type'), $type_key); ?>>
 <?php echo esc_html($type_label); ?>
 </option>
 <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>
                
                <!-- Submit Button -->
                <p class="submit">
                    <input type="hidden" name="wpgelo_save_settings" value="1"/>
                    <?php submit_button(__('Save GEO Settings', 'wp-geo-insights')); ?>
                    
                    <button type="button" class="button button-secondary wpgelo-reset-btn" style="margin-left: 10px;">
                        <?php _e('Reset to Defaults', 'wp-geo-insights'); ?>
                    </button>
                </p>
            </form>
        </div>
        
        <style>
        .wpgelo-settings-section { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
        .wpgelo-provider-card { border: 1px solid #e0e0e0; padding: 15px; border-radius: 6px; margin-bottom: 15px; }
        .wpgelo-test-result { font-weight: bold; }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Test API connection button handler
            $('.wpgelo-test-api-btn').on('click', function() {
                var provider = $(this).data('provider');
                var resultSpan = $(this).siblings('.wpgelo-test-result');
                
                $(this).prop('disabled', true).text('<?php _e('Testing...', 'wp-geo-insights'); ?>');
                resultSpan.text('').css('color', '');
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'wpgelo_test_api',
                        provider: provider,
                        nonce: '<?php echo wp_create_nonce('wpgelo_test_api'); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            resultSpan.text('<?php _e('✓ Connection successful!', 'wp-geo-insights'); ?>').css('color', '#00a32a');
                        } else {
                            resultSpan.text(response.data || '<?php _e('Connection failed', 'wp-geo-insights'); ?>').css('color', '#d63638');
                        }
                    },
                    complete: function() {
                        $('.wpgelo-test-api-btn[data-provider="' + provider + '"]').prop('disabled', false).text('<?php _e('Test API Connection', 'wp-geo-insights'); ?>');
                    }
                });
            });
            
            // Reset button handler
            $('.wpgelo-reset-btn').on('click', function() {
                if (confirm('<?php _e('Are you sure? This will reset all settings to defaults.', 'wp-geo-insights'); ?>')) {
                    location.href = '<?php echo admin_url('admin.php?page=wpgelo-settings&wpgelo_reset=1'); ?>';
                }
            });
        });
        </script>
        <?php
        
        // Handle AJAX test API action
        add_action('wp_ajax_wpgelo_test_api', function() {
            check_ajax_referer('wpgelo_test_api', 'nonce');
            
            $provider = isset($_POST['provider']) ? sanitize_text_field($_POST['provider']) : '';
            
            if (empty($provider) || !in_array($provider, ['openai', 'anthropic', 'google'])) {
                wp_send_json_error(__('Invalid provider specified.', 'wp-geo-insights'));
                return;
            }
            
            // Test API connection by making a simple request
            $api_key = $this->get_api_key($provider);
            
            if (empty($api_key)) {
                wp_send_json_error(__('No API key configured for this provider.', 'wp-geo-insights'));
                return;
            }
            
            // Simple test: send a minimal request to verify connectivity
            $test_response = $this->test_api_connection($provider, $api_key);
            
            if ($test_response['success']) {
                wp_send_json_success(__('API connection verified.', 'wp-geo-insights'));
            } else {
                wp_send_json_error($test_response['message'] ?? __('Connection test failed.', 'wp-geo-insights'));
            }
        });
    }
    
    /**
     * Test API connection for a provider
     * 
     * @param string $provider Provider name
     * @param string $api_key API key
     * @return array Result with success status and message
     */
    private function test_api_connection($provider, $api_key) {
        try {
            switch ($provider) {
                case 'openai':
                    // OpenAI test: simple completion request
                    $response = wp_remote_post('https://api.openai.com/v1/completions', [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $api_key,
                            'Content-Type' => 'application/json',
                        ],
                        'body' => json_encode([
                            'model' => 'gpt-3.5-turbo-instruct',
                            'prompt' => 'Hello',
                            'max_tokens' => 5,
                        ]),
                        'timeout' => 10,
                    ]);
                    
                    if (is_wp_error($response)) {
                        return ['success' => false, 'message' => $response->get_error_message()];
                    }
                    
                    $code = wp_remote_retrieve_response_code($response);
                    if ($code === 200) {
                        return ['success' => true];
                    } elseif ($code === 401) {
                        return ['success' => false, 'message' => __('Invalid API key.', 'wp-geo-insights')];
                    }
                    break;
                    
                case 'anthropic':
                    // Anthropic test: simple message request
                    $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
                        'headers' => [
                            'x-api-key' => $api_key,
                            'Content-Type' => 'application/json',
                            'anthropic-version' => '2023-06-01',
                        ],
                        'body' => json_encode([
                            'model' => 'claude-3-haiku-20240307',
                            'messages' => [['role' => 'user', 'content' => 'Hello']],
                            'max_tokens' => 10,
                        ]),
                        'timeout' => 10,
                    ]);
                    
                    if (is_wp_error($response)) {
                        return ['success' => false, 'message' => $response->get_error_message()];
                    }
                    
                    $code = wp_remote_retrieve_response_code($response);
                    if ($code === 200) {
                        return ['success' => true];
                    } elseif ($code === 401) {
                        return ['success' => false, 'message' => __('Invalid API key.', 'wp-geo-insights')];
                    }
                    break;
                    
                case 'google':
                    // Google test: simple gemini request
                    $response = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key=' . rawurlencode($api_key), [
                        'headers' => ['Content-Type' => 'application/json'],
                        'body' => json_encode([
                            'contents' => [['parts' => [['text' => 'Hello']]]],
                        ]),
                        'timeout' => 10,
                    ]);
                    
                    if (is_wp_error($response)) {
                        return ['success' => false, 'message' => $response->get_error_message()];
                    }
                    
                    $code = wp_remote_retrieve_response_code($response);
                    if ($code === 200) {
                        return ['success' => true];
                    } elseif ($code === 401 || $code === 403) {
                        return ['success' => false, 'message' => __('Invalid API key.', 'wp-geo-insights')];
                    }
                    break;
            }
            
            return ['success' => false, 'message' => __('Unknown provider.', 'wp-geo-insights')];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}



