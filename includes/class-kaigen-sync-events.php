<?php
/**
 * WordPress sync events queue and flusher.
 *
 * Collects post lifecycle events asynchronously and pushes them to Tamiro in batches.
 */

if (!defined('ABSPATH')) {
    exit;
}

class Kaigen_Sync_Events
{
    private static $instance = null;

    private $queue_option_key = 'kaigen_sync_event_queue';
    private $cron_hook = 'kaigen_flush_sync_events';
    private $cron_schedule_key = 'kaigen_every_two_minutes';
    private $batch_size = 20;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        add_action('save_post', array($this, 'handle_save_post'), 20, 3);
        add_action('transition_post_status', array($this, 'handle_transition_post_status'), 20, 3);
        add_action('before_delete_post', array($this, 'handle_before_delete_post'), 20, 1);

        add_filter('cron_schedules', array($this, 'register_custom_schedule'));
        add_action('init', array($this, 'ensure_cron_scheduled'));
        add_action($this->cron_hook, array($this, 'flush_sync_events'));
    }

    public function register_custom_schedule($schedules)
    {
        if (!isset($schedules[$this->cron_schedule_key])) {
            $schedules[$this->cron_schedule_key] = array(
                'interval' => 120,
                'display' => __('Every 2 Minutes', 'kaigen-connector'),
            );
        }

        return $schedules;
    }

    public function ensure_cron_scheduled()
    {
        if (!wp_next_scheduled($this->cron_hook)) {
            wp_schedule_event(time() + 120, $this->cron_schedule_key, $this->cron_hook);
        }
    }

    public function unschedule_cron()
    {
        $timestamp = wp_next_scheduled($this->cron_hook);
        if ($timestamp) {
            wp_unschedule_event($timestamp, $this->cron_hook);
        }
    }

    public function handle_save_post($post_id, $post, $update)
    {
        if (!$this->should_track_post($post_id, $post)) {
            return;
        }

        // Only track update/create lifecycle for persisted posts.
        if (!$update && empty($post->post_date_gmt)) {
            return;
        }

        $this->enqueue_event($post_id, $post->post_status);
    }

    public function handle_transition_post_status($new_status, $old_status, $post)
    {
        if (!$post || !$this->should_track_post($post->ID, $post)) {
            return;
        }

        if ($new_status === $old_status) {
            return;
        }

        $this->enqueue_event($post->ID, $new_status);
    }

    public function handle_before_delete_post($post_id)
    {
        $post = get_post($post_id);
        // Never sent, an empty post that WordPress clears after a week has nothing to take back.
        if (!$this->should_track_post($post_id, $post) || $post->post_status === 'auto-draft') {
            return;
        }

        $this->enqueue_delete_event($post_id);
    }

    /**
     * What the post is decides what Tamiro is told. The queue keeps one event a post, and WordPress saves a post once
     * more after putting it in the trash: that save took the place of its removal, and the page stayed known as
     * online. The empty post WordPress creates when someone opens « Add » is nobody's content yet.
     */
    private function enqueue_event($post_id, $status)
    {
        if ($status === 'auto-draft') {
            return;
        }

        if ($status === 'trash') {
            $this->enqueue_delete_event($post_id);
            return;
        }

        $this->enqueue_upsert_event($post_id);
    }

    private function should_track_post($post_id, $post)
    {
        if (!$post || !is_object($post)) {
            return false;
        }

        if (wp_is_post_autosave($post_id) || wp_is_post_revision($post_id)) {
            return false;
        }

        $settings = get_option('kaigen_settings', array());
        $enabled_types = Kaigen_Content::accessible_post_types();

        return in_array($post->post_type, $enabled_types, true);
    }

    private function enqueue_upsert_event($post_id)
    {
        $post = get_post($post_id);
        if (!$post) {
            return;
        }

        $queue = $this->get_queue();
        $event = array(
            'eventId' => uniqid('wp-upsert-' . $post_id . '-', true),
            'eventType' => 'upsert',
            'wpPostId' => intval($post_id),
            'postType' => strval($post->post_type),
            'status' => strval($post->post_status),
            'modifiedGmt' => get_post_modified_time('c', true, $post),
        );

        $queue[strval($post_id)] = $event;
        $this->save_queue($queue);
    }

    private function enqueue_delete_event($post_id)
    {
        $queue = $this->get_queue();
        $queue[strval($post_id)] = $this->delete_event($post_id);
        $this->save_queue($queue);
    }

    private function delete_event($post_id)
    {
        return array(
            'eventId' => uniqid('wp-delete-' . $post_id . '-', true),
            'eventType' => 'delete',
            'wpPostId' => intval($post_id),
            'deletedAt' => gmdate('c'),
        );
    }

    public function flush_sync_events()
    {
        $queue = $this->get_queue();
        if (empty($queue)) {
            return;
        }

        $auth = Kaigen_Auth::get_instance();
        $validation = $auth->validate_with_kaigen();

        if (!is_array($validation) || empty($validation['valid']) || empty($validation['project_id'])) {
            return;
        }

        $project_id = $validation['project_id'];
        $api = Kaigen_API::get_instance();
        $content = Kaigen_Content::get_instance();

        $events = array_values($queue);
        // The events done with, by post: the id each had in the queue.
        $done = array();

        for ($offset = 0; $offset < count($events); $offset += $this->batch_size) {
            $batch = array_slice($events, $offset, $this->batch_size);
            $batch_payload = array();
            $batch_ids = array();

            foreach ($batch as $event) {
                $queued_id = isset($event['eventId']) ? $event['eventId'] : '';
                $event_type = isset($event['eventType']) ? $event['eventType'] : 'upsert';
                $post_id = isset($event['wpPostId']) ? intval($event['wpPostId']) : 0;

                if ($post_id <= 0) {
                    continue;
                }

                // The queue of an earlier version may hold either, and a post may have changed since it was queued.
                $status = $event_type === 'upsert' ? get_post_status($post_id) : false;
                if ($status === 'auto-draft') {
                    $done[strval($post_id)] = $queued_id;
                    continue;
                }
                if ($status === 'trash') {
                    $event_type = 'delete';
                    $event = $this->delete_event($post_id);
                }

                if ($event_type === 'upsert') {
                    $document = $content->build_wordpress_document_v2($post_id, strval($project_id), null, home_url());
                    if (!$document) {
                        continue;
                    }
                    $event['documentV2'] = Kaigen_Content::without_protected_text($document);
                }

                $batch_payload[] = $event;
                $batch_ids[strval($post_id)] = $queued_id;
            }

            if (empty($batch_payload)) {
                continue;
            }

            $sent = $this->send_batch_with_retry($api, $project_id, $batch_payload);
            if (!$sent) {
                // Keep unsent events in queue for next cron run.
                continue;
            }

            $done = $batch_ids + $done;
        }

        $this->leave_queue($done);
    }

    /**
     * Takes the events done with out of the queue as it is now: writing back the queue read at the start lost what was
     * queued while the batches were sent, a post put in the trash among them. An event replaced since stays.
     */
    private function leave_queue($done)
    {
        if (empty($done)) {
            return;
        }

        // Another request wrote the option: this one still holds it as it was.
        wp_cache_delete($this->queue_option_key, 'options');
        $queue = $this->get_queue();
        foreach ($done as $key => $event_id) {
            if (isset($queue[$key]) && (isset($queue[$key]['eventId']) ? $queue[$key]['eventId'] : '') === $event_id) {
                unset($queue[$key]);
            }
        }
        $this->save_queue($queue);
    }

    private function send_batch_with_retry($api, $project_id, $batch)
    {
        $delays = array(2, 6, 15);

        for ($attempt = 0; $attempt < count($delays); $attempt++) {
            $result = $api->send_sync_events($project_id, $batch, 'delta');
            if (!is_wp_error($result)) {
                return true;
            }

            if ($attempt < count($delays) - 1) {
                sleep($delays[$attempt]);
            }
        }

        return false;
    }

    private function get_queue()
    {
        $queue = get_option($this->queue_option_key, array());
        return is_array($queue) ? $queue : array();
    }

    private function save_queue($queue)
    {
        if (!is_array($queue)) {
            $queue = array();
        }

        // Safety cap to avoid infinite growth in case of remote outage.
        if (count($queue) > 1000) {
            $queue = array_slice($queue, -1000, null, true);
        }

        update_option($this->queue_option_key, $queue, false);
    }
}
