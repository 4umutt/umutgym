<?php
/**
 * Plugin Name: Spor Kompleksi Üyelik
 * Description: Üye kayıt, giriş, profil ve rezervasyon paneli.
 * Version: 1.0.6
 * Author: Spor Kompleksi
 */
if (!defined('ABSPATH')) exit;
define('SK_MEMBER_VERSION','4.0.0');
define('SK_MEMBER_PATH',plugin_dir_path(__FILE__));
define('SK_MEMBER_URL',plugin_dir_url(__FILE__));
require_once SK_MEMBER_PATH.'includes/member.php';
add_shortcode('sk_member_portal','sk_member_portal_shortcode');
add_action('init','sk_member_handle_actions');
add_action('wp_enqueue_scripts','sk_member_assets');
function sk_member_assets(){
    if(!is_singular()) return;
    global $post;
    if($post && has_shortcode($post->post_content,'sk_member_portal')){
        wp_enqueue_style('sk-member-ui',SK_MEMBER_URL.'assets/member.css',array(),SK_MEMBER_VERSION);
    }
}
