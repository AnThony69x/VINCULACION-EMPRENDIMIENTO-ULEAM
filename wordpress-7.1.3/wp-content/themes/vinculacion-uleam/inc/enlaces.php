<?php
// [enlaces menu="slug"]: tarjetas de acceso con los enlaces de un menú (Apariencia → Menús). Título, URL, Descripción
// (texto de la tarjeta) y "Abrir en pestaña nueva" se editan allí; el icono se elige de una lista fija del tema.

const ENL_ICONOS = ULEAM_ICONOS;

// Icono de un enlace de menú. Antes se escribía el nombre en la Descripción: si está allí, sigue mandando.
function uleam_icono_enlace( $id, $descripcion ) {
	return isset( ULEAM_ICONOS[ trim( $descripcion ) ] ) ? trim( $descripcion ) : (string) get_post_meta( $id, '_uleam_icono', true );
}

// Selector visual en cada enlace del editor de menús.
add_action( 'wp_nav_menu_item_custom_fields', function ( $id, $item ) {
	echo '<div class="description description-wide u-ico-menu"><span>Icono (en tarjetas de accesos y enlaces)</span>' . uleam_selector_icono( 'uleam_icono[' . (int) $id . ']', uleam_icono_enlace( $id, $item->description ) ?: 'monitor' ) . '</div>';
}, 10, 2 );
add_action( 'wp_update_nav_menu_item', function ( $menu, $id ) { // el formulario de menús ya verifica nonce
	if ( current_user_can( 'edit_theme_options' ) && isset( $_POST['uleam_icono'][ $id ] ) && isset( ULEAM_ICONOS[ $_POST['uleam_icono'][ $id ] ] ) ) {
		update_post_meta( $id, '_uleam_icono', sanitize_key( $_POST['uleam_icono'][ $id ] ) );
		if ( isset( ULEAM_ICONOS[ trim( (string) get_post_field( 'post_content', $id ) ) ] ) ) { // el nombre escrito a mano ya no hace falta
			wp_update_post( array( 'ID' => $id, 'post_content' => '' ) );
		}
	}
}, 10, 2 );

add_shortcode( 'enlaces', function ( $a ) {
	$a     = shortcode_atts( array( 'menu' => '' ), $a );
	$items = $a['menu'] ? wp_get_nav_menu_items( $a['menu'] ) : array();
	$items = array_filter( (array) $items, fn( $it ) => ! $it->menu_item_parent );
	if ( ! $items ) {
		return current_user_can( 'edit_theme_options' ) ? '<p class="enlaces-vacio">Crea el menú "' . esc_html( $a['menu'] ) . '" con sus enlaces en Apariencia → Menús.</p>' : '';
	}
	$o = '<ul class="enlaces">';
	foreach ( $items as $it ) {
		$icono = uleam_icono_enlace( $it->ID, $it->description );
		$fuera = '_blank' === $it->target;
		$o    .= '<li' . ( in_array( 'enlace-extra', (array) $it->classes, true ) ? ' class="enlace-extra"' : '' ) . '><a class="card enlace-card" href="' . esc_url( $it->url ) . '"' . ( $fuera ? ' target="_blank" rel="noopener"' : '' ) . '>'
			. '<span class="icono">' . uleam_icon( isset( ENL_ICONOS[ $icono ] ) ? $icono : 'monitor' ) . '</span><span class="enlace-t"><b>' . esc_html( $it->title ) . '</b>'
			. ( $it->description && ! isset( ULEAM_ICONOS[ trim( $it->description ) ] ) ? '<small>' . esc_html( $it->description ) . '</small>' : '' ) . '</span>'
			. '<span class="enlace-ir">' . uleam_icon( 'arrow-right' ) . ( $fuera ? '<span class="sr">(se abre en una pestaña nueva)</span>' : '' ) . '</span></a></li>';
	}
	return $o . '</ul>';
} );
