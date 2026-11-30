<?php
if (!defined('ABSPATH')) exit;

function sk_booking_icon($name){
    $icons=array(
        'check-circle'=>'<circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16 9"></path>',
        'alert-circle'=>'<circle cx="12" cy="12" r="9"></circle><path d="M12 8v4"></path><path d="M12 16h.01"></path>',
        'arrow-up-right'=>'<path d="M7 17 17 7M7 7h10v10"></path>'
    );
    if(!isset($icons[$name])) return '';
    return '<svg class="sk-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$name].'</svg>';
}

function sk_booking_get_items($type){
    $post_type = ('court' === $type) ? 'sk_court' : 'sk_program';
    return get_posts(array('post_type'=>$post_type,'post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
}

function sk_booking_get_trainers(){
    return get_posts(array('post_type'=>'sk_trainer','post_status'=>'publish','numberposts'=>-1,'orderby'=>'title','order'=>'ASC'));
}

function sk_booking_get_duration($type,$item_id){
    if('pt'===$type){
        $duration=(int)get_post_meta($item_id,'sk_program_duration',true);
        return $duration>0 ? min($duration,240) : 60;
    }
    return 60;
}

function sk_booking_get_schedule($date){
    global $wpdb;
    $date_object=DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    if(!$date_object) return false;
    $weekday=(int)$date_object->format('w');
    $table=$wpdb->prefix.'sc_schedules';
    $row=$wpdb->get_row($wpdb->prepare(
        "SELECT start_time,end_time,slot_minutes FROM $table WHERE schedule_type=%s AND item_id=0 AND weekday=%d AND enabled=1 LIMIT 1",
        'default',$weekday
    ));
    if(!$row) return false;
    return $row;
}

function sk_booking_slots($type,$item_id,$trainer_id,$date){
    global $wpdb;
    if(!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)) return array();
    $date_object=DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
    $today_object=new DateTimeImmutable('today', wp_timezone());
    if(!$date_object || $date_object < $today_object) return array();

    $schedule=sk_booking_get_schedule($date);
    if(!$schedule) return array();

    $duration=sk_booking_get_duration($type,$item_id);
    $start_object=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date.' '.$schedule->start_time, wp_timezone());
    $end_object=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date.' '.$schedule->end_time, wp_timezone());
    if(!$start_object || !$end_object) return array();
    $start=$start_object->getTimestamp();
    $end=$end_object->getTimestamp();
    $step=max(15,(int)$schedule->slot_minutes);
    $table=sk_booking_table();
    $slots=array();

    for($ts=$start; $ts+$duration*60<=$end; $ts+=$step*60){
        $slot_start=wp_date('H:i:s',$ts);
        $slot_end=wp_date('H:i:s',$ts+$duration*60);
        $conflict=$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table
             WHERE booking_date=%s AND status IN ('pending','confirmed')
             AND (
                (booking_type=%s AND item_id=%d AND start_time < %s AND end_time > %s)
                OR (%d > 0 AND trainer_id=%d AND start_time < %s AND end_time > %s)
             )",
            $date,$type,$item_id,$slot_end,$slot_start,
            ('pt'===$type ? 1 : 0),$trainer_id,$slot_end,$slot_start
        ));
        if((int)$conflict===0){
            $slots[]=array('value'=>wp_date('H:i',$ts),'label'=>wp_date('H:i',$ts).' - '.wp_date('H:i',$ts+$duration*60));
        }
    }
    return $slots;
}

