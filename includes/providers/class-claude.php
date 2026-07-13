<?php
defined('ABSPATH') or exit;

class AICC_Claude extends AICC_AI_Provider {
    public function get_id() { return 'claude'; }
    public function get_name() { return __('Anthropic Claude', 'ai-command-center'); }

    public function get_available_models() {
        return AICC_Model_Registry::get_models('claude');
    }

    protected function call_api_completion($prompt, $model, $json_mode, $max_tokens) {
        if (empty($model)) $model = 'claude-sonnet-4';
        $endpoint = 'https://api.anthropic.com/v1/messages';

        $body = array(
            'model' => $model,
            'max_tokens' => $max_tokens,
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
        );

        $result = $this->safe_http_request($endpoint, array(
            'Content-Type' => 'application/json',
            'x-api-key' => $this->api_key,
            'anthropic-version' => '2023-06-01',
        ), $body);

        $text = '';
        $prompt_tokens = 0;
        $completion_tokens = 0;

        if (isset($result['content'][0]['text'])) {
            $text = $result['content'][0]['text'];
        }
        if (isset($result['usage']['input_tokens'])) {
            $prompt_tokens = $result['usage']['input_tokens'];
        }
        if (isset($result['usage']['output_tokens'])) {
            $completion_tokens = $result['usage']['output_tokens'];
        }

        return array(
            'text' => $text,
            'prompt_tokens' => $prompt_tokens,
            'completion_tokens' => $completion_tokens,
        );
    }

    protected function stream_api_completion($prompt, $model, $callback) {
        if (empty($model)) $model = 'claude-sonnet-4';
        $endpoint = 'https://api.anthropic.com/v1/messages';

        $body = array(
            'model' => $model,
            'max_tokens' => 4096,
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'stream' => true,
        );

        $this->safe_http_stream(
            $endpoint,
            array(
                'Content-Type: application/json',
                'x-api-key: ' . $this->api_key,
                'anthropic-version: 2023-06-01',
            ),
            $body,
            function ($chunk) use ($callback) {
                if ($callback) $callback($chunk);
            }
        );
    }

    protected function call_api($endpoint, $args, $method = 'POST') {
        return $this->safe_http_request($endpoint, array(
            'Content-Type' => 'application/json',
            'x-api-key' => $this->api_key,
            'anthropic-version' => '2023-06-01',
        ), $args);
    }
}
