<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function sk_child_enqueue_assets() {
    wp_enqueue_style('spor-kompleksi-child', get_stylesheet_uri(), array(), wp_get_theme()->get('Version'));
    wp_enqueue_style('spor-kompleksi-design', get_stylesheet_directory_uri() . '/assets/css/site.css', array('spor-kompleksi-child'), '2.4.2');
}
add_action('wp_enqueue_scripts', 'sk_child_enqueue_assets', 20);

function sk_child_card_excerpt($post_id, $words = 18) {
    $post = get_post($post_id);
    if (!$post) return '';
    $source = has_excerpt($post_id) ? get_the_excerpt($post_id) : $post->post_content;
    return wp_trim_words(wp_strip_all_tags(strip_shortcodes($source)), $words);
}

function sk_child_meta($post_id, $key, $fallback = '') {
    $value = get_post_meta($post_id, $key, true);
    return ($value !== '' && $value !== null) ? $value : $fallback;
}

function sk_child_booking_url($type, $post_id) {
    return add_query_arg(array('type' => $type, 'item' => absint($post_id)), home_url('/rezervasyon/'));
}

function sk_child_trainer_week($trainer_id, $days = 7) {
    global $wpdb;
    if (!function_exists('sk_booking_table') || !function_exists('sk_booking_get_schedule')) return array();
    $tz    = wp_timezone();
    $table = sk_booking_table();
    $now   = new DateTimeImmutable('now', $tz);
    $out   = array();
    for ($i = 0; $i < $days; $i++) {
        $day  = $now->setTime(0, 0)->modify("+$i day");
        $date = $day->format('Y-m-d');
        $schedule = sk_booking_get_schedule($date);
        if (!$schedule) { $out[] = array('date' => $day, 'slots' => array()); continue; }
        $booked = $wpdb->get_results($wpdb->prepare(
            "SELECT start_time,end_time FROM $table WHERE trainer_id=%d AND booking_date=%s AND status IN ('pending','confirmed')",
            $trainer_id, $date
        ));
        $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $schedule->start_time, $tz);
        $end   = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' ' . $schedule->end_time, $tz);
        $step  = max(30, (int) $schedule->slot_minutes);
        $slots = array();
        for ($t = $start; $t < $end; $t = $t->modify("+$step minutes")) {
            if ($t <= $now) continue;
            $s = $t->format('H:i:s');
            $e = $t->modify("+$step minutes")->format('H:i:s');
            $busy = false;
            foreach ($booked as $b) { if ($b->start_time < $e && $b->end_time > $s) { $busy = true; break; } }
            $slots[] = array('time' => $t->format('H:i'), 'busy' => $busy);
        }
        $out[] = array('date' => $day, 'slots' => $slots);
    }
    return $out;
}

function sk_child_render_trainer_calendar($trainer_id) {
    $week = sk_child_trainer_week($trainer_id);
    if (!$week) return;
    $base = add_query_arg(array('type' => 'pt', 'trainer' => absint($trainer_id)), home_url('/rezervasyon/'));
    echo '<section class="sk-calendar" aria-labelledby="sk-calendar-title">';
    echo '<h2 id="sk-calendar-title">Online takvim</h2>';
    echo '<p class="sk-calendar__note">Önümüzdeki 7 gün. Boş bir saate tıklayınca rezervasyon formu o gün için açılır.</p>';
    echo '<div class="sk-calendar__days">';
    foreach ($week as $d) {
        $date = $d['date'];
        echo '<div class="sk-calendar__day"><strong>' . esc_html(wp_date('l', $date->getTimestamp())) . '<small>' . esc_html(wp_date('j F', $date->getTimestamp())) . '</small></strong><div class="sk-calendar__slots">';
        if (!$d['slots']) {
            echo '<span class="sk-calendar__empty">Bugün için boş saat kalmadı.</span>';
        }
        foreach ($d['slots'] as $slot) {
            if ($slot['busy']) {
                echo '<span class="sk-slot" title="Dolu">' . esc_html($slot['time']) . '<span class="screen-reader-text"> (dolu)</span></span>';
            } else {
                $url = add_query_arg('booking_date', $date->format('Y-m-d'), $base);
                echo '<a class="sk-slot" href="' . esc_url($url) . '">' . esc_html($slot['time']) . '<span class="screen-reader-text"> (boş, rezervasyon yap)</span></a>';
            }
        }
        echo '</div></div>';
    }
    echo '</div><div class="sk-calendar__legend"><span><i style="background:#eef8d6;border:1px solid #cfe7a0"></i>Boş</span><span><i style="background:#eceae6"></i>Dolu</span></div>';
    echo '</section>';
}

