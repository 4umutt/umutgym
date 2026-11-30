<?php get_header(); if (have_posts()) : while (have_posts()) : the_post();
$id=get_the_ID();
$title=sk_child_meta($id,'sk_trainer_title','Antrenör');
$specialty=sk_child_meta($id,'sk_trainer_specialty','');
$experience=sk_child_meta($id,'sk_trainer_experience','');
$phone=sk_child_meta($id,'sk_trainer_phone','');
$email=sk_child_meta($id,'sk_trainer_email','');
$certs=sk_child_meta($id,'sk_trainer_certificates','');
$bio=sk_child_meta($id,'sk_trainer_bio','');
?>
<main class="sk-detail-page">
<section class="sk-detail-hero sk-detail-hero--trainer"><div class="sk-container sk-detail-grid">
<div class="sk-detail-copy"><h1><?php the_title(); ?></h1><p class="sk-detail-lead"><?php echo esc_html(trim($title.($specialty?' · '.$specialty:''))); ?></p><a class="sk-button sk-button--primary" href="<?php echo esc_url(add_query_arg(array('type'=>'pt','trainer'=>$id),home_url('/rezervasyon/'))); ?>">Randevu talep et</a></div>
<div class="sk-detail-photo"><?php if(has_post_thumbnail()) the_post_thumbnail('large'); else echo '<div class="sk-detail-placeholder">ANTRENÖR</div>'; ?></div>
</div></section>
<section class="sk-section"><div class="sk-container sk-content-layout"><article class="sk-rich-content"><h2>Hakkında</h2><?php if($bio): ?><p><?php echo nl2br(esc_html($bio)); ?></p><?php endif; ?><?php the_content(); ?><?php if($certs): ?><h2>Sertifikalar ve belgeler</h2><p><?php echo nl2br(esc_html($certs)); ?></p><?php endif; ?><?php sk_child_render_trainer_calendar($id); ?></article>
<aside class="sk-info-panel"><h3>Profil bilgileri</h3><dl><?php if($specialty): ?><dt>Uzmanlık</dt><dd><?php echo esc_html($specialty); ?></dd><?php endif; ?><?php if($experience!=='' && (int)$experience>0): ?><dt>Deneyim</dt><dd><?php echo esc_html($experience); ?> yıl</dd><?php endif; ?><?php if($phone): ?><dt>Telefon</dt><dd><?php echo esc_html($phone); ?></dd><?php endif; ?><?php if($email): ?><dt>E-posta</dt><dd><?php echo esc_html($email); ?></dd><?php endif; ?></dl><a class="sk-button sk-button--dark" href="<?php echo esc_url(add_query_arg(array('type'=>'pt','trainer'=>$id),home_url('/rezervasyon/'))); ?>">Bu antrenörle çalış</a></aside></div></section>
</main>
<?php endwhile; endif; get_footer(); ?>
