<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function sk_register_post_types() {
    $types = array(
        'sk_trainer' => array(
            'singular' => 'Antrenör',
            'plural'   => 'Antrenörler',
            'slug'     => 'antrenorler',
            'icon'     => 'dashicons-id',
        ),
        'sk_program' => array(
            'singular' => 'PT Programı',
            'plural'   => 'PT Programları',
            'slug'     => 'pt-programlari',
            'icon'     => 'dashicons-heart',
        ),
        'sk_court' => array(
            'singular' => 'Spor Salonu',
            'plural'   => 'Spor Salonları',
            'slug'     => 'spor-salonlari',
            'icon'     => 'dashicons-building',
        ),
        'sk_facility' => array(
            'singular' => 'Tesis Olanağı',
            'plural'   => 'Tesis Olanakları',
            'slug'     => 'tesis-olanaklari',
            'icon'     => 'dashicons-admin-home',
        ),
    );

    foreach ( $types as $key => $type ) {
        register_post_type(
            $key,
            array(
                'labels' => array(
                    'name'               => $type['plural'],
                    'singular_name'      => $type['singular'],
                    'add_new'            => 'Yeni Ekle',
                    'add_new_item'       => 'Yeni ' . $type['singular'] . ' Ekle',
                    'edit_item'          => $type['singular'] . ' Düzenle',
                    'new_item'           => 'Yeni ' . $type['singular'],
                    'view_item'          => $type['singular'] . ' Görüntüle',
                    'search_items'       => $type['plural'] . ' Ara',
                    'not_found'          => 'Kayıt bulunamadı.',
                    'not_found_in_trash' => 'Çöp kutusunda kayıt bulunamadı.',
                    'menu_name'          => $type['plural'],
                ),
                'public'       => true,
                'show_in_rest' => true,
                'has_archive'  => true,
                'rewrite'      => array( 'slug' => $type['slug'] ),
                'menu_icon'    => $type['icon'],
                'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
            )
        );
    }
}
add_action( 'init', 'sk_register_post_types' );
