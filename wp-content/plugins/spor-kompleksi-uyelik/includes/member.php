<?php
if (!defined('ABSPATH')) exit;

function sk_member_icon($name){
    $paths=array(
      'user'=>'<path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="8" r="4"></circle>',
      'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path>',
      'clock'=>'<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
      'check'=>'<path d="m5 12 4 4L19 6"></path>',
      'arrow'=>'<path d="M7 17 17 7M7 7h10v10"></path>',
      'logout'=>'<path d="M10 17l5-5-5-5M15 12H3"></path><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"></path>',
      'activity'=>'<path d="M22 12h-4l-3 9L9 3l-3 9H2"></path>',
      'shield'=>'<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"></path>',
      'edit'=>'<path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"></path>'
    );
    if(!isset($paths[$name])) return '';
    return '<svg class="skm-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths[$name].'</svg>';
}
function sk_member_redirect($status){
    $url=wp_get_referer();
    if(!$url) $url=get_permalink();
    $url=remove_query_arg(array('skm_status','skm_mode'),$url);
    wp_safe_redirect(add_query_arg('skm_status',$status,$url));
    exit;
}
function sk_member_handle_actions(){
    if(!isset($_POST['skm_action'])) return;
    $action=sanitize_key(wp_unslash($_POST['skm_action']));
    if($action==='register'){
        if(!isset($_POST['skm_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['skm_nonce'])),'skm_register')) sk_member_redirect('security');
        $name=sanitize_text_field(wp_unslash($_POST['full_name'] ?? ''));
        $email=sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $phone=sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
        $pass=(string)wp_unslash($_POST['password'] ?? '');
        if(!$name || !is_email($email) || strlen($pass)<8) sk_member_redirect('register_invalid');
        if(email_exists($email) || username_exists($email)) sk_member_redirect('exists');
        $uid=wp_insert_user(array('user_login'=>$email,'user_email'=>$email,'user_pass'=>$pass,'display_name'=>$name,'first_name'=>$name,'role'=>'subscriber'));
        if(is_wp_error($uid)) sk_member_redirect('register_invalid');
        update_user_meta($uid,'sk_member_phone',$phone);
        wp_set_current_user($uid);
        wp_set_auth_cookie($uid,true,is_ssl());
        sk_member_redirect('registered');
    }
    if($action==='login'){
        if(!isset($_POST['skm_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['skm_nonce'])),'skm_login')) sk_member_redirect('security');
        $creds=array(
          'user_login'=>sanitize_text_field(wp_unslash($_POST['login'] ?? '')),
          'user_password'=>(string)wp_unslash($_POST['password'] ?? ''),
          'rememberme'=>!empty($_POST['remember'])
        );
        $user=wp_signon($creds,is_ssl());
        if(is_wp_error($user)) sk_member_redirect('login_invalid');
        sk_member_redirect('logged_in');
    }
    if($action==='profile'){
        if(!is_user_logged_in() || !isset($_POST['skm_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['skm_nonce'])),'skm_profile')) sk_member_redirect('security');
        $uid=get_current_user_id();
        $name=sanitize_text_field(wp_unslash($_POST['full_name'] ?? ''));
        $email=sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $phone=sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
        if(!$name || !is_email($email) || (email_exists($email) && email_exists($email)!==$uid)) sk_member_redirect('profile_invalid');
        $updated=wp_update_user(array('ID'=>$uid,'display_name'=>$name,'first_name'=>$name,'user_email'=>$email));
        if(is_wp_error($updated)) sk_member_redirect('profile_invalid');
        update_user_meta($uid,'sk_member_phone',$phone);
        if(!empty($_FILES['sk_member_avatar']['name'])){
            if(!function_exists('wp_handle_upload')) require_once ABSPATH.'wp-admin/includes/file.php';
            $file=$_FILES['sk_member_avatar'];
            if(!empty($file['size']) && (int)$file['size'] > 2*1024*1024) sk_member_redirect('avatar_too_large');
            $checked=wp_check_filetype_and_ext($file['tmp_name'],$file['name']);
            $allowed=array('jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp');
            if(empty($checked['type']) || !in_array($checked['type'],$allowed,true)) sk_member_redirect('avatar_invalid');
            $upload=wp_handle_upload($file,array('test_form'=>false,'mimes'=>$allowed));
            if(!empty($upload['error'])) sk_member_redirect('avatar_invalid');
            if(!empty($upload['url'])) update_user_meta($uid,'sk_member_avatar_url',esc_url_raw($upload['url']));
        }
        sk_member_redirect('profile_saved');
    }
    if($action==='cancel_booking'){
        if(!is_user_logged_in() || !isset($_POST['skm_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['skm_nonce'])),'skm_cancel_booking')) sk_member_redirect('security');
        global $wpdb;
        $table=$wpdb->prefix.'sc_bookings';
        $id=absint($_POST['booking_id'] ?? 0);
        $user=wp_get_current_user();
        $row=$wpdb->get_row($wpdb->prepare("SELECT id,status FROM $table WHERE id=%d AND customer_email=%s",$id,$user->user_email));
        if(!$row || $row->status!=='pending') sk_member_redirect('cancel_failed');
        $wpdb->update($table,array('status'=>'cancelled'),array('id'=>$id),array('%s'),array('%d'));
        sk_member_redirect('cancelled');
    }
}
function sk_member_notice(){
    $status=sanitize_key(wp_unslash($_GET['skm_status'] ?? ''));
    $messages=array(
      'registered'=>array('success','Hesabınız oluşturuldu. Hoş geldiniz.'),
      'logged_in'=>array('success','Başarıyla giriş yaptınız.'),
      'profile_saved'=>array('success','Profil bilgileriniz güncellendi.'),
      'cancelled'=>array('success','Rezervasyon talebiniz iptal edildi.'),
      'login_invalid'=>array('error','E-posta veya şifre hatalı. Lütfen tekrar deneyin.'),
      'register_invalid'=>array('error','Bilgiler hatalı. Adınızı, e-posta adresinizi ve en az 8 karakterli şifrenizi kontrol edin.'),
      'exists'=>array('error','Bu e-posta adresiyle kayıtlı bir hesap zaten var.'),
      'profile_invalid'=>array('error','Profil bilgileri geçersiz veya e-posta başka bir hesapta kullanılıyor.'),
      'avatar_too_large'=>array('error','Profil fotoğrafı en fazla 2 MB olabilir.'),
      'avatar_invalid'=>array('error','Profil fotoğrafı JPG, PNG veya WEBP olmalıdır.'),
      'cancel_failed'=>array('error','Bu rezervasyon iptal edilemiyor. Yalnızca bekleyen talepler iptal edilebilir.'),
      'security'=>array('error','Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.')
    );
    if(isset($messages[$status])){
        $kind=$messages[$status][0];
        echo '<div class="skm-notice skm-notice--'.esc_attr($kind).'">'.sk_member_icon($kind==='success'?'check':'shield').'<span>'.esc_html($messages[$status][1]).'</span></div>';
    }
}
function sk_member_portal_shortcode(){
    ob_start();
    echo '<div class="skm-shell">';
    sk_member_notice();
    if(!is_user_logged_in()){ sk_member_auth_view(); }
    else { sk_member_dashboard_view(); }
    echo '</div>';
    return ob_get_clean();
}
function sk_member_auth_view(){
    $mode=sanitize_key(wp_unslash($_GET['skm_mode'] ?? 'login'));
    if(!in_array($mode,array('login','register'),true)) $mode='login';
    $base=remove_query_arg(array('skm_mode','skm_status'));
    $login_url=add_query_arg('skm_mode','login',$base);
    $register_url=add_query_arg('skm_mode','register',$base);
    ?>
    <div class="skm-page">
      <header class="skm-page-head">
        <div class="skm-wrap">
          <h1>Hesabım</h1>
          <p>Randevularını ve salon rezervasyonlarını buradan takip edebilirsin.</p>
        </div>
      </header>
      <div class="skm-wrap skm-page-body">
        <div class="skm-page-main">
          <nav class="skm-tabs" aria-label="Giriş veya kayıt">
            <a href="<?php echo esc_url($login_url); ?>" class="<?php echo $mode==='login'?'is-active':''; ?>" <?php echo $mode==='login'?'aria-current="page"':''; ?>>Giriş yap</a>
            <a href="<?php echo esc_url($register_url); ?>" class="<?php echo $mode==='register'?'is-active':''; ?>" <?php echo $mode==='register'?'aria-current="page"':''; ?>>Üye ol</a>
          </nav>
          <?php if($mode==='register'): ?>
            <h2>Yeni üyelik</h2>
            <p class="skm-muted">Bilgilerini gir, hesabın hemen açılsın. Üyelik ücretsizdir.</p>
            <form method="post" class="skm-form skm-form--row skm-form--register"><?php wp_nonce_field('skm_register','skm_nonce'); ?><input type="hidden" name="skm_action" value="register">
              <div class="skm-field"><label for="skm-r-name">Ad soyad</label><input id="skm-r-name" name="full_name" type="text" autocomplete="name" required></div>
              <div class="skm-field"><label for="skm-r-phone">Telefon <span class="skm-optional">(isteğe bağlı)</span></label><input id="skm-r-phone" name="phone" type="tel" autocomplete="tel" placeholder="05xx xxx xx xx"></div>
              <div class="skm-field"><label for="skm-r-email">E-posta adresi</label><input id="skm-r-email" name="email" type="email" autocomplete="email" required></div>
              <div class="skm-field"><label for="skm-r-pass">Şifre <span class="skm-optional">(en az 8 karakter)</span></label><input id="skm-r-pass" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
              <div class="skm-field skm-field--btn"><button class="skm-submit" type="submit">Üyeliği oluştur</button></div>
            </form>
            <p class="skm-switch">Zaten üye misin? <a href="<?php echo esc_url($login_url); ?>">Giriş yap</a></p>
          <?php else: ?>
            <h2>Giriş yap</h2>
            <p class="skm-muted">Kayıt olurken kullandığın e-posta ve şifreyle giriş yap.</p>
            <form method="post" class="skm-form skm-form--row skm-form--login"><?php wp_nonce_field('skm_login','skm_nonce'); ?><input type="hidden" name="skm_action" value="login">
              <div class="skm-field"><label for="skm-l-email">E-posta adresi</label><input id="skm-l-email" name="login" type="text" autocomplete="username" required></div>
              <div class="skm-field"><label for="skm-l-pass">Şifre</label><input id="skm-l-pass" name="password" type="password" autocomplete="current-password" required></div>
              <label class="skm-check"><input name="remember" type="checkbox" value="1"> Beni hatırla</label>
              <div class="skm-field skm-field--btn"><button class="skm-submit" type="submit">Giriş yap</button></div>
            </form>
            <p class="skm-switch">Hesabın yok mu? <a href="<?php echo esc_url($register_url); ?>">Üye ol</a></p>
          <?php endif; ?>
        </div>
        <aside class="skm-page-aside">
          <h2>Üyelikle neler yapabilirsin?</h2>
          <ul class="skm-perk-list">
            <li><?php echo sk_member_icon('check'); ?>Rezervasyonlarını ve onay durumlarını görürsün.</li>
            <li><?php echo sk_member_icon('check'); ?>Onay bekleyen taleplerini iptal edebilirsin.</li>
            <li><?php echo sk_member_icon('check'); ?>Antrenörünün özgeçmiş ve sertifikalarına ulaşırsın.</li>
            <li><?php echo sk_member_icon('check'); ?>İletişim bilgilerini ve fotoğrafını güncelleyebilirsin.</li>
          </ul>
          <p class="skm-aside-note">Üye olmadan da <a href="<?php echo esc_url(home_url('/rezervasyon/')); ?>">rezervasyon yapabilirsin</a>. Üyelik sadece takibi kolaylaştırır.</p>
        </aside>
      </div>
    </div>
    <?php
}
function sk_member_dashboard_view(){
    $user=wp_get_current_user();
    $name=$user->first_name ?: $user->display_name;
    $phone=get_user_meta($user->ID,'sk_member_phone',true);
    global $wpdb;
    $table=$wpdb->prefix.'sc_bookings';
    $has_table=$wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s",$table))===$table;
    $rows=$has_table?$wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE customer_email=%s ORDER BY booking_date DESC,start_time DESC LIMIT 100",$user->user_email)):array();
    $total=count($rows); $pending=0; $confirmed=0; $upcoming=0;
    $upcoming_rows=array();
    foreach($rows as $r){
        if($r->status==='pending')$pending++;
        if($r->status==='confirmed')$confirmed++;
        if(in_array($r->status,array('pending','confirmed'),true) && $r->booking_date>=wp_date('Y-m-d')){
            $upcoming++;
            $upcoming_rows[]=$r;
        }
    }
    $initial=mb_substr($name,0,1);
    $avatar_url=esc_url(get_user_meta($user->ID,'sk_member_avatar_url',true));
    $avatar_html=$avatar_url ? '<img src="'.esc_url($avatar_url).'" alt="Profil fotoğrafı">' : esc_html(mb_strtoupper($initial));
    $detail_id=absint($_GET['booking_detail'] ?? 0);
    $detail_row=null;
    if($detail_id && $has_table){
        $detail_row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d AND customer_email=%s",$detail_id,$user->user_email));
    }
    $detail_back=remove_query_arg('booking_detail',get_permalink());
    $pt_bookings=array();
    $trainer_ids=array();
    foreach($upcoming_rows as $booking){
        if($booking->booking_type==='pt'){
            $pt_bookings[]=$booking;
            if(!empty($booking->trainer_id)) $trainer_ids[]=(int)$booking->trainer_id;
        }
    }
    $trainer_ids=array_values(array_unique($trainer_ids));
    ?>
    <div class="skm-dashboard">
      <aside class="skm-sidebar">
        <a class="skm-brand" href="<?php echo esc_url(home_url('/')); ?>">Umutgym<small>Spor kompleksi</small></a>
        <div class="skm-side-label">ÜYE MENÜSÜ</div>
        <a class="skm-side-link is-active" href="#overview"><?php echo sk_member_icon('activity'); ?> Genel bakış</a>
        <a class="skm-side-link" href="#reservations"><?php echo sk_member_icon('calendar'); ?> Rezervasyonlar</a>
        <a class="skm-side-link" href="#profile"><?php echo sk_member_icon('user'); ?> Profilim</a>
        <div class="skm-side-bottom"><div class="skm-side-user"><span class="skm-avatar"><?php echo $avatar_html; ?></span><span><strong><?php echo esc_html($name); ?></strong><small>Üye</small></span></div><a class="skm-logout" href="<?php echo esc_url(wp_logout_url(get_permalink())); ?>"><?php echo sk_member_icon('logout'); ?> Çıkış yap</a></div>
      </aside>
      <main class="skm-main">
        <header class="skm-topbar"><div><strong>Üye paneli</strong></div><a class="skm-site-link" href="<?php echo esc_url(home_url('/')); ?>">Siteye dön <?php echo sk_member_icon('arrow'); ?></a></header>
        <section class="skm-welcome" id="overview"><div><span class="skm-eyebrow">KİŞİSEL ALANIN</span><h1>Merhaba, <?php echo esc_html($name); ?>.</h1><p>Randevularını ve salon rezervasyonlarını buradan takip edebilirsin.</p></div></section>
        <section class="skm-stats">
          <article class="skm-stat skm-stat--dark"><span class="skm-stat-icon"><?php echo sk_member_icon('calendar'); ?></span><span class="skm-stat-label">TOPLAM REZERVASYON</span><strong><?php echo esc_html($total); ?></strong><small>Tüm zamanlar</small></article>
          <article class="skm-stat"><span class="skm-stat-icon"><?php echo sk_member_icon('clock'); ?></span><span class="skm-stat-label">BEKLEYEN TALEP</span><strong><?php echo esc_html($pending); ?></strong><small>Onay bekliyor</small></article>
          <article class="skm-stat"><span class="skm-stat-icon"><?php echo sk_member_icon('check'); ?></span><span class="skm-stat-label">ONAYLANAN</span><strong><?php echo esc_html($confirmed); ?></strong><small>Kesinleşmiş rezervasyon</small></article>
        </section>
        <?php if($detail_id): ?>
          <?php if($detail_row): $detail_title=get_the_title($detail_row->item_id); $detail_statuses=array('pending'=>'Onay bekliyor','confirmed'=>'Onaylandı','cancelled'=>'İptal edildi','completed'=>'Tamamlandı'); ?>
            <section class="skm-booking-detail" id="booking-detail">
              <div class="skm-detail-head"><div><span class="skm-eyebrow">REZERVASYON / <?php echo esc_html($detail_row->booking_code); ?></span><h2>Rezervasyon detayı</h2></div><a class="skm-outline-btn" href="<?php echo esc_url($detail_back); ?>">← Panele dön</a></div>
              <div class="skm-detail-card">
                <div class="skm-detail-main"><span class="skm-detail-type"><?php echo esc_html($detail_row->booking_type==='pt'?'PT randevusu':'Salon rezervasyonu'); ?></span><h3><?php echo esc_html($detail_title?:'Hizmet kaydı'); ?></h3><p>Rezervasyon kodu: <strong><?php echo esc_html($detail_row->booking_code); ?></strong></p></div>
                <span class="skm-status <?php echo esc_attr('skm-status--'.sanitize_html_class($detail_row->status)); ?>"><?php echo esc_html($detail_statuses[$detail_row->status]??$detail_row->status); ?></span>
                <div class="skm-detail-grid">
                  <div><span>TARİH</span><strong><?php echo esc_html(wp_date('d.m.Y',strtotime($detail_row->booking_date))); ?></strong></div>
                  <div><span>SAAT</span><strong><?php echo esc_html(substr($detail_row->start_time,0,5).' – '.substr($detail_row->end_time,0,5)); ?></strong></div>
                  <div><span>REZERVASYON TÜRÜ</span><strong><?php echo esc_html($detail_row->booking_type==='pt'?'PT randevusu':'Salon kiralama'); ?></strong></div>
                  <div><span>OLUŞTURULMA TARİHİ</span><strong><?php echo esc_html(wp_date('d.m.Y H:i',strtotime($detail_row->created_at))); ?></strong></div>
                  <?php if($detail_row->trainer_id): ?><div><span>ANTRENÖR</span><strong><?php echo esc_html(get_the_title($detail_row->trainer_id)?:'—'); ?></strong></div><?php endif; ?>
                  <div><span>İLETİŞİM</span><strong><?php echo esc_html($detail_row->customer_email); ?><br><?php echo esc_html($detail_row->customer_phone); ?></strong></div>
                </div>
                <?php if(!empty($detail_row->customer_note)): ?><div class="skm-detail-note"><span>ÜYE NOTU</span><p><?php echo esc_html($detail_row->customer_note); ?></p></div><?php endif; ?>
                <?php if($detail_row->status==='pending'): ?><form method="post" class="skm-detail-actions"><?php wp_nonce_field('skm_cancel_booking','skm_nonce'); ?><input type="hidden" name="skm_action" value="cancel_booking"><input type="hidden" name="booking_id" value="<?php echo esc_attr($detail_row->id); ?>"><button class="skm-detail-cancel" type="submit" onclick="return confirm('Bu rezervasyon talebini iptal etmek istiyor musunuz?')">Rezervasyon talebini iptal et</button></form><?php endif; ?>
              </div>
            </section>
          <?php else: ?><div class="skm-notice skm-notice--error">Bu rezervasyon bulunamadı veya hesabınıza ait değil.</div><?php endif; ?>
        <?php endif; ?>
        <section class="skm-upcoming-section">
          <div class="skm-section-head"><div><span class="skm-eyebrow">TAKVİMİN</span><h2>Yaklaşan rezervasyonlar</h2></div><span class="skm-upcoming-count"><?php echo esc_html($upcoming); ?> AKTİF PLAN</span></div>
          <?php if($upcoming_rows): ?><div class="skm-upcoming-grid">
            <?php foreach(array_slice($upcoming_rows,0,3) as $up): $up_title=get_the_title($up->item_id); ?>
              <a class="skm-upcoming-card" href="<?php echo esc_url(add_query_arg('booking_detail',$up->id,get_permalink()).'#booking-detail'); ?>">
                <div class="skm-upcoming-date"><strong><?php echo esc_html(wp_date('d',strtotime($up->booking_date))); ?></strong><span><?php echo esc_html(strtoupper(wp_date('M',strtotime($up->booking_date)))); ?></span></div>
                <div class="skm-upcoming-info"><span class="skm-eyebrow"><?php echo esc_html($up->booking_type==='pt'?'PT randevusu':'Salon rezervasyonu'); ?></span><h3><?php echo esc_html($up_title?:'Rezervasyon'); ?></h3><p><?php echo sk_member_icon('clock'); ?> <?php echo esc_html(wp_date('l',strtotime($up->booking_date))); ?> · <?php echo esc_html(substr($up->start_time,0,5).' – '.substr($up->end_time,0,5)); ?></p></div>
                <span class="skm-status <?php echo esc_attr('skm-status--'.sanitize_html_class($up->status)); ?>"><?php echo esc_html($up->status==='pending'?'Onay bekliyor':'Onaylandı'); ?></span>

              </a>
            <?php endforeach; ?>
          </div><?php else: ?><div class="skm-upcoming-empty"><?php echo sk_member_icon('calendar'); ?><span>Yaklaşan bir rezervasyonun bulunmuyor.</span><a href="<?php echo esc_url(home_url('/rezervasyon/')); ?>">Yeni rezervasyon oluştur <?php echo sk_member_icon('arrow'); ?></a></div><?php endif; ?>
        </section>
        <?php if($pt_bookings): ?>
        <section class="skm-coach-section">
          <div class="skm-section-head"><div><span class="skm-eyebrow">ANTRENMAN DENEYİMİN</span><h2>Programın ve antrenörün</h2></div></div>
          <div class="skm-coach-grid">
            <?php foreach(array_slice($pt_bookings,0,3) as $pt): $program_title=get_the_title($pt->item_id); $program_type=get_post_meta($pt->item_id,'sk_program_type',true); $program_days=get_post_meta($pt->item_id,'sk_program_days',true); $program_package=get_post_meta($pt->item_id,'sk_program_package',true); $program_duration=get_post_meta($pt->item_id,'sk_program_duration',true); ?>
              <article class="skm-program-card">
                <div class="skm-program-card-head"><span class="skm-eyebrow">PT PROGRAMIN</span><span class="skm-program-tag"><?php echo esc_html($program_type?:'PT'); ?></span></div>
                <h3><?php echo esc_html($program_title?:'Antrenman programı'); ?></h3>
                <div class="skm-program-meta">
                  <?php if($program_duration): ?><span><?php echo esc_html($program_duration); ?> dakika / seans</span><?php endif; ?>
                  <?php if($program_days): ?><span>Günler: <?php echo esc_html($program_days); ?></span><?php endif; ?>
                  <?php if($program_package): ?><span>Paket: <?php echo esc_html($program_package); ?></span><?php endif; ?>
                </div>
                <div class="skm-program-next"><span>SONRAKİ RANDEVU</span><strong><?php echo esc_html(wp_date('d.m.Y',strtotime($pt->booking_date)).' · '.substr($pt->start_time,0,5)); ?></strong></div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if($trainer_ids): ?><div class="skm-coach-list">
            <?php foreach($trainer_ids as $trainer_id): $trainer_post=get_post($trainer_id); if(!$trainer_post || $trainer_post->post_status!=='publish') continue; $trainer_specialty=get_post_meta($trainer_id,'sk_trainer_specialty',true); $trainer_title=get_post_meta($trainer_id,'sk_trainer_title',true); $trainer_exp=get_post_meta($trainer_id,'sk_trainer_experience',true); $trainer_bio=get_post_meta($trainer_id,'sk_trainer_bio',true); $trainer_cert=get_post_meta($trainer_id,'sk_trainer_certificates',true); ?>
              <article class="skm-coach-card">
                <div class="skm-coach-photo"><?php if(has_post_thumbnail($trainer_id)){echo get_the_post_thumbnail($trainer_id,'medium');}else{echo '<span>'.esc_html(mb_strtoupper(mb_substr($trainer_post->post_title,0,1))).'</span>';} ?></div>
                <div class="skm-coach-content"><span class="skm-eyebrow">SANA ATANAN ANTRENÖR</span><h3><?php echo esc_html($trainer_post->post_title); ?></h3><?php if($trainer_title): ?><p class="skm-coach-role"><?php echo esc_html($trainer_title); ?></p><?php endif; ?><?php if($trainer_specialty): ?><p><?php echo esc_html($trainer_specialty); ?></p><?php endif; ?><?php if($trainer_exp): ?><small><?php echo esc_html($trainer_exp); ?> yıl deneyim</small><?php endif; ?><?php if($trainer_bio): ?><details class="skm-coach-more"><summary>Özgeçmişi görüntüle</summary><p><?php echo esc_html($trainer_bio); ?></p></details><?php endif; ?><?php if($trainer_cert): ?><details class="skm-coach-more"><summary>Sertifika ve belgeler</summary><p><?php echo esc_html($trainer_cert); ?></p></details><?php endif; ?></div>
              </article>
            <?php endforeach; ?>
          </div><?php endif; ?>
        </section>
        <?php endif; ?>
        <section class="skm-section" id="reservations"><div class="skm-section-head"><div><span class="skm-eyebrow">GEÇMİŞ VE TÜM TALEPLER</span><h2>Rezervasyonların</h2></div><a class="skm-outline-btn" href="<?php echo esc_url(home_url('/rezervasyon/')); ?>">Yeni rezervasyon <?php echo sk_member_icon('arrow'); ?></a></div>
          <?php if($rows): ?><div class="skm-table-wrap"><table class="skm-table"><thead><tr><th>HİZMET / SALON</th><th>TARİH</th><th>SAAT</th><th>DURUM</th><th>İŞLEM</th></tr></thead><tbody>
          <?php foreach($rows as $r): $title=get_the_title($r->item_id); $status_labels=array('pending'=>'Onay bekliyor','confirmed'=>'Onaylandı','cancelled'=>'İptal edildi','completed'=>'Tamamlandı'); $status_class='skm-status--'.sanitize_html_class($r->status); ?>
          <tr><td><a class="skm-table-detail-link" href="<?php echo esc_url(add_query_arg('booking_detail',$r->id,get_permalink()).'#booking-detail'); ?>"><strong><?php echo esc_html($title?:'Hizmet kaydı'); ?></strong><small><?php echo esc_html($r->booking_type==='pt'?'PT RANDEVUSU':'SALON REZERVASYONU'); ?> · <?php echo esc_html($r->booking_code); ?></small></a></td><td><?php echo esc_html(wp_date('d.m.Y',strtotime($r->booking_date))); ?></td><td><?php echo esc_html(substr($r->start_time,0,5).' – '.substr($r->end_time,0,5)); ?></td><td><span class="skm-status <?php echo esc_attr($status_class); ?>"><?php echo esc_html($status_labels[$r->status]??$r->status); ?></span></td><td><?php if($r->status==='pending'): ?><form method="post" class="skm-inline-form"><?php wp_nonce_field('skm_cancel_booking','skm_nonce'); ?><input type="hidden" name="skm_action" value="cancel_booking"><input type="hidden" name="booking_id" value="<?php echo esc_attr($r->id); ?>"><button class="skm-text-btn" type="submit" onclick="return confirm('Bu rezervasyon talebini iptal etmek istiyor musunuz?')">İptal et</button></form><?php else: ?><span class="skm-dash">—</span><?php endif; ?></td></tr>
          <?php endforeach; ?></tbody></table></div><?php else: ?><div class="skm-empty"><span><?php echo sk_member_icon('calendar'); ?></span><strong>Henüz rezervasyonun yok.</strong><p>İlk antrenmanını veya salon rezervasyonunu oluşturarak başlayabilirsin.</p><a class="skm-submit skm-empty-btn" href="<?php echo esc_url(home_url('/rezervasyon/')); ?>">Rezervasyon oluştur</a></div><?php endif; ?>
        </section>
        <section class="skm-profile-section" id="profile"><div class="skm-section-head"><div><span class="skm-eyebrow">HESAP AYARLARI</span><h2>Profil bilgileri</h2></div></div><div class="skm-profile-card"><div class="skm-profile-intro"><span class="skm-avatar skm-avatar--large"><?php echo $avatar_html; ?></span><div><strong><?php echo esc_html($name); ?></strong><span><?php echo esc_html($user->user_email); ?></span><small>ÜYELİK PROFİLİ</small></div></div><form method="post" enctype="multipart/form-data" class="skm-profile-form"><?php wp_nonce_field('skm_profile','skm_nonce'); ?><input type="hidden" name="skm_action" value="profile"><label>Ad soyad<input name="full_name" value="<?php echo esc_attr($name); ?>" required></label><label>E-posta<input type="email" name="email" value="<?php echo esc_attr($user->user_email); ?>" required></label><label>Telefon<input name="phone" type="tel" value="<?php echo esc_attr($phone); ?>"></label><label class="skm-avatar-upload">Profil fotoğrafı <span>JPG, PNG veya WEBP · Maksimum 2 MB</span><input name="sk_member_avatar" type="file" accept="image/jpeg,image/png,image/webp"></label><button class="skm-submit" type="submit">Değişiklikleri kaydet</button></form></div></section>
        <footer class="skm-footer"><span>Umutgym Spor Kompleksi</span><span>Sorun yaşarsan resepsiyona danışabilirsin.</span></footer>
      </main>
    </div>
    <?php
}
