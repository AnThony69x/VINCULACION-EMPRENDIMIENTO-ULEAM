<?php
// Modal de sistemas: la tarjeta "Sistemas" de Accesos rápidos abre un diálogo con los sistemas, sin salir de la página. Los sistemas
// son los enlaces del menú "sistemas" (Apariencia → Menús); título y subtítulo salen de la página Sistemas. Sin JavaScript, la
// tarjeta sigue llevando a la página.

add_action( 'wp_footer', function () {
	$pag = get_page_by_path( 'sistemas' );
	if ( ! $pag || 'publish' !== $pag->post_status || ! wp_get_nav_menu_items( 'sistemas' ) ) {
		return;
	}
	$url = get_permalink( $pag );
	?>
<dialog class="sis-modal" id="sis-modal" aria-labelledby="sis-titulo" data-url="<?php echo esc_url( $url ); ?>">
  <div class="sis-caja">
    <button type="button" class="sis-cerrar" aria-label="Cerrar"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    <h2 id="sis-titulo"><?php echo esc_html( get_the_title( $pag ) ); ?></h2>
    <?php if ( $pag->post_excerpt ) : ?><p class="sis-sub"><?php echo esc_html( $pag->post_excerpt ); ?></p><?php endif; ?>
    <p class="sis-ayuda">Elige el sistema al que quieres ingresar. Se abre en una pestaña nueva.</p>
    <?php echo do_shortcode( '[enlaces menu="sistemas"]' ); ?>
    <a class="btn pq sis-mas" href="<?php echo esc_url( $url ); ?>">Ver la página de Sistemas</a>
  </div>
</dialog>
	<?php
} );
