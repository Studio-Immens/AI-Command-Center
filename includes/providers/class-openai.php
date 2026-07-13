<?php
defined('ABSPATH') or exit;

class AICC_OpenAI extends AICC_AI_Provider {
    public function get_id() { return 'openai'; }
    public function get_name() { return __('OpenAI', 'ai-command-center'); }

    public function get_available_models() {
        return AICC_Model_Registry::get_models('openai');
    }

    protected function call_api_completion($prompt, $model, $json_mode, $max_tokens) {
        if (empty($model)) $model = 'gpt-4o-mini';
        $endpoint = 'https://api.openai.com/v1/chat/completions';

        $messages = array(array('role' => 'user', 'content' => $prompt));
        $body = array(
            'model' => $model,
            'messages' => $messages,
            'max_tokens' => $max_tokens,
        );

        if ($json_mode) {
            $body['response_format'] = array('type' => 'json_object');
        }

        $result = $this->safe_http_request($endpoint, array(
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $this->api_key,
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
        if (empty($model)) $model = 'gpt-4o-mini';
        $endpoint = 'https://api.openai.com/v1/chat/completions';

        $body = array(
            'model' => $model,
            'messages' => array(array('role' => 'user', 'content' => $prompt)),
            'max_tokens' => 4096,
            'stream' => true,
        );

        $this->safe_http_stream(
            $endpoint,
            array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->api_key,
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
            'Authorization' => 'Bearer ' . $this->api_key,
        ), $args);
    }
}
