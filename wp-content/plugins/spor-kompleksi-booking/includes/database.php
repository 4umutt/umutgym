<?php
if (!defined('ABSPATH')) exit;

function sk_booking_table(){
    global $wpdb;
    return $wpdb->prefix . 'sc_bookings';
}

function sk_booking_install_tables(){
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table=sk_booking_table();
    $charset=$wpdb->get_charset_collate();
    $sql="CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        booking_code varchar(24) NOT NULL,
        booking_type varchar(20) NOT NULL,
        item_id bigint(20) unsigned NOT NULL,
        trainer_id bigint(20) unsigned NOT NULL DEFAULT 0,
        customer_name varchar(190) NOT NULL,
        customer_email varchar(190) NOT NULL,
        customer_phone varchar(50) NOT NULL,
        booking_date date NOT NULL,
        start_time time NOT NULL,
        end_time time NOT NULL,
        status varchar(20) NOT NULL DEFAULT 'pending',
        customer_note text NULL,
        created_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY booking_code (booking_code),
        KEY resource_slot (booking_type,item_id,booking_date,start_time,end_time),
        KEY trainer_slot (trainer_id,booking_date,start_time,end_time),
        KEY status_date (status,booking_date)
    ) $charset;";
    dbDelta($sql);

    $settings_table=$wpdb->prefix . 'sc_schedules';
    $sql2="CREATE TABLE $settings_table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        schedule_type varchar(20) NOT NULL,
        item_id bigint(20) unsigned NOT NULL DEFAULT 0,
        weekday tinyint(1) NOT NULL,
        start_time time NOT NULL,
        end_time time NOT NULL,
        slot_minutes smallint(5) unsigned NOT NULL DEFAULT 60,
        enabled tinyint(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id),
        UNIQUE KEY schedule_unique (schedule_type,item_id,weekday,start_time)
    ) $charset;";
    dbDelta($sql2);

    for($day=0;$day<=6;$day++){
        $exists=$wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $settings_table WHERE schedule_type=%s AND item_id=0 AND weekday=%d",
            'default',$day
        ));
        if(!$exists){
            $wpdb->insert($settings_table,array(
                'schedule_type'=>'default','item_id'=>0,'weekday'=>$day,
                'start_time'=>'08:00:00','end_time'=>'22:00:00',
                'slot_minutes'=>60,'enabled'=>1
            ),array('%s','%d','%d','%s','%s','%d','%d'));
        }
    }
}

function sk_booking_cleanup_old_holds(){

}
