<?php
/**
 * Plugin Name: Spor Kompleksi Rezervasyon
 * Description: PT randevuları ve spor salonu kiralama rezervasyonları.
 * Version: 1.1.2
 * Author: Spor Kompleksi
 */

if (!defined('ABSPATH')) exit;

define('SK_BOOKING_VERSION','1.1.2');
define('SK_BOOKING_PATH',plugin_dir_path(__FILE__));

require_once SK_BOOKING_PATH . 'includes/database.php';
require_once SK_BOOKING_PATH . 'includes/booking.php';
require_once SK_BOOKING_PATH . 'includes/admin.php';

register_activation_hook(__FILE__,'sk_booking_activate');
function sk_booking_activate(){
    sk_booking_install_tables();
    if (!wp_next_scheduled('sk_booking_daily_cleanup')) {
        wp_schedule_event(time()+HOUR_IN_SECONDS,'daily','sk_booking_daily_cleanup');
    }
}
register_deactivation_hook(__FILE__,'sk_booking_deactivate');
function sk_booking_deactivate(){
    wp_clear_scheduled_hook('sk_booking_daily_cleanup');
}
add_action('sk_booking_daily_cleanup','sk_booking_cleanup_old_holds');

add_shortcode('sk_booking_form','sk_booking_render_form');
add_action('init','sk_booking_handle_submission');

add_action('wp_enqueue_scripts','sk_booking_enqueue_assets');
function sk_booking_enqueue_assets(){
    if(!is_singular()) return;
    global $post;
    if($post && has_shortcode($post->post_content,'sk_booking_form')){
        wp_enqueue_style('sk-booking-ui',SK_BOOKING_PATH.'assets/booking.css',array(),SK_BOOKING_VERSION);
    }
}
