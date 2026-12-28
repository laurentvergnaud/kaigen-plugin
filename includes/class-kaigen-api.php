<?php
/**
 * API Communication handler
 * Handles all communication with Tamiro API
 */

if (!defined('ABSPATH')) {
    exit;
}

class Kaigen_API {

    private static $instance = null;
    private $auth;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->auth = Kaigen_Auth::get_instance();
    }

    /**
     * Make API request to Tamiro
     */
    public function request($endpoint, $method = 'GET', $data = null) {
        $api_url = $this->auth->get_api_url();
        $headers = $this->auth->get_headers();

        if (!$headers) {
            return new WP_Error('no_auth', __('No authentication configured', 'kaigen-connector'));
        }

        $url = trailingslashit($api_url) . ltrim($endpoint, '/');

        $args = array(
            'method' => $method,
            'headers' => $headers,
            'timeout' => 30
        );

        if ($data && in_array($method, array('POST', 'PUT', 'PATCH'))) {
            $args['body'] = wp_json_encode($data);
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($code >= 400) {
            return new WP_Error(
                'api_error',
                isset($body['error']) ? $body['error'] : __('API request failed', 'kaigen-connector'),
                // Tamiro's code of the refusal, when it gives one (1.17.0: `key_held_by_another_site`, ADR 0266).
                array('status' => $code, 'code' => isset($body['code']) && is_string($body['code']) ? $body['code'] : null)
            );
        }

        return $body;
    }

    /**
     * Get project information
     */
    public function get_project_info($project_id) {
        return $this->request("api/wordpress/{$project_id}/test-connection", 'POST', array(
            'wpUrl' => home_url()
        ));
    }

    /**
     * Get public browser tracking config for this WordPress site.
     */
    public function get_tracking_config() {
        return $this->request('api/wordpress/tracking-config', 'POST', array(
            'wpUrl' => home_url()
        ));
    }

    /**
     * The audience measurement configuration (1.5.0): the Umami website Tamiro created for the
     * project and the instance to relay to.
     */
    public function get_measure_config() {
        // The address the settings hold (1.17.0): Tamiro refuses a copy of the site by it (ADR 0266).
        return $this->request('api/wordpress/umami-config', 'POST', array(
            'wpUrl' => Kaigen_Tracker::site_address()
        ));
    }

    /**
     * What a page found for each measurement goal (1.6.0, ADR 0104); the answer carries the goals
     * the client validated and their version.
     */
    public function report_goal_matches($matches) {
        return $this->request('api/wordpress/umami-goals', 'POST', array(
            'wpUrl' => Kaigen_Tracker::site_address(),
            'matches' => is_array($matches) ? array_values($matches) : array(),
        ));
    }

    /**
     * Send site structure to Tamiro
     */
    public function send_site_structure($project_id) {
        $content_handler = Kaigen_Content::get_instance();

        $structure = array(
            'postTypes' => $content_handler->get_custom_post_types(),
            'customFields' => $content_handler->get_all_custom_fields(),
            'editorType' => $content_handler->get_editor_type(),
            'seoPlugin' => $content_handler->detect_seo_plugin(),
            'wpVersion' => get_bloginfo('version'),
            'pluginVersion' => KAIGEN_VERSION
        );

        return $this->request("api/wordpress/{$project_id}/ingest-content", 'POST', array(
            'wpUrl' => home_url(),
            'structure' => $structure,
            'content' => array() // Structure only for now
        ));
    }

    /**
     * Send content library to Tamiro
     */
    public function send_content_library($project_id, $post_types = null) {
        $content_handler = Kaigen_Content::get_instance();

        if (!$post_types) {
            $post_types = Kaigen_Content::accessible_post_types();
        }

        $posts = array();
        foreach ($post_types as $post_type) {
            $type_posts = $content_handler->get_existing_posts($post_type, array(
                'posts_per_page' => -1,
                'post_status' => array('publish', 'draft')
            ));
            $posts = array_merge($posts, $type_posts);
        }

        $structure = array(
            'postTypes' => $content_handler->get_custom_post_types(),
            'editorType' => $content_handler->get_editor_type()
        );

        return $this->request("api/wordpress/{$project_id}/ingest-content", 'POST', array(
            'wpUrl' => home_url(),
            'structure' => $structure,
            'content' => $posts
        ));
    }

    /**
     * Get editor URL for a post
     */
    public function get_editor_url($project_id, $post_id, $locale = 'en') {
        $result = $this->request("api/wordpress/{$project_id}/editor-url", 'GET', null);

        if (is_wp_error($result)) {
            return $result;
        }

        $wp_url = home_url();
        $editor_url = add_query_arg(array(
            'wp_post_id' => $post_id,
            'wp_site' => $wp_url
        ), $result['editorUrl']);

        return $editor_url;
    }

    /**
     * Test connection to Tamiro
     */
    public function test_connection($api_key = null, $api_url = null) {
        $has_override = !empty($api_key);
        $validation = $this->auth->validate_with_kaigen($api_key, $api_url, !$has_override);

        if (!$validation['valid']) {
            return new WP_Error('connection_failed', $validation['error']);
        }

        return array(
            'success' => true,
            'project_id' => $validation['project_id'],
            'user_id' => $validation['user_id'],
            'capabilities' => $validation['capabilities'],
            'tracking_public_key' => isset($validation['tracking_public_key']) ? $validation['tracking_public_key'] : null
        );
    }

    /**
     * Sync content to Tamiro
     */
    public function sync_content($project_id = null) {
        if (!$project_id) {
            // Try to get from validation
            $validation = $this->auth->validate_with_kaigen();
            if (!$validation['valid']) {
                return new WP_Error('no_project', __('No project ID available', 'kaigen-connector'));
            }
            $project_id = $validation['project_id'];
            if (empty($project_id)) {
                return new WP_Error('no_project', __('No project ID available', 'kaigen-connector'));
            }
        }

        // Send structure first
        $structure_result = $this->send_site_structure($project_id);
        if (is_wp_error($structure_result)) {
            return $structure_result;
        }

        // Then send content
        $content_result = $this->send_content_library($project_id);
        if (is_wp_error($content_result)) {
            return $content_result;
        }

        // Log the sync
        $this->log_sync_activity('full_sync', 'success', array(
            'project_id' => $project_id,
            'posts_synced' => isset($content_result['postsIngested']) ? $content_result['postsIngested'] : 0
        ));

        return $content_result;
    }

    /**
     * Send batched sync events to Tamiro.
     */
    public function send_sync_events($project_id, $events, $mode = 'delta', $source = array()) {
        if (empty($project_id)) {
            return new WP_Error('no_project', __('No project ID available', 'kaigen-connector'));
        }

        if (!is_array($events) || empty($events)) {
            return array(
                'accepted' => 0,
                'processed' => 0,
                'skipped' => 0,
                'failed' => 0,
                'errors' => array(),
            );
        }

        $payload = array(
            'mode' => $mode === 'full' ? 'full' : 'delta',
            'source' => array_merge(array(
                'wpUrl' => home_url(),
                'pluginVersion' => KAIGEN_VERSION,
                'sentAt' => gmdate('c'),
                'requestId' => uniqid('kaigen-sync-', true),
            ), is_array($source) ? $source : array()),
            'events' => array_values($events),
        );

        return $this->request("api/wordpress/{$project_id}/sync-events", 'POST', $payload);
    }

    /**
     * Forward one tracking event to Tamiro.
     */
    public function send_tracking_event($event) {
        return $this->request('api/track', 'POST', $event);
    }

    /**
     * Public logger for plugin activity.
     */
    public function log_activity($action, $status, $details = array()) {
        $this->log_sync_activity($action, $status, $details);
    }

    /**
     * Log sync activity
     */
    private function log_sync_activity($action, $status, $details = array()) {
        $logs = get_option('kaigen_sync_logs', array());

        $logs[] = array(
            'action' => $action,
            'status' => $status,
            'details' => $details,
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id()
        );

        // Keep only last 100 logs
        if (count($logs) > 100) {
            $logs = array_slice($logs, -100);
        }

        update_option('kaigen_sync_logs', $logs);
    }

    /**
     * Get sync logs
     */
    public function get_sync_logs($limit = 50) {
        $logs = get_option('kaigen_sync_logs', array());
        return array_slice(array_reverse($logs), 0, $limit);
    }
}
