
/**
 * WP GEO-Insights Admin JavaScript
 * Version: 1.0.0
 */

(function($) {
    'use strict';

    // Namespace
    var WPGEO = {
        
        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.initTooltips();
            this.initProgressBars();
        },

        /**
         * Bind Event Handlers
         */
        bindEvents: function() {
            // Test API connection buttons
            $(document).on('click', '.wpgelo-test-api-btn', this.testApiConnection);
            
            // Reset settings button
            $(document).on('click', '.wpgelo-reset-btn', this.confirmReset);
            
            // Add path buttons
            $(document).on('click', '.wpgelo-add-path-btn', this.addPathField);
            
            // Remove path buttons
            $(document).on('click', '.wpgelo-remove-path-btn', this.removePathField);
            
            // Schema type change
            $(document).on('change', '#wpgelo_schema_type', this.toggleFaqSection);
            
            // Usage policy preset
            $(document).on('change', '#usage-policy-preset', this.applyPolicyPreset);
            
            // Bulk actions
            $(document).on('click', '.wpgelo-bulk-action', this.handleBulkAction);
            
            // Copy to clipboard
            $(document).on('click', '.wpgelo-copy-btn', this.copyToClipboard);
        },

        /**
         * Test API Connection
         */
        testApiConnection: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var provider = $btn.data('provider');
            var $result = $btn.siblings('.wpgelo-test-result');
            
            $btn.prop('disabled', true).text(WPGEOData.i18n.testing || 'Testing...');
            $result.text('').removeClass('success error');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpgelo_test_api',
                    provider: provider,
                    nonce: WPGEOData.nonce || ''
                },
                success: function(response) {
                    if (response.success) {
                        $result.html('<span style="color: #00a32a;">✓ ' + (WPGEOData.i18n.connectionSuccess || 'Connection successful!') + '</span>');
                    } else {
                        $result.html('<span style="color: #d63638;">✗ ' + (response.data || WPGEOData.i18n.connectionFailed || 'Connection failed') + '</span>');
                    }
                },
                error: function() {
                    $result.html('<span style="color: #d63638;">✗ ' + (WPGEOData.i18n.requestError || 'Request error') + '</span>');
                },
                complete: function() {
                    $btn.prop('disabled', false).text(WPGEOData.i18n.testConnection || 'Test API Connection');
                }
            });
        },

        /**
         * Confirm Settings Reset
         */
        confirmReset: function(e) {
            if (!confirm(WPGEOData.i18n.confirmReset || 'Are you sure? This will reset all settings to defaults.')) {
                e.preventDefault();
            }
        },

        /**
         * Add Path Field
         */
        addPathField: function(e) {
            e.preventDefault();
            
            var $section = $(this).closest('.wpgelo-path-section');
            var inputName = $section.find('input[type="text"]').first().attr('name');
            var placeholder = $section.find('input[type="text"]').first().attr('placeholder') || '/path';
            
            var $newField = $('<div style="display: flex; gap: 10px; margin-bottom: 5px;">' +
                '<input type="text" name="' + inputName + '" class="regular-text" placeholder="' + placeholder + '"/>' +
                '<button type="button" class="button button-small wpgelo-remove-path-btn">×</button>' +
                '</div>');
            
            $newField.insertBefore($(this));
        },

        /**
         * Remove Path Field
         */
        removePathField: function(e) {
            e.preventDefault();
            $(this).closest('div').remove();
        },

        /**
         * Toggle FAQ Section
         */
        toggleFaqSection: function() {
            var $faqSection = $('#wpgelo-faq-section');
            if ($(this).val() === 'FAQPage') {
                $faqSection.slideDown();
            } else {
                $faqSection.slideUp();
            }
        },

        /**
         * Apply Policy Preset
         */
        applyPolicyPreset: function() {
            var value = $(this).val();
            if (value && value !== '-- Custom --') {
                $('input[name="wpgelo_usage_policy_custom"]').val(value);
            }
        },

        /**
         * Handle Bulk Action
         */
        handleBulkAction: function(e) {
            e.preventDefault();
            
            var action = $(this).data('action');
            var $btn = $(this);
            
            if (!confirm(WPGEOData.i18n.confirmBulkAction || 'This action may take a while. Continue?')) {
                return;
            }
            
            $btn.prop('disabled', true);
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'wpgelo_bulk_action',
                    bulk_action: action,
                    nonce: WPGEOData.nonce || ''
                },
                success: function(response) {
                    if (response.success) {
                        alert(response.data || WPGEOData.i18n.bulkComplete || 'Bulk action completed');
                        location.reload();
                    } else {
                        alert(response.data || WPGEOData.i18n.bulkFailed || 'Bulk action failed');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false);
                }
            });
        },

        /**
         * Copy to Clipboard
         */
        copyToClipboard: function(e) {
            e.preventDefault();
            
            var $textarea = $('#' + $(this).data('target') || 'llm-txt-content');
            
            if ($textarea.length) {
                $textarea.select();
                document.execCommand('copy');
                
                var originalText = $(this).text();
                $(this).text(WPGEOData.i18n.copied || 'Copied!');
                
                setTimeout(function() {
                    $(this).text(originalText);
                }.bind(this), 2000);
            }
        },

        /**
         * Initialize Tooltips
         */
        initTooltips: function() {
            $('[data-tooltip]').each(function() {
                var $el = $(this);
                var tooltipText = $el.data('tooltip');
                
                $el.on('mouseenter', function() {
                    var $tooltip = $('<div class="wpgelo-tooltip">' + tooltipText + '</div>');
                    $tooltip.css({
                        position: 'absolute',
                        background: '#1d2327',
                        color: '#fff',
                        padding: '8px 12px',
                        borderRadius: '4px',
                        fontSize: '12px',
                        zIndex: 10000,
                        maxWidth: '250px'
                    });
                    
                    $('body').append($tooltip);
                    
                    var offset = $el.offset();
                    $tooltip.css({
                        top: offset.top - $tooltip.outerHeight() - 8,
                        left: offset.left + ($el.outerWidth() / 2) - ($tooltip.outerWidth() / 2)
                    });
                });
                
                $el.on('mouseleave', function() {
                    $('.wpgelo-tooltip').remove();
                });
            });
        },

        /**
         * Initialize Progress Bars
         */
        initProgressBars: function() {
            $('.wpgelo-progress-bar-fill').each(function() {
                var width = $(this).data('width') || 0;
                $(this).css('width', width + '%');
            });
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        WPGEO.init();
    });

    // Expose globally
    window.WPGEO = WPGEO;

})(jQuery);

// Global data object (localized in PHP)
var WPGEOData = WPGEOData || {
    nonce: '',
    i18n: {
        testing: 'Testing...',
        testConnection: 'Test API Connection',
        connectionSuccess: 'Connection successful!',
        connectionFailed: 'Connection failed',
        requestError: 'Request error',
        confirmReset: 'Are you sure? This will reset all settings to defaults.',
        confirmBulkAction: 'This action may take a while. Continue?',
        bulkComplete: 'Bulk action completed',
        bulkFailed: 'Bulk action failed',
        copied: 'Copied!'
    }
};