function sk_booking_render_form($atts=array()){
    $type=isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : 'pt';
    if(!in_array($type,array('pt','court'),true)) $type='pt';
    $selected_item=isset($_GET['item']) ? absint($_GET['item']) : 0;
    $selected_date=isset($_GET['booking_date']) ? sanitize_text_field(wp_unslash($_GET['booking_date'])) : '';
    $selected_trainer=isset($_GET['trainer']) ? absint($_GET['trainer']) : 0;
    $slots=($selected_item && $selected_date) ? sk_booking_slots($type,$selected_item,$selected_trainer,$selected_date) : array();
    $items=sk_booking_get_items($type);
    $trainers=sk_booking_get_trainers();

    ob_start();
    if(isset($_GET['booking_result'])){
        $result=sanitize_key(wp_unslash($_GET['booking_result']));
        if('success'===$result){
            echo '<div class="sk-booking-notice sk-booking-notice--success">'.sk_booking_icon('check-circle').'<div><strong>Rezervasyonunuz kaydedildi.</strong><span>Talebiniz başarıyla sisteme kaydedildi. Yönetici onayından sonra rezervasyon durumunuz kesinleşecektir.</span></div></div>';
        } elseif('unavailable'===$result){
            echo '<div class="sk-booking-notice sk-booking-notice--error">'.sk_booking_icon('alert-circle').'<span>Seçtiğiniz saat artık müsait değil. Lütfen başka bir saat seçin.</span></div>';
        } elseif('invalid'===$result){
            echo '<div class="sk-booking-notice sk-booking-notice--error">'.sk_booking_icon('alert-circle').'<div><strong>Bilgiler hatalı veya eksik.</strong><span>Lütfen ad soyad, e-posta, telefon, tarih ve saat bilgilerini kontrol edip tekrar deneyin.</span></div></div>';
        }
    }
    ?>
    <div class="sk-booking-wrap">
      <div class="sk-booking-heading"><h2>PT randevusu veya salon talebi</h2><p>Rezervasyon talebin ödeme gerektirmez. Talebin yönetici onayına gönderilir.</p></div>
      <form class="sk-booking-form" method="get" action="<?php echo esc_url(get_permalink()); ?>">
        <div class="sk-booking-field"><label for="sk-booking-type">Rezervasyon türü</label><select id="sk-booking-type" name="type"><option value="pt" <?php selected($type,'pt'); ?>>PT randevusu</option><option value="court" <?php selected($type,'court'); ?>>Salon kiralama</option></select></div>
        <div class="sk-booking-field"><label for="sk-booking-item"><?php echo 'court'===$type ? 'Salon' : 'PT programı'; ?></label><select id="sk-booking-item" name="item" required><option value="">Seçiniz</option><?php foreach($items as $item): ?><option value="<?php echo esc_attr($item->ID); ?>" <?php selected($selected_item,$item->ID); ?>><?php echo esc_html($item->post_title); ?></option><?php endforeach; ?></select></div>
        <?php if('pt'===$type): ?><div class="sk-booking-field"><label for="sk-booking-trainer">Antrenör</label><select id="sk-booking-trainer" name="trainer"><option value="0">Antrenör seçiniz</option><?php foreach($trainers as $trainer): ?><option value="<?php echo esc_attr($trainer->ID); ?>" <?php selected($selected_trainer,$trainer->ID); ?>><?php echo esc_html($trainer->post_title); ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <div class="sk-booking-field"><label for="sk-booking-date">Tarih</label><input id="sk-booking-date" type="date" name="booking_date" min="<?php echo esc_attr(wp_date('Y-m-d')); ?>" value="<?php echo esc_attr($selected_date); ?>" required></div>
        <button class="sk-button sk-button--dark" type="submit">Müsait saatleri göster <?php echo sk_booking_icon('arrow-up-right'); ?></button>
      </form>
      <?php if($selected_item && $selected_date): ?>
        <div class="sk-booking-slots"><h3>Müsait saatler</h3>
          <?php if($slots): ?>
          <form method="post" class="sk-booking-form sk-booking-customer">
            <?php wp_nonce_field('sk_create_booking','sk_booking_nonce'); ?>
            <input type="hidden" name="sk_booking_action" value="create">
            <input type="hidden" name="sk_booking_return_url" value="<?php echo esc_url(add_query_arg(array('type'=>$type,'item'=>$selected_item,'booking_date'=>$selected_date,'trainer'=>$selected_trainer),get_permalink())); ?>">
            <input type="hidden" name="booking_type" value="<?php echo esc_attr($type); ?>">
            <input type="hidden" name="item_id" value="<?php echo esc_attr($selected_item); ?>">
            <input type="hidden" name="trainer_id" value="<?php echo esc_attr($selected_trainer); ?>">
            <input type="hidden" name="booking_date" value="<?php echo esc_attr($selected_date); ?>">
            <div class="sk-booking-field"><label for="sk-booking-slot">Saat seçimi</label><select id="sk-booking-slot" name="start_time" required><option value="">Uygun saati seçin</option><?php foreach($slots as $slot): ?><option value="<?php echo esc_attr($slot['value']); ?>"><?php echo esc_html($slot['label']); ?></option><?php endforeach; ?></select></div>
            <div class="sk-booking-field"><label for="sk-customer-name">Ad soyad</label><input id="sk-customer-name" name="customer_name" type="text" maxlength="190" required></div>
            <div class="sk-booking-field"><label for="sk-customer-email">E-posta</label><input id="sk-customer-email" name="customer_email" type="email" maxlength="190" required></div>
            <div class="sk-booking-field"><label for="sk-customer-phone">Telefon</label><input id="sk-customer-phone" name="customer_phone" type="tel" maxlength="50" required></div>
            <?php if('court'===$type): ?><div class="sk-booking-field"><label for="sk-referee">Hakem hizmeti</label><select id="sk-referee" name="referee"><option value="0">Hakem istemiyorum</option><option value="1">Hakem istiyorum (maç başına +500 TL)</option></select><small>Hakemi biz ayarlarız, ücret tesiste ödenir.</small></div><?php endif; ?>
            <div class="sk-booking-field"><label for="sk-customer-note">Not (isteğe bağlı)</label><textarea id="sk-customer-note" name="customer_note" rows="3" maxlength="1000"></textarea></div>
            <button class="sk-button sk-button--primary" type="submit">Rezervasyon talebi oluştur <?php echo sk_booking_icon('arrow-up-right'); ?></button>
          </form>
          <?php else: ?><p>Bu tarihte uygun saat bulunamadı. Başka bir gün deneyebilirsiniz.</p><?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

function sk_booking_handle_submission(){
    if(!isset($_POST['sk_booking_action']) || 'create'!==sanitize_key(wp_unslash($_POST['sk_booking_action']))) return;
    if(!isset($_POST['sk_booking_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sk_booking_nonce'])),'sk_create_booking')){
        sk_booking_redirect_result('invalid');
    }

    $type=isset($_POST['booking_type']) ? sanitize_key(wp_unslash($_POST['booking_type'])) : '';
    $item_id=isset($_POST['item_id']) ? absint($_POST['item_id']) : 0;
    $trainer_id=isset($_POST['trainer_id']) ? absint($_POST['trainer_id']) : 0;
    $date=isset($_POST['booking_date']) ? sanitize_text_field(wp_unslash($_POST['booking_date'])) : '';
    $time=isset($_POST['start_time']) ? sanitize_text_field(wp_unslash($_POST['start_time'])) : '';
    $name=isset($_POST['customer_name']) ? sanitize_text_field(wp_unslash($_POST['customer_name'])) : '';
    $email=isset($_POST['customer_email']) ? sanitize_email(wp_unslash($_POST['customer_email'])) : '';
    $phone=isset($_POST['customer_phone']) ? sanitize_text_field(wp_unslash($_POST['customer_phone'])) : '';
    $note=isset($_POST['customer_note']) ? sanitize_textarea_field(wp_unslash($_POST['customer_note'])) : '';
    if('court'===(isset($_POST['booking_type'])?sanitize_key(wp_unslash($_POST['booking_type'])):'') && !empty($_POST['referee'])){ $note=trim('[Hakem istendi] '.$note); }

    if(!in_array($type,array('pt','court'),true) || !$item_id || !$name || !is_email($email) || !$phone || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || !preg_match('/^\d{2}:\d{2}$/',$time)){
        sk_booking_redirect_result('invalid');
    }
    $expected_post_type=('pt'===$type) ? 'sk_program' : 'sk_court';
    if(get_post_status($item_id)!=='publish' || get_post_type($item_id)!==$expected_post_type){
        sk_booking_redirect_result('invalid');
    }
    if('pt'===$type && $trainer_id && (get_post_status($trainer_id)!=='publish' || get_post_type($trainer_id)!=='sk_trainer')){
        sk_booking_redirect_result('invalid');
    }
    $selected_datetime=DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$time, wp_timezone());
    $now_datetime=new DateTimeImmutable('now', wp_timezone());
    if(!$selected_datetime || $selected_datetime < $now_datetime){
        sk_booking_redirect_result('invalid');
    }

    $duration=sk_booking_get_duration($type,$item_id);
    $start_ts=$selected_datetime->getTimestamp();
    $end_ts=$start_ts+$duration*60;
    $start=wp_date('H:i:s',$start_ts);
    $end=wp_date('H:i:s',$end_ts);
    $valid_slots=sk_booking_slots($type,$item_id,$trainer_id,$date);
    $valid=false;
    foreach($valid_slots as $slot){ if($slot['value']===$time){$valid=true;break;} }
    if(!$valid) sk_booking_redirect_result('unavailable');

    global $wpdb;
    $table=sk_booking_table();
    $lock_key='skbk_'.md5($type.'_'.$item_id.'_'.$date.'_'.$trainer_id);
    $lock=$wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s,5)',$lock_key));
    if((string)$lock!=='1') sk_booking_redirect_result('unavailable');

    $conflict=$wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $table
         WHERE booking_date=%s AND status IN ('pending','confirmed')
         AND (
            (booking_type=%s AND item_id=%d AND start_time < %s AND end_time > %s)
            OR (%d > 0 AND trainer_id=%d AND start_time < %s AND end_time > %s)
         )",
        $date,$type,$item_id,$end,$start,('pt'===$type?1:0),$trainer_id,$end,$start
    ));

    if((int)$conflict>0){
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock_key));
        sk_booking_redirect_result('unavailable');
    }

    $code='SK'.strtoupper(wp_generate_password(10,false,false));
    $inserted=$wpdb->insert($table,array(
        'booking_code'=>$code,'booking_type'=>$type,'item_id'=>$item_id,
        'trainer_id'=>('pt'===$type?$trainer_id:0),
        'customer_name'=>$name,'customer_email'=>$email,'customer_phone'=>$phone,
        'booking_date'=>$date,'start_time'=>$start,'end_time'=>$end,
        'status'=>'pending','customer_note'=>$note,'created_at'=>current_time('mysql')
    ),array('%s','%s','%d','%d','%s','%s','%s','%s','%s','%s','%s','%s','%s'));

    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)',$lock_key));
    if(!$inserted) sk_booking_redirect_result('invalid');

    $admin_email=get_option('admin_email');
    $subject='Yeni rezervasyon talebi: '.$code;
    $message="Yeni rezervasyon talebi alındı.\nKod: $code\nTür: $type\nHizmet/Salon: ".get_the_title($item_id)."\nTarih: $date\nSaat: $start - $end\nAd Soyad: $name\nE-posta: $email\nTelefon: $phone";
    wp_mail($admin_email,$subject,$message);

    sk_booking_redirect_result('success');
}

function sk_booking_redirect_result($result){
    $url='';
    if(isset($_POST['sk_booking_return_url'])){
        $candidate=esc_url_raw(wp_unslash($_POST['sk_booking_return_url']));
        $url=wp_validate_redirect($candidate,'');
    }
    if(!$url){
        $candidate=wp_get_referer();
        if($candidate) $url=wp_validate_redirect($candidate,'');
    }
    if(!$url){
        $page_id=get_queried_object_id();
        $url=$page_id ? get_permalink($page_id) : home_url('/');
    }
    $url=remove_query_arg('booking_result',$url);
    wp_safe_redirect(add_query_arg('booking_result',$result,$url));
    exit;
}
