<?php
defined('ABSPATH') or exit;

class AICC_AI_Assistant {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function handle_chat_request() {
        check_ajax_referer('aicc_ajax_nonce', 'nonce');

        $message = sanitize_textarea_field($_POST['message']);
        $history = isset($_POST['history']) ? json_decode(stripslashes($_POST['history']), true) : array();
        $instance_id = sanitize_text_field($_POST['instance_id']);
        $model = sanitize_text_field($_POST['model']);
        $stream = !empty($_POST['stream']);

        if (empty($message)) {
            wp_send_json_error(array('message' => __('Message is required.', 'ai-command-center')));
        }

        try {
            $manager = AICC_AI_Manager::get_instance();
            if (!empty($instance_id)) {
                $provider = $manager->get_provider($instance_id);
            } else {
                $provider = $manager->get_default_instance();
            }
            if (!$provider) {
                wp_send_json_error(array('message' => __('No AI provider configured. Configure one in AI Command Center > AI Providers.', 'ai-command-center')));
            }

            $system_prompt = __('You are an AI assistant integrated into a WordPress site. Help the user with content creation, WordPress questions, and general tasks. Be concise and helpful.', 'ai-command-center');

            $messages = array(array('role' => 'system', 'content' => $system_prompt));
            foreach ($history as $msg) {
                if (!empty($msg['role']) && !empty($msg['content'])) {
                    $messages[] = array('role' => $msg['role'], 'content' => $msg['content']);
                }
            }
            $messages[] = array('role' => 'user', 'content' => $message);

            $full_prompt = '';
            foreach ($messages as $msg) {
                $full_prompt .= $msg['role'] . ': ' . $msg['content'] . "\n";
            }
            $full_prompt .= 'assistant: ';

            if ($stream) {
                header('Content-Type: text/event-stream');
                header('Cache-Control: no-cache');
                header('X-Accel-Buffering: no');

                $provider->stream_ai($full_prompt, $model, function ($chunk) {
                    echo "data: " . wp_json_encode(array('chunk' => $chunk)) . "\n\n";
                    ob_flush();
                    flush();
                });

                echo "data: " . wp_json_encode(array('done' => true)) . "\n\n";
                ob_flush();
                flush();
                exit;
            }

            $response = $manager->call_ai($full_prompt, $instance_id, $model);
            wp_send_json_success(array('response' => $response['text']));
        } catch (Exception $e) {
            if ($stream) {
                echo "data: " . wp_json_encode(array('error' => $e->getMessage())) . "\n\n";
                ob_flush();
                flush();
                exit;
            }
            wp_send_json_error(array('message' => $e->getMessage()));
        }
    }

    public function handle_stream_request() {
        $this->handle_chat_request();
    }
}
