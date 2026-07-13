<?php
defined('ABSPATH') or exit;

class AICC_Helpers {
    public static function encrypt($data) {
        if (empty($data)) return '';
        $key = defined('AICC_ENCRYPTION_KEY') ? AICC_ENCRYPTION_KEY : hash('sha256', wp_salt('auth'));
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return '$openssl$' . base64_encode($iv . $encrypted);
    }

    public static function decrypt($data) {
        if (empty($data)) return '';
        if (strpos($data, '$openssl$') !== 0) return $data;
        $key = defined('AICC_ENCRYPTION_KEY') ? AICC_ENCRYPTION_KEY : hash('sha256', wp_salt('auth'));
        $decoded = base64_decode(substr($data, 9));
        $iv = substr($decoded, 0, 16);
        $ciphertext = substr($decoded, 16);
        return openssl_decrypt($ciphertext, 'aes-256-cbc', $key, 0, $iv);
    }

    public static function get_providers_options() {
        $instances = get_option('aicc_ai_instances', array());
        if (!is_array($instances)) $instances = array();
        return $instances;
    }

    public static function save_providers_options($instances) {
        update_option('aicc_ai_instances', $instances);
    }

    public static function get_default_model($provider_id, $instance_id = '') {
        $instances = self::get_providers_options();
        if (!empty($instance_id) && isset($instances[$instance_id])) {
            $instance = $instances[$instance_id];
            if (!empty($instance['default_model'])) return $instance['default_model'];
            $models = !empty($instance['models']) ? $instance['models'] : array();
            foreach ($models as $model_id => $model_data) {
                if (!empty($model_data['enabled']) && !empty($model_data['default'])) return $model_id;
            }
            foreach ($models as $model_id => $model_data) {
                if (!empty($model_data['enabled'])) return $model_id;
            }
        }
        if (!empty($instances)) {
            foreach ($instances as $inst) {
                if ($inst['type'] === $provider_id) {
                    $models = !empty($inst['models']) ? $inst['models'] : array();
                    foreach ($models as $model_id => $model_data) {
                        if (!empty($model_data['enabled']) && !empty($model_data['default'])) return $model_id;
                    }
                    foreach ($models as $model_id => $model_data) {
                        if (!empty($model_data['enabled'])) return $model_id;
                    }
                }
            }
        }
        return '';
    }

    public static function log_usage($provider_id, $model, $prompt_tokens, $response_tokens, $time_ms) {
        $usage = get_option('aicc_usage_stats', array(
            'total_calls' => 0,
            'total_prompt_tokens' => 0,
            'total_response_tokens' => 0,
            'total_time_ms' => 0,
            'by_provider' => array(),
            'daily' => array(),
        ));
        $usage['total_calls']++;
        $usage['total_prompt_tokens'] += $prompt_tokens;
        $usage['total_response_tokens'] += $response_tokens;
        $usage['total_time_ms'] += $time_ms;
        if (!isset($usage['by_provider'][$provider_id])) $usage['by_provider'][$provider_id] = array('calls' => 0, 'tokens' => 0);
        $usage['by_provider'][$provider_id]['calls']++;
        $usage['by_provider'][$provider_id]['tokens'] += $prompt_tokens + $response_tokens;
        $today = date('Y-m-d');
        if (!isset($usage['daily'][$today])) $usage['daily'][$today] = array('calls' => 0, 'tokens' => 0);
        $usage['daily'][$today]['calls']++;
        $usage['daily'][$today]['tokens'] += $prompt_tokens + $response_tokens;
        update_option('aicc_usage_stats', $usage);
    }

    public static function sanitize_html($content) {
        $allowed_tags = wp_kses_allowed_html('post');
        return wp_kses($content, $allowed_tags);
    }
}
