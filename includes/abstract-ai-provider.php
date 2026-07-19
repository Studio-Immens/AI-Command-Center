<?php
defined('ABSPATH') or exit;

abstract class AICC_AI_Provider {
    protected $api_key = '';
    protected $config = array();
    protected $instance_id = '';

    abstract public function get_id();
    abstract public function get_name();
    abstract public function get_available_models();
    abstract protected function call_api($endpoint, $args, $method = 'POST');

    /**
     * Returns capabilities supported by this provider.
     * Override in concrete provider if needed.
     */
    public function get_capabilities() {
        return array(
            'streaming'       => true,
            'json_mode'       => true,
            'custom_endpoint' => false,
        );
    }

    /**
     * Lightweight connection test.
     * Override in concrete provider for a provider-specific test.
     */
    public function test_connection() {
        $models = $this->get_available_models();
        if (!empty($models)) {
            return array('success' => true, 'message' => sprintf(__('Connection successful (%d models available).', 'ai-command-center'), count($models)));
        }
        throw new Exception(__('No models returned by the provider.', 'ai-command-center'));
    }

    public function set_config($config) {
        $this->config = $config;
        if (!empty($config['api_key'])) {
            $this->api_key = AICC_Helpers::decrypt($config['api_key']);
        }
        if (!empty($config['instance_id'])) {
            $this->instance_id = $config['instance_id'];
        }
    }

    public function set_api_key($key) {
        $this->api_key = $key;
    }

    public function get_instance_id() {
        return $this->instance_id;
    }

    public function call_ai($prompt, $model = '', $json_mode = false, $max_tokens = 2048) {
        $start = microtime(true);
        $response = $this->call_api_completion($prompt, $model, $json_mode, $max_tokens);
        $time_ms = (microtime(true) - $start) * 1000;
        AICC_Helpers::log_usage(
            $this->get_id(),
            $model,
            $response['prompt_tokens'] ?? 0,
            $response['completion_tokens'] ?? 0,
            $time_ms
        );
        return $response;
    }

    abstract protected function call_api_completion($prompt, $model, $json_mode, $max_tokens);

    public function stream_ai($prompt, $model = '', $callback = null) {
        $this->stream_api_completion($prompt, $model, $callback);
    }

    abstract protected function stream_api_completion($prompt, $model, $callback);

    protected function build_system_prompt($type, $tone = '', $context = '') {
        $tone_map = array(
            'professional' => __('Write in a professional, authoritative tone.', 'ai-command-center'),
            'conversational' => __('Write in a friendly, conversational tone.', 'ai-command-center'),
            'formal' => __('Write in a formal, academic tone.', 'ai-command-center'),
            'informal' => __('Write in a casual, informal tone.', 'ai-command-center'),
            'persuasive' => __('Write in a persuasive, compelling tone.', 'ai-command-center'),
            'informative' => __('Write in an informative, educational tone.', 'ai-command-center'),
        );
        $tone_instruction = isset($tone_map[$tone]) ? $tone_map[$tone] : __('Write in a clear, engaging tone.', 'ai-command-center');

        $prompts = array(
            'article' => sprintf(
                __('You are a professional WordPress content writer. %s Generate a well-structured article with proper HTML formatting. Use h2, h3, p, ul, ol tags. Include an engaging title as an h1 tag at the top.', 'ai-command-center'),
                $tone_instruction
            ),
            'page' => sprintf(
                __('You are a professional WordPress content creator. %s Generate well-structured page content with proper HTML.', 'ai-command-center'),
                $tone_instruction
            ),
            'social' => __('You are a social media content creator. Generate engaging social media posts.', 'ai-command-center'),
            'analysis' => __('You are a content analyst. Provide detailed analysis and insights.', 'ai-command-center'),
        );

        $system = isset($prompts[$type]) ? $prompts[$type] : $prompts['article'];
        if (!empty($context)) {
            $system .= "\n\n" . sprintf(__('Context information: %s', 'ai-command-center'), $context);
        }
        return $system;
    }

    public function generate_content($type, $user_prompt, $tone = '', $context = '', $model = '', $max_tokens = 2048) {
        $system = $this->build_system_prompt($type, $tone, $context);
        $full_prompt = $system . "\n\n" . $user_prompt;
        return $this->call_ai($full_prompt, $model, false, $max_tokens);
    }

    protected function safe_http_request($url, $headers, $body, $timeout = 60) {
        $args = array(
            'headers' => $headers,
            'body' => is_string($body) ? $body : wp_json_encode($body),
            'timeout' => $timeout,
            'httpversion' => '1.1',
            'sslverify' => true,
            'redirection' => 0,
        );
        if (is_array($body) || is_object($body)) {
            $args['data_format'] = 'body';
        }
        $response = wp_remote_post($url, $args);
        if (is_wp_error($response)) {
            throw new Exception($response->get_error_message());
        }
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        if ($code < 200 || $code >= 300) {
            throw new Exception(sprintf(__('API error (HTTP %d): %s', 'ai-command-center'), $code, $body));
        }
        return json_decode($body, true);
    }

    protected function safe_http_stream($url, $headers, $body, $callback, $timeout = 120) {
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => is_string($body) ? $body : wp_json_encode($body),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_SSL_VERIFYPEER => true,
        ));
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) use ($callback) {
            if ($callback) $callback($data);
            return strlen($data);
        });
        curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($error) {
            throw new Exception(sprintf(__('Stream error: %s', 'ai-command-center'), $error));
        }
    }
}
