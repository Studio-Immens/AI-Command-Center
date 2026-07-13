<?php
defined('ABSPATH') or exit;

class AICC_Content_Generator {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function generate_articles($params) {
        $topic = sanitize_text_field($params['topic']);
        $count = min(absint($params['count']), 10);
        $tone = sanitize_text_field($params['tone']);
        $category = absint($params['category']);
        $status = in_array($params['status'], array('draft', 'publish')) ? $params['status'] : 'draft';
        $instance_id = sanitize_text_field($params['instance_id']);
        $model = sanitize_text_field($params['model']);
        $keywords = sanitize_textarea_field($params['keywords']);

        $results = array();

        for ($i = 1; $i <= $count; $i++) {
            $prompt = $this->build_article_prompt($topic, $i, $count, $tone, $keywords);
            try {
                $manager = AICC_AI_Manager::get_instance();
                $response = $manager->call_ai($prompt, $instance_id, $model, true, 4096);
                $article = $this->parse_article_response($response['text']);

                if (!empty($article['title'])) {
                    $post_data = array(
                        'post_title' => $article['title'],
                        'post_content' => $article['content'],
                        'post_excerpt' => $article['excerpt'],
                        'post_status' => $status,
                        'post_type' => 'post',
                        'post_category' => array($category),
                        'tags_input' => $article['tags'],
                    );

                    $post_id = wp_insert_post($post_data);
                    if ($post_id && !is_wp_error($post_id)) {
                        $results[] = array(
                            'success' => true,
                            'post_id' => $post_id,
                            'title' => $article['title'],
                            'edit_url' => get_edit_post_link($post_id, ''),
                        );
                    } else {
                        $results[] = array('success' => false, 'error' => __('Failed to create post.', 'ai-command-center'));
                    }
                } else {
                    $results[] = array('success' => false, 'error' => __('Invalid article structure from AI.', 'ai-command-center'));
                }
            } catch (Exception $e) {
                $results[] = array('success' => false, 'error' => $e->getMessage());
            }
        }

        return $results;
    }

    public function generate_single_post($params) {
        $topic = sanitize_text_field($params['topic']);
        $tone = sanitize_text_field($params['tone']);
        $category = absint($params['category']);
        $status = in_array($params['status'], array('draft', 'publish')) ? $params['status'] : 'draft';
        $instance_id = sanitize_text_field($params['instance_id']);
        $model = sanitize_text_field($params['model']);
        $keywords = sanitize_textarea_field($params['keywords']);
        $title = sanitize_text_field($params['title']);

        $prompt = sprintf(
            __('Create a WordPress article about "%s". Title: "%s". %s Keywords to include: %s. Return valid JSON with: title, content (full HTML with h2, h3, p, ul), excerpt (max 160 chars), tags (array).', 'ai-command-center'),
            $topic, $title, $tone, $keywords
        );

        try {
            $manager = AICC_AI_Manager::get_instance();
            $response = $manager->call_ai($prompt, $instance_id, $model, true, 4096);
            $article = $this->parse_article_response($response['text']);

            if (!empty($article['title'])) {
                $post_data = array(
                    'post_title' => $article['title'],
                    'post_content' => $article['content'],
                    'post_excerpt' => $article['excerpt'],
                    'post_status' => $status,
                    'post_type' => 'post',
                    'post_category' => array($category),
                    'tags_input' => $article['tags'],
                );

                $post_id = wp_insert_post($post_data);
                if ($post_id && !is_wp_error($post_id)) {
                    return array(
                        'success' => true,
                        'post_id' => $post_id,
                        'title' => $article['title'],
                        'edit_url' => get_edit_post_link($post_id, ''),
                    );
                }
            }
            return array('success' => false, 'error' => __('Failed to generate article.', 'ai-command-center'));
        } catch (Exception $e) {
            return array('success' => false, 'error' => $e->getMessage());
        }
    }

    private function build_article_prompt($topic, $index, $total, $tone, $keywords) {
        $prompt = sprintf(
            __('You are a WordPress content writer. Create article %d of %d about "%s". Tone: %s.', 'ai-command-center'),
            $index, $total, $topic, $tone
        );
        if (!empty($keywords)) {
            $prompt .= ' ' . sprintf(__('Naturally incorporate these keywords: %s', 'ai-command-center'), $keywords);
        }
        $prompt .= ' ' . __('Return valid JSON only with: title (string), content (full article HTML with h2, h3, p, ul, ol), excerpt (max 160 chars), tags (array of strings). Do not wrap in markdown code blocks.', 'ai-command-center');
        return $prompt;
    }

    private function parse_article_response($text) {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text);
        $text = preg_replace('/\s*```$/', '', $text);

        $data = json_decode($text, true);
        if (!$data) {
            preg_match('/"title"\s*:\s*"([^"]+)"/', $text, $t);
            preg_match('/"content"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/s', $text, $c);
            preg_match('/"excerpt"\s*:\s*"([^"]+)"/', $text, $e);

            $title = !empty($t[1]) ? $t[1] : '';
            $content = !empty($c[1]) ? stripslashes($c[1]) : $text;
            $excerpt = !empty($e[1]) ? $e[1] : '';

            preg_match_all('/"tags"\s*:\s*\[(.*?)\]/s', $text, $tag_matches);
            $tags = array();
            if (!empty($tag_matches[1][0])) {
                preg_match_all('/"([^"]+)"/', $tag_matches[1][0], $tag_items);
                $tags = !empty($tag_items[1]) ? $tag_items[1] : array();
            }

            return array('title' => $title, 'content' => $content, 'excerpt' => $excerpt, 'tags' => $tags);
        }

        return array(
            'title' => isset($data['title']) ? $data['title'] : '',
            'content' => isset($data['content']) ? $data['content'] : '',
            'excerpt' => isset($data['excerpt']) ? $data['excerpt'] : '',
            'tags' => isset($data['tags']) && is_array($data['tags']) ? $data['tags'] : array(),
        );
    }
}
