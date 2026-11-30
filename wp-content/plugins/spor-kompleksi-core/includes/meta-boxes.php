<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function sk_meta_box_definitions() {
    return array(
        'sk_trainer' => array(
            'title'  => 'Antrenör Bilgileri',
            'fields' => array(
                'sk_trainer_title'        => array( 'label' => 'Görev / Unvan', 'type' => 'text' ),
                'sk_trainer_specialty'    => array( 'label' => 'Uzmanlık Alanı', 'type' => 'text' ),
                'sk_trainer_experience'   => array( 'label' => 'Deneyim (yıl)', 'type' => 'number' ),
                'sk_trainer_phone'        => array( 'label' => 'Telefon', 'type' => 'text' ),
                'sk_trainer_email'        => array( 'label' => 'E-posta', 'type' => 'email' ),
                'sk_trainer_certificates' => array( 'label' => 'Sertifika ve Belgeler', 'type' => 'textarea' ),
                'sk_trainer_bio'          => array( 'label' => 'Özgeçmiş', 'type' => 'textarea' ),
            ),
        ),
        'sk_program' => array(
            'title'  => 'PT Programı Bilgileri',
            'fields' => array(
                'sk_program_type'     => array( 'label' => 'Antrenman Türü (Bireysel / Grup)', 'type' => 'select', 'options' => array( 'Bireysel', 'Grup' ) ),
                'sk_program_price'    => array( 'label' => 'Seans Ücreti (TL)', 'type' => 'number' ),
                'sk_program_duration' => array( 'label' => 'Seans Süresi (dakika)', 'type' => 'number' ),
                'sk_program_days'     => array( 'label' => 'Eğitim Günleri', 'type' => 'text', 'placeholder' => 'Örn. Pazartesi, Çarşamba, Cuma' ),
                'sk_program_capacity' => array( 'label' => 'Grup Kapasitesi', 'type' => 'number' ),
                'sk_program_package'  => array( 'label' => 'Paket Bilgisi', 'type' => 'text', 'placeholder' => 'Örn. 8 seanslık paket' ),
            ),
        ),
        'sk_court' => array(
            'title'  => 'Spor Salonu Bilgileri',
            'fields' => array(
                'sk_court_type'     => array( 'label' => 'Salon Türü', 'type' => 'select', 'options' => array( 'Basketbol', 'Voleybol' ) ),
                'sk_court_hourly'   => array( 'label' => 'Saatlik Kiralama Ücreti (TL)', 'type' => 'number' ),
                'sk_court_capacity' => array( 'label' => 'Kapasite (kişi)', 'type' => 'number' ),
                'sk_court_features' => array( 'label' => 'Salon Özellikleri', 'type' => 'textarea' ),
                'sk_court_rules'    => array( 'label' => 'Kiralama Koşulları', 'type' => 'textarea' ),
            ),
        ),
        'sk_facility' => array(
            'title'  => 'Tesis Olanağı Bilgileri',
            'fields' => array(
                'sk_facility_location' => array( 'label' => 'Konum / Bölüm', 'type' => 'text' ),
                'sk_facility_hours'    => array( 'label' => 'Kullanım Saatleri', 'type' => 'text' ),
            ),
        ),
    );
}

function sk_add_meta_boxes() {
    foreach ( sk_meta_box_definitions() as $post_type => $definition ) {
        add_meta_box(
            'sk_details',
            $definition['title'],
            'sk_render_meta_box',
            $post_type,
            'normal',
            'high',
            array( 'fields' => $definition['fields'] )
        );
    }
}
add_action( 'add_meta_boxes', 'sk_add_meta_boxes' );

function sk_render_meta_box( $post, $box ) {
    $fields = isset( $box['args']['fields'] ) ? $box['args']['fields'] : array();
    wp_nonce_field( 'sk_save_meta', 'sk_meta_nonce' );

    echo '<div class="sk-meta-fields">';
    foreach ( $fields as $key => $field ) {
        $value = get_post_meta( $post->ID, $key, true );
        $type  = $field['type'];
        echo '<p><label for="' . esc_attr( $key ) . '"><strong>' . esc_html( $field['label'] ) . '</strong></label><br>';

        if ( 'textarea' === $type ) {
            echo '<textarea class="widefat" rows="4" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $value ) . '</textarea>';
        } elseif ( 'select' === $type ) {
            echo '<select class="widefat" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
            echo '<option value="">Seçiniz</option>';
            foreach ( $field['options'] as $option ) {
                echo '<option value="' . esc_attr( $option ) . '" ' . selected( $value, $option, false ) . '>' . esc_html( $option ) . '</option>';
            }
            echo '</select>';
        } else {
            $placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
            echo '<input class="widefat" type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $placeholder ) . '">';
        }
        echo '</p>';
    }
    echo '</div>';
}

function sk_save_meta_boxes( $post_id ) {
    if ( ! isset( $_POST['sk_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sk_meta_nonce'] ) ), 'sk_save_meta' ) ) {
        return;
    }

    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    if ( wp_is_post_revision( $post_id ) ) {
        return;
    }

    $post_type = get_post_type( $post_id );
    $definitions = sk_meta_box_definitions();

    if ( ! isset( $definitions[ $post_type ] ) || ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    foreach ( $definitions[ $post_type ]['fields'] as $key => $field ) {
        if ( ! isset( $_POST[ $key ] ) ) {
            delete_post_meta( $post_id, $key );
            continue;
        }

        $raw = wp_unslash( $_POST[ $key ] );
        if ( 'textarea' === $field['type'] ) {
            $value = sanitize_textarea_field( $raw );
        } elseif ( 'email' === $field['type'] ) {
            $value = sanitize_email( $raw );
        } elseif ( 'number' === $field['type'] ) {
            $value = max( 0, (float) $raw );
        } else {
            $value = sanitize_text_field( $raw );
        }

        update_post_meta( $post_id, $key, $value );
    }
}
add_action( 'save_post', 'sk_save_meta_boxes' );
