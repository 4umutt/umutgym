<?php
get_header();
$pt = get_query_var( 'post_type' );
if ( is_array( $pt ) ) { $pt = reset( $pt ); }
$intro = array(
    'sk_program'  => array( 'PT dersleri', 'Birebir ve grup derslerimiz. Seans ücretleri, paketler ve ders günleri her programın sayfasında.' ),
    'sk_trainer'  => array( 'Antrenörlerimiz', 'Profil sayfalarında özgeçmiş, sertifikalar ve online takvim var. Boş bir saati seçip randevu isteyebilirsin.' ),
    'sk_court'    => array( 'Salon kiralama', 'İki basketbol ve bir voleybol salonumuz saatlik kiralanır. Maçın için hakem istersen rezervasyon formunda seçebilirsin.' ),
    'sk_facility' => array( 'Tesis olanakları', 'Soyunma odası, duş, otopark ve kafe. Hepsi her gün açık.' ),
);
$title = isset( $intro[ $pt ] ) ? $intro[ $pt ][0] : post_type_archive_title( '', false );
$lead  = isset( $intro[ $pt ] ) ? $intro[ $pt ][1] : '';
$grid  = ( 'sk_trainer' === $pt ) ? 'sk-card-grid sk-card-grid--trainers' : 'sk-card-grid';
?>
<main id="main" class="sk-site-main">
    <section class="sk-archive-head">
        <div class="sk-container">
            <h1><?php echo esc_html( $title ); ?></h1>
            <?php if ( $lead ) : ?><p><?php echo esc_html( $lead ); ?></p><?php endif; ?>
        </div>
    </section>
    <section class="sk-section">
        <div class="sk-container">
            <div class="<?php echo esc_attr( $grid ); ?>">
            <?php if ( have_posts() ) : while ( have_posts() ) : the_post(); $id = get_the_ID(); ?>
                <?php if ( 'sk_trainer' === $pt ) :
                    $spec = get_post_meta( $id, 'sk_trainer_specialty', true ); ?>
                    <article class="sk-trainer-card">
                        <a class="sk-trainer-card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'large', array( 'alt' => '' ) ); } else { echo '<span class="sk-image-placeholder"></span>'; } ?></a>
                        <div class="sk-trainer-card__info"><h2 class="sk-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2><span><?php echo esc_html( $spec ); ?></span></div>
                    </article>
                <?php else :
                    $meta = $price = $unit = '';
                    if ( 'sk_program' === $pt ) { $meta = get_post_meta( $id, 'sk_program_type', true ); $price = get_post_meta( $id, 'sk_program_price', true ); $unit = 'seans'; }
                    if ( 'sk_court' === $pt ) { $meta = get_post_meta( $id, 'sk_court_type', true ); $price = get_post_meta( $id, 'sk_court_hourly', true ); $unit = 'saat'; }
                    if ( 'sk_facility' === $pt ) { $meta = get_post_meta( $id, 'sk_facility_hours', true ); }
                ?>
                    <article class="sk-card">
                        <a class="sk-card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php if ( has_post_thumbnail() ) { the_post_thumbnail( 'large', array( 'alt' => '' ) ); } else { echo '<span class="sk-image-placeholder"></span>'; } ?></a>
                        <div class="sk-card__body">
                            <?php if ( $meta ) : ?><span class="sk-card__meta"><?php echo esc_html( $meta ); ?></span><?php endif; ?>
                            <h2 class="sk-card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                            <p><?php echo esc_html( sk_child_card_excerpt( $id, 20 ) ); ?></p>
                            <div class="sk-card__footer">
                                <?php if ( $price !== '' && (float) $price > 0 ) : ?><strong><?php echo esc_html( number_format_i18n( (float) $price, 0 ) ); ?> TL <small>/ <?php echo esc_html( $unit ); ?></small></strong><?php else : ?><span></span><?php endif; ?>
                                <a href="<?php the_permalink(); ?>">Detaylar</a>
                            </div>
                        </div>
                    </article>
                <?php endif; ?>
            <?php endwhile; else : ?>
                <p class="sk-empty">Henüz içerik eklenmedi.</p>
            <?php endif; ?>
            </div>
        </div>
    </section>
</main>
<?php get_footer(); ?>
