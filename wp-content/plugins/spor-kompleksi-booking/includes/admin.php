<?php
if (!defined('ABSPATH')) exit;

add_action('admin_menu','sk_booking_admin_menu');
function sk_booking_admin_menu(){
    add_menu_page('Rezervasyonlar','Rezervasyonlar','manage_options','sk-bookings','sk_booking_admin_page','dashicons-calendar-alt',27);
}

function sk_booking_admin_page(){
    if(!current_user_can('manage_options')) return;
    global $wpdb;
    $table=sk_booking_table();

    if(isset($_POST['sk_booking_status_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sk_booking_status_nonce'])),'sk_booking_status')){
        $id=isset($_POST['booking_id'])?absint($_POST['booking_id']):0;
        $status=isset($_POST['new_status'])?sanitize_key(wp_unslash($_POST['new_status'])):'';
        if($id && in_array($status,array('pending','confirmed','cancelled','completed'),true)){
            $wpdb->update($table,array('status'=>$status),array('id'=>$id),array('%s'),array('%d'));
            echo '<div class="notice notice-success"><p>Rezervasyon durumu güncellendi.</p></div>';
        }
    }

    $rows=$wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 200");
    echo '<div class="wrap"><h1>Rezervasyon Yönetimi</h1><p>Son 200 rezervasyon gösterilir. Beklemedeki talepleri inceleyip onaylayabilir veya iptal edebilirsiniz.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Kod</th><th>Tür</th><th>Hizmet / Salon</th><th>Not</th><th>Müşteri</th><th>Tarih</th><th>Saat</th><th>Durum</th><th>İşlem</th></tr></thead><tbody>';
    if($rows){
        foreach($rows as $row){
            $type_label='pt'===$row->booking_type?'PT':'Salon';
            $title=get_the_title($row->item_id);
            echo '<tr><td>'.esc_html($row->booking_code).'</td><td>'.esc_html($type_label).'</td><td>'.esc_html($title).'</td><td>'.esc_html((string)$row->customer_note).'</td><td>'.esc_html($row->customer_name).'<br>'.esc_html($row->customer_email).'<br>'.esc_html($row->customer_phone).'</td><td>'.esc_html($row->booking_date).'</td><td>'.esc_html(substr($row->start_time,0,5).' - '.substr($row->end_time,0,5)).'</td><td>'.esc_html($row->status).'</td><td><form method="post">';
            wp_nonce_field('sk_booking_status','sk_booking_status_nonce');
            echo '<input type="hidden" name="booking_id" value="'.esc_attr($row->id).'"><select name="new_status"><option value="pending">Beklemede</option><option value="confirmed">Onayla</option><option value="cancelled">İptal et</option><option value="completed">Tamamlandı</option></select> <button class="button button-primary">Kaydet</button></form></td></tr>';
        }
    } else {
        echo '<tr><td colspan="9">Henüz rezervasyon bulunmuyor.</td></tr>';
    }
    echo '</tbody></table></div>';
}
