<?php
defined('ABSPATH') or exit;

class AICC_Model_Registry {
    private static $models = array();

    public static function get_models($provider_type) {
        if (empty(self::$models)) {
            self::init();
        }
        return isset(self::$models[$provider_type]) ? self::$models[$provider_type] : array();
    }

    public static function get_all_models() {
        if (empty(self::$models)) {
            self::init();
        }
        return self::$models;
    }

    private static function init() {
        self::$models = array(
            'gemini' => array(
                'gemini-2.0-flash' => array('name' => 'Gemini 2.0 Flash', 'context' => 1000000, 'speed' => 95, 'quality' => 80),
                'gemini-2.0-flash-lite' => array('name' => 'Gemini 2.0 Flash-Lite', 'context' => 1000000, 'speed' => 98, 'quality' => 65),
                'gemini-2.5-pro' => array('name' => 'Gemini 2.5 Pro', 'context' => 1000000, 'speed' => 75, 'quality' => 95),
                'gemini-1.5-pro' => array('name' => 'Gemini 1.5 Pro', 'context' => 2000000, 'speed' => 70, 'quality' => 90),
                'gemini-1.5-flash' => array('name' => 'Gemini 1.5 Flash', 'context' => 1000000, 'speed' => 92, 'quality' => 75),
            ),
            'openai' => array(
                'gpt-4o' => array('name' => 'GPT-4o', 'context' => 128000, 'speed' => 80, 'quality' => 95),
                'gpt-4o-mini' => array('name' => 'GPT-4o Mini', 'context' => 128000, 'speed' => 92, 'quality' => 85),
                'gpt-4-turbo' => array('name' => 'GPT-4 Turbo', 'context' => 128000, 'speed' => 70, 'quality' => 93),
                'gpt-3.5-turbo' => array('name' => 'GPT-3.5 Turbo', 'context' => 16385, 'speed' => 95, 'quality' => 70),
                'o3-mini' => array('name' => 'o3 Mini', 'context' => 200000, 'speed' => 85, 'quality' => 93),
            ),
            'claude' => array(
                'claude-opus-4' => array('name' => 'Claude Opus 4', 'context' => 200000, 'speed' => 65, 'quality' => 97),
                'claude-sonnet-4' => array('name' => 'Claude Sonnet 4', 'context' => 200000, 'speed' => 80, 'quality' => 93),
                'claude-haiku-4' => array('name' => 'Claude Haiku 4', 'context' => 200000, 'speed' => 95, 'quality' => 80),
                'claude-3-5-sonnet' => array('name' => 'Claude 3.5 Sonnet', 'context' => 200000, 'speed' => 82, 'quality' => 94),
                'claude-3-5-haiku' => array('name' => 'Claude 3.5 Haiku', 'context' => 200000, 'speed' => 97, 'quality' => 82),
            ),
            'perplexity' => array(
                'sonar-small' => array('name' => 'Sonar Small', 'context' => 128000, 'speed' => 95, 'quality' => 70),
                'sonar-medium' => array('name' => 'Sonar Medium', 'context' => 128000, 'speed' => 88, 'quality' => 80),
                'sonar-large' => array('name' => 'Sonar Large', 'context' => 128000, 'speed' => 80, 'quality' => 88),
                'sonar-deep-research' => array('name' => 'Sonar Deep Research', 'context' => 128000, 'speed' => 60, 'quality' => 95),
            ),
            'openrouter' => array(
                'auto' => array('name' => 'Auto (best for task)', 'context' => 128000, 'speed' => 80, 'quality' => 85),
            ),
            'custom_openai' => array(
                'custom' => array('name' => 'Custom Model', 'context' => 128000, 'speed' => 80, 'quality' => 80),
            ),
        );
    }

    public static function get_model_name($provider_type, $model_id) {
        $models = self::get_models($provider_type);
        return isset($models[$model_id]['name']) ? $models[$model_id]['name'] : $model_id;
    }

    /**
     * Force refresh models for a provider type (useful for OpenRouter live fetch).
     */
    public static function refresh_models($provider_type) {
        if ($provider_type === 'openrouter') {
            delete_transient('aicc_openrouter_models');
        }
        self::$models = array();
        return self::get_models($provider_type);
    }
}