function sk_child_archive_order($q) {
    if (is_admin() || !$q->is_main_query()) return;
    if ($q->is_post_type_archive(array('sk_program','sk_trainer','sk_court','sk_facility'))) {
        $q->set('orderby', array('menu_order' => 'ASC', 'title' => 'ASC'));
        $q->set('posts_per_page', -1);
    }
}
add_action('pre_get_posts', 'sk_child_archive_order');

function sk_child_body_class($classes) {
    if (is_page('hesabim')) $classes[] = 'sk-account-page';
    return $classes;
}
add_filter('body_class', 'sk_child_body_class');

function sk_child_home_defaults() {
    return array(
        'hero_show'      => true,
        'hero_title'     => 'Kendi temponda çalış, takımınla sahaya çık.',
        'hero_text'      => "Umutgym'de birebir ve grup PT dersleri, saatlik kiralanan basketbol ve voleybol salonları var. Duş, soyunma odası, otopark ve kafe de aynı binada.",
        'hero_btn1_text' => 'PT derslerine bak',
        'hero_btn1_url'  => '/pt-programlari/',
        'hero_btn2_text' => 'Salon kirala',
        'hero_btn2_url'  => '/rezervasyon/',
        'hero_image'     => 'https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=1800&q=80',

        'strip_show'     => true,
        'strip_1_label'  => 'Çalışma saatleri', 'strip_1_value' => 'Her gün 08:00 – 22:00',
        'strip_2_label'  => 'Salonlar',         'strip_2_value' => '2 basketbol, 1 voleybol',
        'strip_3_label'  => 'Rezervasyon',      'strip_3_value' => 'Online, ödeme gerekmez',
        'strip_link_text'=> 'Üye girişi / kayıt', 'strip_link_url' => '/hesabim/',

        'programs_show'  => true,
        'programs_title' => 'PT dersleri',
        'programs_text'  => 'Tek başına çalışmak isteyenler için birebir dersler, motivasyonu grupta bulanlar için küçük gruplar. Paketleri ve seans ücretlerini her programın sayfasında bulabilirsin.',
        'programs_count' => 6,

        'trainers_show'  => true,
        'trainers_title' => 'Antrenörlerimiz',
        'trainers_text'  => 'Hepsinin sertifikaları ve özgeçmişleri profil sayfalarında. Uygun gün ve saatleri görüp doğrudan randevu isteyebilirsin.',
        'trainers_count' => 4,

        'courts_show'    => true,
        'courts_title'   => 'Salon kiralama',
        'courts_text'    => 'İki basketbol ve bir voleybol salonumuz saatlik olarak kiralanır. Maç ya da turnuva için istersen hakem de ayarlıyoruz; rezervasyon formunda belirtmen yeterli.',
        'courts_count'   => 3,

        'facilities_show'  => true,
        'facilities_title' => 'Tesiste neler var?',
        'facilities_text'  => 'Antrenmandan önce ve sonra ihtiyacın olan her şey aynı binada.',

        'join_show'      => true,
        'join_title'     => 'Üye ol, rezervasyonlarını tek yerden takip et.',
        'join_text'      => 'Üye panelinden randevularını görebilir, bekleyen taleplerini iptal edebilir ve bilgilerini güncelleyebilirsin.',
        'join_btn1_text' => 'Üye ol',          'join_btn1_url' => '/hesabim/?skm_mode=register',
        'join_btn2_text' => 'Rezervasyon yap', 'join_btn2_url' => '/rezervasyon/',
    );
}

function sk_home($key) {
    $d = sk_child_home_defaults();
    return get_theme_mod('sk_home_' . $key, isset($d[$key]) ? $d[$key] : '');
}

function sk_home_url($key) {
    $v = trim((string) sk_home($key));
    if ($v === '') return '';
    if (strpos($v, '/') === 0) return home_url($v);
    return $v;
}

