<?php
defined('ABSPATH') or exit;

class AICC_Gemini extends AICC_AI_Provider {
    public function get_id() { return 'gemini'; }
    public function get_name() { return __('Google Gemini', 'ai-command-center'); }

    public function get_available_models() {
        return AICC_Model_Registry::get_models('gemini');
    }

    protected function call_api_completion($prompt, $model, $json_mode, $max_tokens) {
        if (empty($model)) $model = 'gemini-2.0-flash';
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$this->api_key}";

        $parts = array(array('text' => $prompt));
        $body = array('contents' => array(array('parts' => $parts)));

        if ($json_mode) {
            $body['generationConfig'] = array(
                'responseMimeType' => 'application/json',
                'maxOutputTokens' => $max_tokens,
            );
        } else {
            $body['generationConfig'] = array('maxOutputTokens' => $max_tokens);
        }

        $result = $this->safe_http_request($endpoint, array('Content-Type' => 'application/json'), $body);
        $text = '';
        $prompt_tokens = 0;
        $completion_tokens = 0;

        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $text = $result['candidates'][0]['content']['parts'][0]['text'];
        }
        if (isset($result['usageMetadata']['promptTokenCount'])) {
            $prompt_tokens = $result['usageMetadata']['promptTokenCount'];
        }
        if (isset($result['usageMetadata']['candidatesTokenCount'])) {
            $completion_tokens = $result['usageMetadata']['candidatesTokenCount'];
        }

        return array(
            'text' => $text,
            'prompt_tokens' => $prompt_tokens,
            'completion_tokens' => $completion_tokens,
        );
    }

    protected function stream_api_completion($prompt, $model, $callback) {
        if (empty($model)) $model = 'gemini-2.0-flash';
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:streamGenerateContent?alt=sse&key={$this->api_key}";

        $body = array(
            'contents' => array(array('parts' => array(array('text' => $prompt)))),
            'generationConfig' => array('maxOutputTokens' => 4096),
        );

        $this->safe_http_stream(
            $endpoint,
            array('Content-Type: application/json'),
            $body,
            function ($chunk) use ($callback) {
                if ($callback) $callback($chunk);
            }
        );
    }

    protected function call_api($endpoint, $args, $method = 'POST') {
        return $this->safe_http_request($endpoint, array('Content-Type' => 'application/json'), $args);
    }
}
