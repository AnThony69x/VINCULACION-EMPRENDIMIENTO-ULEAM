<?php
// [pestanas paginas="slug1,slug2" iconos="users,file-text"]: junta varias páginas en una sola, como pestañas.
// Cada pestaña muestra el título, el extracto y el contenido de su página, que se sigue editando por separado.
add_shortcode( 'pestanas', function ( $a ) {
	static $dentro = false;
	if ( $dentro ) {
		return '';
	}
	$a       = shortcode_atts( array( 'paginas' => '', 'iconos' => '' ), $a );
	$iconos  = array_map( 'sanitize_key', explode( ',', $a['iconos'] ) );
	$tabs    = '';
	$paneles = '';
	$n       = 0;
	$dentro  = true;
	foreach ( array_filter( array_map( 'sanitize_title', explode( ',', $a['paginas'] ) ) ) as $slug ) {
		$p = get_page_by_path( $slug );
		if ( ! $p || 'publish' !== $p->post_status || $p->post_password ) {
			continue;
		}
		$tabs    .= '<button type="button" role="tab" id="tab-' . esc_attr( $slug ) . '" aria-controls="' . esc_attr( $slug ) . '">'
			. '<span class="doc-tab-num">' . sprintf( '%02d', $n + 1 ) . '</span><span class="icono suave">' . uleam_icon( ( $iconos[ $n ] ?? '' ) ?: 'folder' ) . '</span>'
			. '<span class="doc-tab-txt"><b>' . esc_html( $p->post_title ) . '</b>' . ( $p->post_excerpt ? '<small>' . esc_html( $p->post_excerpt ) . '</small>' : '' ) . '</span></button>';
		$paneles .= '<section class="pes-panel" id="' . esc_attr( $slug ) . '" role="tabpanel" aria-labelledby="tab-' . esc_attr( $slug ) . '">' . do_shortcode( do_blocks( $p->post_content ) ) . '</section>';
		$n++;
	}
	$dentro = false;
	return $n ? '<div class="pes"><div class="doc-tabs pes-tabs" role="tablist" aria-label="Apartados">' . $tabs . '</div>' . $paneles . '</div>' : '';
} );

// La dirección propia de una página que ya es pestaña lleva a su pestaña, para no romper enlaces.
add_action( 'template_redirect', function () {
	if ( ! is_page() || is_preview() ) {
		return;
	}
	$slug = get_post_field( 'post_name', get_queried_object_id() );
	foreach ( get_posts( array( 'post_type' => 'page', 'numberposts' => -1, 's' => '[pestanas' ) ) as $p ) {
		if ( $p->ID !== get_queried_object_id() && preg_match( '/\[pestanas[^\]]*paginas="([^"]*)"/', $p->post_content, $m ) && in_array( $slug, array_map( 'trim', explode( ',', $m[1] ) ), true ) ) {
			wp_safe_redirect( get_permalink( $p ) . '#' . $slug );
			exit;
		}
	}
}, 1 );
