<?php
defined('ABSPATH') or exit;

class AICC_AI_Manager {
    private static $instance = null;
    private $providers = array();
    private $instances = array();

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function register_provider($id, $class_name) {
        $this->providers[$id] = $class_name;
    }

    public function get_provider_class($id) {
        return isset($this->providers[$id]) ? $this->providers[$id] : null;
    }

    public function get_all_provider_types() {
        return $this->providers;
    }

    public function get_instances() {
        if (empty($this->instances)) {
            $saved = AICC_Helpers::get_providers_options();
            foreach ($saved as $key => $data) {
                $class = $this->get_provider_class($data['type']);
                if ($class && class_exists($class)) {
                    $provider = new $class();
                    $provider->set_config($data);
                    $this->instances[$key] = $provider;
                }
            }
        }
        return $this->instances;
    }

    public function get_instance($instance_id) {
        $instances = $this->get_instances();
        return isset($instances[$instance_id]) ? $instances[$instance_id] : null;
    }

    public function get_enabled_instances() {
        $all = $this->get_instances();
        $enabled = array();
        $saved = AICC_Helpers::get_providers_options();
        foreach ($all as $key => $provider) {
            if (!empty($saved[$key]['enabled'])) {
                $enabled[$key] = $provider;
            }
        }
        return $enabled;
    }

    public function get_default_instance() {
        $enabled = $this->get_enabled_instances();
        if (empty($enabled)) return null;
        $default_id = get_option('aicc_default_instance', '');
        if (!empty($default_id) && isset($enabled[$default_id])) {
            return $enabled[$default_id];
        }
        return reset($enabled);
    }

    public function call_ai($prompt, $instance_id = '', $model = '', $json_mode = false, $max_tokens = 2048) {
        if (!empty($instance_id)) {
            $provider = $this->get_instance($instance_id);
        } else {
            $provider = $this->get_default_instance();
        }
        if (!$provider) {
            throw new Exception(__('No AI provider configured. Please add at least one provider in AI Command Center settings.', 'ai-command-center'));
        }
        return $provider->call_ai($prompt, $model, $json_mode, $max_tokens);
    }

    public function stream_ai($prompt, $instance_id = '', $model = '', $callback = null) {
        if (!empty($instance_id)) {
            $provider = $this->get_instance($instance_id);
        } else {
            $provider = $this->get_default_instance();
        }
        if (!$provider) {
            throw new Exception(__('No AI provider configured.', 'ai-command-center'));
        }
        $provider->stream_ai($prompt, $model, $callback);
    }

    public function save_instance($id, $data) {
        $instances = AICC_Helpers::get_providers_options();
        if (!empty($data['api_key']) && strpos($data['api_key'], '$openssl$') !== 0) {
            $data['api_key'] = AICC_Helpers::encrypt($data['api_key']);
        }
        $data['instance_id'] = $id;
        $instances[$id] = $data;
        AICC_Helpers::save_providers_options($instances);
        $this->instances = array();
    }

    public function delete_instance($id) {
        $instances = AICC_Helpers::get_providers_options();
        unset($instances[$id]);
        AICC_Helpers::save_providers_options($instances);
        $this->instances = array();
    }
}