function sk_child_customize_register($wp_customize) {
    $d = sk_child_home_defaults();
    $wp_customize->add_panel('sk_home_panel', array(
        'title'       => 'Ana Sayfa Bölümleri',
        'description' => 'Ana sayfadaki bölümlerin başlık, metin, buton ve görünürlük ayarları. Kartlardaki program, antrenör, salon ve tesis bilgileri yönetim panelindeki kendi menülerinden düzenlenir.',
        'priority'    => 25,
    ));

    $sections = array(
        'hero'       => 'Giriş (üst görsel alan)',
        'strip'      => 'Bilgi şeridi',
        'programs'   => 'PT dersleri',
        'trainers'   => 'Antrenörler',
        'courts'     => 'Salon kiralama',
        'facilities' => 'Tesis olanakları',
        'join'       => 'Üyelik bandı (alt)',
    );
    $p = 1;
    foreach ($sections as $id => $title) {
        $wp_customize->add_section('sk_home_' . $id, array('title' => $title, 'panel' => 'sk_home_panel', 'priority' => $p++));
    }

    $fields = array(

        'hero_show'      => array('hero', 'Bu bölümü göster', 'checkbox'),
        'hero_title'     => array('hero', 'Başlık', 'text'),
        'hero_text'      => array('hero', 'Açıklama', 'textarea'),
        'hero_btn1_text' => array('hero', '1. buton yazısı', 'text'),
        'hero_btn1_url'  => array('hero', '1. buton bağlantısı', 'text'),
        'hero_btn2_text' => array('hero', '2. buton yazısı', 'text'),
        'hero_btn2_url'  => array('hero', '2. buton bağlantısı', 'text'),

        'strip_show'      => array('strip', 'Bu bölümü göster', 'checkbox'),
        'strip_1_label'   => array('strip', '1. kutu başlığı', 'text'),
        'strip_1_value'   => array('strip', '1. kutu metni', 'text'),
        'strip_2_label'   => array('strip', '2. kutu başlığı', 'text'),
        'strip_2_value'   => array('strip', '2. kutu metni', 'text'),
        'strip_3_label'   => array('strip', '3. kutu başlığı', 'text'),
        'strip_3_value'   => array('strip', '3. kutu metni', 'text'),
        'strip_link_text' => array('strip', 'Bağlantı yazısı', 'text'),
        'strip_link_url'  => array('strip', 'Bağlantı adresi', 'text'),

        'programs_show'  => array('programs', 'Bu bölümü göster', 'checkbox'),
        'programs_title' => array('programs', 'Başlık', 'text'),
        'programs_text'  => array('programs', 'Açıklama', 'textarea'),
        'programs_count' => array('programs', 'Gösterilecek program sayısı', 'number'),

        'trainers_show'  => array('trainers', 'Bu bölümü göster', 'checkbox'),
        'trainers_title' => array('trainers', 'Başlık', 'text'),
        'trainers_text'  => array('trainers', 'Açıklama', 'textarea'),
        'trainers_count' => array('trainers', 'Gösterilecek antrenör sayısı', 'number'),

        'courts_show'    => array('courts', 'Bu bölümü göster', 'checkbox'),
        'courts_title'   => array('courts', 'Başlık', 'text'),
        'courts_text'    => array('courts', 'Açıklama', 'textarea'),
        'courts_count'   => array('courts', 'Gösterilecek salon sayısı', 'number'),

        'facilities_show'  => array('facilities', 'Bu bölümü göster', 'checkbox'),
        'facilities_title' => array('facilities', 'Başlık', 'text'),
        'facilities_text'  => array('facilities', 'Açıklama', 'textarea'),

        'join_show'      => array('join', 'Bu bölümü göster', 'checkbox'),
        'join_title'     => array('join', 'Başlık', 'text'),
        'join_text'      => array('join', 'Açıklama', 'textarea'),
        'join_btn1_text' => array('join', '1. buton yazısı', 'text'),
        'join_btn1_url'  => array('join', '1. buton bağlantısı', 'text'),
        'join_btn2_text' => array('join', '2. buton yazısı', 'text'),
        'join_btn2_url'  => array('join', '2. buton bağlantısı', 'text'),
    );

    foreach ($fields as $key => $f) {
        $sanitize = 'sanitize_text_field';
        if ($f[2] === 'textarea') $sanitize = 'sanitize_textarea_field';
        if ($f[2] === 'checkbox') $sanitize = 'wp_validate_boolean';
        if ($f[2] === 'number')   $sanitize = 'absint';
        if (substr($key, -4) === '_url') $sanitize = 'esc_url_raw';
        $wp_customize->add_setting('sk_home_' . $key, array('default' => $d[$key], 'sanitize_callback' => $sanitize));
        $args = array('label' => $f[1], 'section' => 'sk_home_' . $f[0], 'type' => $f[2]);
        if ($f[2] === 'number') $args['input_attrs'] = array('min' => 1, 'max' => 12);
        if (substr($key, -4) === '_url') $args['description'] = 'Örn. /rezervasyon/ ya da tam adres';
        $wp_customize->add_control('sk_home_' . $key, $args);
    }

    $wp_customize->add_setting('sk_home_hero_image', array('default' => $d['hero_image'], 'sanitize_callback' => 'esc_url_raw'));
    $wp_customize->add_control(new WP_Customize_Image_Control($wp_customize, 'sk_home_hero_image', array(
        'label' => 'Arka plan görseli', 'section' => 'sk_home_hero', 'priority' => 5,
    )));
}
add_action('customize_register', 'sk_child_customize_register');
