# WP GEO-Insights

[![WordPress Version](https://img.shields.io/badge/WordPress-5.8+-21759b.svg)](https://wordpress.org/)
[![PHP Version](https://img.shields.io/badge/PHP-7.4+-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](LICENSE.txt)

![WP GEO-Insights Dashboard](docs/screenshots/WP-GEO-Insights-Dashboard.jpg)

**WP GEO-Insights** is the definitive WordPress plugin for **Generative Engine Optimization (GEO)**. As search evolves from traditional blue links to AI-generated answers (Google SGE, Perplexity, OpenAI Search), your website needs more than traditional SEO. This plugin provides the tools to ensure LLMs can discover, crawl, and accurately cite your content.

## Key Features

-   **llm.txt Manager**: Fully customizable generator for the `llm.txt` standard, providing direct instructions to AI crawlers.
-   **AI Research & Brand Audit**: Use OpenAI, Anthropic, or Google Gemini to analyze how your brand is currently perceived by AI models.
-   **Knowledge Graph Builder**: Extract and manage entities (People, Organizations, Concepts) to help AI understand the semantic relationships in your content.
-   **Semantic Schema Injection**: Automated and manual Schema.org markup optimized specifically for AI entity recognition.
-   **On-Page GEO Optimizer**: Specialized meta boxes for "AI Summaries" and "Semantic Keywords" to increase citation frequency in LLM responses.

## Installation

1. Upload the `wp-geo-insights` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Navigate to **GEO Insights > Settings** to configure your AI API keys.
4. Visit **GEO Insights > llm.txt Manager** to enable your AI crawler directives.

## Technical Standards Supported

- **llm.txt**: Implementation of the proposal for AI-friendly site maps.
- **JSON-LD**: High-fidelity structured data for Knowledge Graph indexing.
- **Schema.org**: Comprehensive support for Organizations, FAQPage, Articles, and more.

## Requirements

- WordPress 5.8 or higher.
- PHP 7.4 or higher.
- (Optional) API Keys for OpenAI, Anthropic, or Google Vertex AI for research features.

---
© 2026 RheinMainTech GmbH. All rights reserved.
