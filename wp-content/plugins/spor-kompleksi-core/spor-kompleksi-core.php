<?php
/**
 * Plugin Name: Spor Kompleksi Core
 * Description: Spor kompleksi içerik türleri ve özel yönetim alanları.
 * Version: 1.1.0
 * Author: Spor Kompleksi
 * Text Domain: spor-kompleksi-core
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SK_CORE_VERSION', '1.1.0' );
define( 'SK_CORE_PATH', plugin_dir_path( __FILE__ ) );

require_once SK_CORE_PATH . 'includes/post-types.php';
require_once SK_CORE_PATH . 'includes/meta-boxes.php';

function sk_core_activate() {
    sk_register_post_types();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'sk_core_activate' );

function sk_core_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'sk_core_deactivate' );
