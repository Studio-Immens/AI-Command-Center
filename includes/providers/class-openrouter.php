<?php
defined('ABSPATH') or exit;

class AICC_OpenRouter extends AICC_AI_Provider {
    public function get_id() { return 'openrouter'; }
    public function get_name() { return __('OpenRouter', 'ai-command-center'); }

    public function get_available_models() {
        $cached = get_transient('aicc_openrouter_models');
        if ($cached) return $cached;

        $models = AICC_Model_Registry::get_models('openrouter');
        try {
            $result = $this->safe_http_request(
                'https://openrouter.ai/api/v1/models',
                array('Authorization' => 'Bearer ' . $this->api_key),
                array(),
                'GET'
            );
            if (!empty($result['data'])) {
                $models = array();
                foreach ($result['data'] as $m) {
                    $id = sanitize_text_field($m['id']);
                    $models[$id] = array(
                        'name' => isset($m['name']) ? sanitize_text_field($m['name']) : $id,
                        'context' => isset($m['context_length']) ? intval($m['context_length']) : 128000,
                        'speed' => 80,
                        'quality' => 80,
                    );
                }
                set_transient('aicc_openrouter_models', $models, HOUR_IN_SECONDS);
            }
        } catch (Exception $e) {
            $models = AICC_Model_Registry::get_models('openrouter');
        }

        return $models;
    }

    protected function call_api_completion($prompt, $model, $json_mode, $max_tokens) {
        if (empty($model)) $model = 'auto';
        $endpoint = 'https://openrouter.ai/api/v1/chat/completions';

        $messages = array(array('role' => 'user', 'content' => $prompt));
        $body = array(
            'model' => $model === 'auto' ? null : $model,
            'messages' => $messages,
            'max_tokens' => $max_tokens,
        );
        if ($model === 'auto') unset($body['model']);

        $result = $this->safe_http_request($endpoint, array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->api_key,
            'HTTP-Referer' => get_site_url(),
        ), $body);

        $text = '';
        $prompt_tokens = 0;
        $completion_tokens = 0;

        if (isset($result['choices'][0]['message']['content'])) {
            $text = $result['choices'][0]['message']['content'];
        }
        if (isset($result['usage']['prompt_tokens'])) {
            $prompt_tokens = $result['usage']['prompt_tokens'];
        }
        if (isset($result['usage']['completion_tokens'])) {
            $completion_tokens = $result['usage']['completion_tokens'];
        }

        return array(
            'text' => $text,
            'prompt_tokens' => $prompt_tokens,
            'completion_tokens' => $completion_tokens,
        );
    }

    protected function stream_api_completion($prompt, $model, $callback) {
        if (empty($model)) $model = 'auto';
        $endpoint = 'https://openrouter.ai/api/v1/chat/completions';

        $body = array(
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => 4096,
            'stream' => true,
        );
        if ($model !== 'auto') $body['model'] = $model;

        $this->safe_http_stream(
            $endpoint,
            array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->api_key,
                'HTTP-Referer: ' . get_site_url(),
            ),
            $body,
            function ($chunk) use ($callback) {
                if ($callback) $callback($chunk);
            }
        );
    }

    protected function call_api($endpoint, $args, $method = 'POST') {
        $headers = array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->api_key,
            'HTTP-Referer' => get_site_url(),
        );
        if ($method === 'GET') {
            $response = wp_remote_get($endpoint, array('headers' => $headers, 'timeout' => 30));
        } else {
            $response = wp_remote_post($endpoint, array('headers' => $headers, 'body' => wp_json_encode($args), 'timeout' => 60));
        }
        if (is_wp_error($response)) throw new Exception($response->get_error_message());
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        if ($code < 200 || $code >= 300) throw new Exception(sprintf(__('API error (HTTP %d)', 'ai-command-center'), $code));
        return json_decode($body, true);
    }
}
