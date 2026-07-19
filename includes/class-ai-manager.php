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

    /**
     * Register a provider type, with filter for extensibility.
     */
    public function register_provider($id, $class_name) {
        $this->providers[$id] = $class_name;
    }

    public function get_provider_class($id) {
        return isset($this->providers[$id]) ? $this->providers[$id] : null;
    }

    /**
     * Get all registered provider types.
     * (Providers are already extensible via the aicc_register_providers filter at registration time.)
     */
    public function get_all_provider_types() {
        return $this->providers;
    }

    public function get_instances() {
        if (empty($this->instances)) {
            $saved = AICC_Helpers::get_providers_options();
            // Remove and persist cleanup of entries with empty keys (legacy)
            $dirty = false;
            foreach ($saved as $key => $data) {
                if (empty($key) || empty($data['type'])) {
                    unset($saved[$key]);
                    $dirty = true;
                }
            }
            if ($dirty) {
                AICC_Helpers::save_providers_options($saved);
            }
            $order = get_option('aicc_provider_order', array());
            $saved = $this->apply_order($saved, $order);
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

    public function get_provider($instance_id) {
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

    /**
     * Call AI with optional fallback chain.
     * If $strict is false and the primary provider fails, tries the next enabled provider in order.
     */
    public function call_ai($prompt, $instance_id = '', $model = '', $json_mode = false, $max_tokens = 2048, $strict = false) {
        $provider = $this->resolve_provider($instance_id);
        if (!$provider) {
            throw new Exception(__('No AI provider configured. Please add at least one provider in AI Command Center settings.', 'ai-command-center'));
        }
        try {
            return $provider->call_ai($prompt, $model, $json_mode, $max_tokens);
        } catch (Exception $e) {
            if ($strict) throw $e;
            $fallback = $this->get_fallback_provider($provider->get_instance_id());
            if ($fallback) {
                return $fallback->call_ai($prompt, $model, $json_mode, $max_tokens);
            }
            throw $e;
        }
    }

    public function stream_ai($prompt, $instance_id = '', $model = '', $callback = null, $strict = false) {
        $provider = $this->resolve_provider($instance_id);
        if (!$provider) {
            throw new Exception(__('No AI provider configured.', 'ai-command-center'));
        }
        try {
            $provider->stream_ai($prompt, $model, $callback);
        } catch (Exception $e) {
            if ($strict) throw $e;
            $fallback = $this->get_fallback_provider($provider->get_instance_id());
            if ($fallback) {
                $fallback->stream_ai($prompt, $model, $callback);
                return;
            }
            throw $e;
        }
    }

    private function resolve_provider($instance_id) {
        if (!empty($instance_id)) {
            return $this->get_provider($instance_id);
        }
        return $this->get_default_instance();
    }

    /**
     * Get the next enabled provider in order after the failed one.
     */
    private function get_fallback_provider($failed_id) {
        $enabled = $this->get_enabled_instances();
        $found = false;
        foreach ($enabled as $id => $provider) {
            if ($found) return $provider;
            if ($id === $failed_id) $found = true;
        }
        return null;
    }

    public function save_instance($id, $data) {
        $instances = AICC_Helpers::get_providers_options();
        if (!empty($data['api_key']) && strpos($data['api_key'], '$openssl$') !== 0) {
            $data['api_key'] = AICC_Helpers::encrypt($data['api_key']);
        }
        $data['instance_id'] = $id;
        $update = isset($instances[$id]);
        $instances[$id] = $data;
        AICC_Helpers::save_providers_options($instances);

        if (!$update) {
            $order = get_option('aicc_provider_order', array());
            if (!in_array($id, $order)) {
                $order[] = $id;
                update_option('aicc_provider_order', $order);
            }
        }
        $this->instances = array();
    }

    public function delete_instance($id) {
        $instances = AICC_Helpers::get_providers_options();
        unset($instances[$id]);
        AICC_Helpers::save_providers_options($instances);
        $order = get_option('aicc_provider_order', array());
        $order = array_values(array_diff($order, array($id)));
        update_option('aicc_provider_order', $order);
        $default = get_option('aicc_default_instance', '');
        if ($default === $id) {
            delete_option('aicc_default_instance');
        }
        $this->instances = array();
    }

    /**
     * Update provider order.
     */
    public function update_instance_order($ordered_ids) {
        update_option('aicc_provider_order', $ordered_ids);
        $this->instances = array();
    }

    /**
     * Get full provider data for editing.
     */
    public function get_provider_data($instance_id) {
        $instances = AICC_Helpers::get_providers_options();
        if (!isset($instances[$instance_id])) return null;
        $data = $instances[$instance_id];
        if (!empty($data['api_key'])) {
            $data['api_key'] = AICC_Helpers::decrypt($data['api_key']);
        }
        return $data;
    }

    /**
     * Reorder saved instances according to the saved order.
     */
    private function apply_order($instances, $order) {
        $ordered = array();
        foreach ($order as $id) {
            if (isset($instances[$id])) {
                $ordered[$id] = $instances[$id];
                unset($instances[$id]);
            }
        }
        foreach ($instances as $id => $data) {
            $ordered[$id] = $data;
        }
        return $ordered;
    }
}
