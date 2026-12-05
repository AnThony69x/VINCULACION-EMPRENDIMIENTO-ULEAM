<?php
get_header();

$slides = new WP_Query( array( 'post_type' => 'slide', 'orderby' => 'menu_order', 'order' => 'ASC', 'posts_per_page' => 10 ) );
?>
<?php if ( $slides->have_posts() ) : ?>
<?php $seg = min( 30, max( 3, (int) get_theme_mod( 'uleam_slide_seg', 6 ) ) ); ?>
<div class="hero" id="inicio" data-seg="<?php echo (int) $seg; ?>" data-auto="<?php echo get_theme_mod( 'uleam_slide_auto', true ) ? 1 : 0; ?>" style="--seg:<?php echo (int) $seg; ?>s">
  <div class="slider" id="slider">
  <?php $n = 0; while ( $slides->have_posts() ) : $slides->the_post(); ?>
    <?php uleam_slide_pintar( get_post(), $n++ ); ?>
  <?php endwhile; wp_reset_postdata(); ?>
  </div>
  <div class="ctrl">
    <button id="pausa" aria-label="Pausar carrusel"><?php echo uleam_icon( 'pause' ); ?></button>
    <button id="prev" aria-label="Banner anterior"><?php echo uleam_icon( 'chevron-left' ); ?></button>
    <div class="puntos" id="puntos"></div>
    <button id="next" aria-label="Banner siguiente"><?php echo uleam_icon( 'chevron-right' ); ?></button>
  </div>
</div>
<?php endif; ?>

<?php // Contenido de la portada bajo los accesos: página "Contenido de la portada" (bloques y shortcodes), editable en wp-admin → Páginas.
if ( $ini = get_page_by_path( 'inicio-contenido' ) ) : ?>
<main class="pagina-cont inicio-cont"><?php echo apply_filters( 'the_content', $ini->post_content ); ?></main>
<?php endif; ?>

<?php get_footer();
