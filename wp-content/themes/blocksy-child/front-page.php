<?php
get_header();

$trainers = get_posts( array(
    'post_type'   => 'sk_trainer',
    'post_status' => 'publish',
    'numberposts' => max( 1, (int) sk_home( 'trainers_count' ) ),
    'orderby'     => 'menu_order',
    'order'       => 'ASC',
) );

$programs = get_posts( array(
    'post_type'   => 'sk_program',
    'post_status' => 'publish',
    'numberposts' => max( 1, (int) sk_home( 'programs_count' ) ),
    'orderby'     => array( 'menu_order' => 'ASC', 'date' => 'ASC' ),
) );

$courts = get_posts( array(
    'post_type'   => 'sk_court',
    'post_status' => 'publish',
    'numberposts' => max( 1, (int) sk_home( 'courts_count' ) ),
    'orderby'     => 'menu_order',
    'order'       => 'ASC',
) );

$facilities = get_posts( array(
    'post_type'   => 'sk_facility',
    'post_status' => 'publish',
    'numberposts' => 4,
    'orderby'     => 'menu_order',
    'order'       => 'ASC',
) );

?>

<main id="main" class="sk-site-main">

    <?php if ( sk_home( 'hero_show' ) ) : $hero_img = sk_home( 'hero_image' ); ?>
    <section class="sk-hero"<?php if ( $hero_img ) : ?> style="--sk-hero-image:url('<?php echo esc_url( $hero_img ); ?>')"<?php endif; ?>>
        <div class="sk-container sk-hero__inner">
            <div class="sk-hero__content">
                <h1><?php echo esc_html( sk_home( 'hero_title' ) ); ?></h1>
                <?php if ( sk_home( 'hero_text' ) ) : ?><p><?php echo esc_html( sk_home( 'hero_text' ) ); ?></p><?php endif; ?>
                <div class="sk-actions">
                    <?php if ( sk_home( 'hero_btn1_text' ) ) : ?><a class="sk-button sk-button--primary" href="<?php echo esc_url( sk_home_url( 'hero_btn1_url' ) ); ?>"><?php echo esc_html( sk_home( 'hero_btn1_text' ) ); ?></a><?php endif; ?>
                    <?php if ( sk_home( 'hero_btn2_text' ) ) : ?><a class="sk-button sk-button--ghost" href="<?php echo esc_url( sk_home_url( 'hero_btn2_url' ) ); ?>"><?php echo esc_html( sk_home( 'hero_btn2_text' ) ); ?></a><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'strip_show' ) ) : ?>
    <section class="sk-info-strip" aria-label="Kısa bilgiler">
        <div class="sk-container sk-info-strip__inner">
            <?php for ( $i = 1; $i <= 3; $i++ ) : if ( sk_home( "strip_{$i}_label" ) || sk_home( "strip_{$i}_value" ) ) : ?>
                <div><strong><?php echo esc_html( sk_home( "strip_{$i}_label" ) ); ?></strong><span><?php echo esc_html( sk_home( "strip_{$i}_value" ) ); ?></span></div>
            <?php endif; endfor; ?>
            <?php if ( sk_home( 'strip_link_text' ) ) : ?><div><a href="<?php echo esc_url( sk_home_url( 'strip_link_url' ) ); ?>"><?php echo esc_html( sk_home( 'strip_link_text' ) ); ?></a></div><?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'programs_show' ) ) : ?>
    <section class="sk-section" id="pt-dersleri">
        <div class="sk-container">
            <div class="sk-section-heading">
                <div>
                    <h2><?php echo esc_html( sk_home( 'programs_title' ) ); ?></h2>
                    <?php if ( sk_home( 'programs_text' ) ) : ?><p><?php echo esc_html( sk_home( 'programs_text' ) ); ?></p><?php endif; ?>
                </div>
                <a class="sk-text-link" href="<?php echo esc_url( get_post_type_archive_link( 'sk_program' ) ); ?>">Tüm programlar</a>
            </div>
            <div class="sk-card-grid">
                <?php if ( $programs ) : foreach ( $programs as $program ) :
                    $type     = get_post_meta( $program->ID, 'sk_program_type', true );
                    $price    = get_post_meta( $program->ID, 'sk_program_price', true );
                    $duration = get_post_meta( $program->ID, 'sk_program_duration', true );
                    $days     = get_post_meta( $program->ID, 'sk_program_days', true );
                ?>
                    <article class="sk-card">
                        <a class="sk-card__image" href="<?php echo esc_url( get_permalink( $program ) ); ?>" tabindex="-1" aria-hidden="true">
                            <?php if ( has_post_thumbnail( $program->ID ) ) { echo get_the_post_thumbnail( $program->ID, 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); } else { echo '<span class="sk-image-placeholder"></span>'; } ?>
                        </a>
                        <div class="sk-card__body">
                            <?php if ( $type ) : ?><span class="sk-card__meta"><?php echo esc_html( $type ); ?></span><?php endif; ?>
                            <h3><a href="<?php echo esc_url( get_permalink( $program ) ); ?>"><?php echo esc_html( get_the_title( $program ) ); ?></a></h3>
                            <p><?php echo esc_html( sk_child_card_excerpt( $program->ID ) ); ?></p>
                            <ul class="sk-card__facts">
                                <?php if ( $duration ) : ?><li><?php echo esc_html( $duration ); ?> dk seans</li><?php endif; ?>
                                <?php if ( $days ) : ?><li><?php echo esc_html( $days ); ?></li><?php endif; ?>
                            </ul>
                            <div class="sk-card__footer">
                                <?php if ( $price !== '' && (float) $price > 0 ) : ?>
                                    <strong><?php echo esc_html( number_format_i18n( (float) $price, 0 ) ); ?> TL <small>/ seans</small></strong>
                                <?php else : ?>
                                    <strong>Fiyat için bilgi alın</strong>
                                <?php endif; ?>
                                <a href="<?php echo esc_url( get_permalink( $program ) ); ?>">Detaylar</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; else : ?>
                    <p class="sk-empty">Henüz yayında program yok.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'trainers_show' ) ) : ?>
    <section class="sk-section sk-section--soft" id="antrenorler">
        <div class="sk-container">
            <div class="sk-section-heading">
                <div>
                    <h2><?php echo esc_html( sk_home( 'trainers_title' ) ); ?></h2>
                    <?php if ( sk_home( 'trainers_text' ) ) : ?><p><?php echo esc_html( sk_home( 'trainers_text' ) ); ?></p><?php endif; ?>
                </div>
                <a class="sk-text-link" href="<?php echo esc_url( get_post_type_archive_link( 'sk_trainer' ) ); ?>">Tüm antrenörler</a>
            </div>
            <div class="sk-card-grid sk-card-grid--trainers">
                <?php if ( $trainers ) : foreach ( $trainers as $trainer ) :
                    $specialty = get_post_meta( $trainer->ID, 'sk_trainer_specialty', true );
                    $title     = get_post_meta( $trainer->ID, 'sk_trainer_title', true );
                ?>
                    <article class="sk-trainer-card">
                        <a class="sk-trainer-card__image" href="<?php echo esc_url( get_permalink( $trainer ) ); ?>" tabindex="-1" aria-hidden="true">
                            <?php if ( has_post_thumbnail( $trainer->ID ) ) { echo get_the_post_thumbnail( $trainer->ID, 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); } else { echo '<span class="sk-image-placeholder"></span>'; } ?>
                        </a>
                        <div class="sk-trainer-card__info">
                            <h3><a href="<?php echo esc_url( get_permalink( $trainer ) ); ?>"><?php echo esc_html( get_the_title( $trainer ) ); ?></a></h3>
                            <span><?php echo esc_html( $specialty ? $specialty : ( $title ? $title : 'Antrenör' ) ); ?></span>
                        </div>
                    </article>
                <?php endforeach; else : ?>
                    <p class="sk-empty">Antrenör profilleri yakında eklenecek.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'courts_show' ) ) : ?>
    <section class="sk-section" id="salon-kiralama">
        <div class="sk-container">
            <div class="sk-section-heading">
                <div>
                    <h2><?php echo esc_html( sk_home( 'courts_title' ) ); ?></h2>
                    <?php if ( sk_home( 'courts_text' ) ) : ?><p><?php echo esc_html( sk_home( 'courts_text' ) ); ?></p><?php endif; ?>
                </div>
                <a class="sk-text-link" href="<?php echo esc_url( get_post_type_archive_link( 'sk_court' ) ); ?>">Tüm salonlar</a>
            </div>
            <div class="sk-court-grid">
                <?php if ( $courts ) : foreach ( $courts as $court ) :
                    $type  = get_post_meta( $court->ID, 'sk_court_type', true );
                    $price = get_post_meta( $court->ID, 'sk_court_hourly', true );
                ?>
                    <article class="sk-court-card">
                        <a class="sk-court-card__image" href="<?php echo esc_url( get_permalink( $court ) ); ?>" tabindex="-1" aria-hidden="true">
                            <?php if ( has_post_thumbnail( $court->ID ) ) { echo get_the_post_thumbnail( $court->ID, 'large', array( 'loading' => 'lazy', 'alt' => '' ) ); } else { echo '<span class="sk-image-placeholder"></span>'; } ?>
                        </a>
                        <div class="sk-court-card__body">
                            <?php if ( $type ) : ?><span class="sk-card__meta"><?php echo esc_html( $type ); ?></span><?php endif; ?>
                            <h3><a href="<?php echo esc_url( get_permalink( $court ) ); ?>"><?php echo esc_html( get_the_title( $court ) ); ?></a></h3>
                            <p><?php echo esc_html( sk_child_card_excerpt( $court->ID, 14 ) ); ?></p>
                            <div class="sk-card__footer">
                                <?php if ( $price !== '' && (float) $price > 0 ) : ?>
                                    <strong><?php echo esc_html( number_format_i18n( (float) $price, 0 ) ); ?> TL <small>/ saat</small></strong>
                                <?php else : ?>
                                    <strong>Fiyat için bilgi alın</strong>
                                <?php endif; ?>
                                <a href="<?php echo esc_url( sk_child_booking_url( 'court', $court->ID ) ); ?>">Rezervasyon</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; else : ?>
                    <p class="sk-empty">Salon bilgileri yakında eklenecek.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'facilities_show' ) ) : ?>
    <section class="sk-section sk-section--soft" id="tesis">
        <div class="sk-container">
            <div class="sk-section-heading">
                <div>
                    <h2><?php echo esc_html( sk_home( 'facilities_title' ) ); ?></h2>
                    <?php if ( sk_home( 'facilities_text' ) ) : ?><p><?php echo esc_html( sk_home( 'facilities_text' ) ); ?></p><?php endif; ?>
                </div>
            </div>
            <div class="sk-facility-grid">
                <?php if ( $facilities ) : foreach ( $facilities as $facility ) : ?>
                    <a class="sk-facility" href="<?php echo esc_url( get_permalink( $facility ) ); ?>">
                        <strong><?php echo esc_html( get_the_title( $facility ) ); ?></strong>
                        <?php $fx = sk_child_card_excerpt( $facility->ID, 14 ); if ( $fx ) : ?><span><?php echo esc_html( $fx ); ?></span><?php endif; ?>
                    </a>
                <?php endforeach; else : ?>
                    <p class="sk-empty">Tesis olanakları yakında eklenecek.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ( sk_home( 'join_show' ) ) : ?>
    <section class="sk-join">
        <div class="sk-container sk-join__inner">
            <div>
                <h2><?php echo esc_html( sk_home( 'join_title' ) ); ?></h2>
                <?php if ( sk_home( 'join_text' ) ) : ?><p><?php echo esc_html( sk_home( 'join_text' ) ); ?></p><?php endif; ?>
            </div>
            <div class="sk-actions">
                <?php if ( sk_home( 'join_btn1_text' ) ) : ?><a class="sk-button sk-button--primary" href="<?php echo esc_url( sk_home_url( 'join_btn1_url' ) ); ?>"><?php echo esc_html( sk_home( 'join_btn1_text' ) ); ?></a><?php endif; ?>
                <?php if ( sk_home( 'join_btn2_text' ) ) : ?><a class="sk-button sk-button--ghost" href="<?php echo esc_url( sk_home_url( 'join_btn2_url' ) ); ?>"><?php echo esc_html( sk_home( 'join_btn2_text' ) ); ?></a><?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>
</main>

<?php get_footer(); ?>
