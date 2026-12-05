<?php
// Tema Vinculación y Emprendimiento ULEAM: menús, slides del hero editables y accesos rápidos.

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 278, 'width' => 912, 'flex-width' => true, 'flex-height' => true ) );
	register_nav_menus( array(
		'principal' => 'Menú principal',
		'accesos'   => 'Accesos rápidos (tarjetas de la portada)',
		'pie'       => 'Enlaces del pie de página',
	) );
} );

// Buscador de la cabecera (se pinta dos veces: escritorio y barra móvil; el CSS muestra solo uno).
function uleam_buscador( $clase ) {
	if ( is_search() && ( isset( $_GET['a'] ) || isset( $_GET['g'] ) ) ) { // con filtros, la búsqueda baja junto a los documentos (search.php)
		return;
	}
	$b = get_theme_mod( 'uleam_buscar', ULEAM_BUSCAR );
	echo '<form class="buscar ' . esc_attr( $clase ) . '" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<input type="search" name="s" autocomplete="off" placeholder="' . esc_attr( 'buscar-movil' === $clase ? 'Buscar…' : $b ) . '" aria-label="' . esc_attr( $b ) . '">'
		. '<button type="submit" aria-label="Buscar">' . uleam_icon( 'search' ) . '</button></form>';
}

// Iconos y su selector visual (van primero: otros archivos usan la lista).
require get_template_directory() . '/inc/iconos.php';
require get_template_directory() . '/inc/colores.php';

// Datos de contacto y redes: sus controles están en inc/personalizar.php.
// Cada red: etiqueta, URL por defecto (cuentas oficiales ULEAM) y si sale en la barra superior por defecto. El pie muestra todas las que tengan URL.
const REDES = array(
	'facebook'  => array( 'Facebook', 'https://www.facebook.com/UleamEc/', true ),
	'x'         => array( 'X', 'https://x.com/UleamEcuador', false ),
	'youtube'   => array( 'YouTube', 'https://www.youtube.com/channel/UCOferC0PjpEUegrVq8Re-TQ', false ),
	'instagram' => array( 'Instagram', 'https://www.instagram.com/uleam_ecuador_oficial/', false ),
	'tiktok'    => array( 'TikTok', '', false ),
);
const ULEAM_CORREO = 'vinculacion.colectividad@uleam.edu.ec';
const ULEAM_SIGUENOS = 'Síguenos';
const ULEAM_BUSCAR   = 'Buscar en el sitio...';
const ULEAM_PIE    = 'ULEAM © Copyright {año}, Todos los derechos reservados - Universidad Laica Eloy Alfaro de Manabí';
// Textos de las columnas del pie: clave => [etiqueta, valor por defecto, tipo]. La dirección y el correo salen de los datos de contacto ya editables.
const ULEAM_PIE_COLS = array(
	'pie_t_sobre'    => array( 'Pie: título de la primera columna', 'Sobre la Dirección', 'text' ),
	'pie_sobre'      => array( 'Pie: texto de la primera columna', 'Dirección de Vinculación y Emprendimiento de la Universidad Laica Eloy Alfaro de Manabí.', 'textarea' ),
	'pie_t_enlaces'  => array( 'Pie: título de los enlaces (el menú se arma en Apariencia → Menús → «Enlaces del pie»)', 'Enlaces rápidos', 'text' ),
	'pie_t_contacto' => array( 'Pie: título del contacto', 'Contacto', 'text' ),
);

// Redes con URL; $barra = true filtra las marcadas para la barra superior.
function uleam_redes( $barra = false ) {
	$out = array();
	foreach ( REDES as $k => $r ) {
		$u = get_theme_mod( "uleam_$k", $r[1] );
		if ( $u && ( ! $barra || get_theme_mod( "uleam_{$k}_barra", $r[2] ) ) ) {
			$out[ $k ] = array( $u, $r[0] );
		}
	}
	return $out;
}

// CSS y JS: ver inc/recursos.php (un archivo por componente en assets/css y assets/js).
require get_template_directory() . '/inc/recursos.php';

// --- Slides del hero ---
add_action( 'init', function () {
	register_post_type( 'slide', array(
		'labels'       => array( 'name' => 'Slides del hero', 'singular_name' => 'Slide', 'add_new_item' => 'Añadir slide' ),
		'public'       => false,
		'show_ui'      => true,
		'menu_icon'    => 'dashicons-images-alt2',
		'supports'     => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		'show_in_rest' => true,
	) );
} );

// Título = h1, contenido = párrafo, orden = "Atributos → Orden", imagen destacada = foto de fondo.
const SLIDE_CAMPOS = array(
	'etiqueta'  => 'Etiqueta (ej. Bienvenida)',
	'boton_txt' => 'Texto del botón',
	'boton_url' => 'URL del botón',
	'franja'    => 'Franja destacada (ej. VINCULACIÓN · EMPRENDIMIENTO)',
);

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'slide_campos', 'Datos del slide', function ( $post ) {
		wp_nonce_field( 'slide_campos', 'slide_nonce' );
		foreach ( SLIDE_CAMPOS as $k => $label ) {
			$v = get_post_meta( $post->ID, $k, true );
			echo '<p><label><strong>' . esc_html( $label ) . '</strong><br>';
			echo '<input type="text" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '" style="width:100%">';
			echo '</label></p>';
		}
	}, 'slide' );
} );

add_action( 'save_post_slide', function ( $id ) {
	if ( ! isset( $_POST['slide_nonce'] ) || ! wp_verify_nonce( $_POST['slide_nonce'], 'slide_campos' )
		|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	foreach ( array_keys( SLIDE_CAMPOS ) as $k ) {
		update_post_meta( $id, $k, sanitize_text_field( wp_unslash( $_POST[ $k ] ?? '' ) ) );
	}
} );

// Un elemento del menú principal con submenú es título de sección, no enlace: su página ya está entre los hijos.
// Con url "#" menu.js lo convierte en botón; sin "current" no se marca activo (queda como ancestro del hijo actual).
add_filter( 'wp_nav_menu_objects', function ( $items, $args ) {
	if ( isset( $args->theme_location ) && 'principal' === $args->theme_location ) {
		foreach ( $items as $item ) {
			if ( in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
				$item->url     = '#';
				$item->current = false;
				$item->classes = array_diff( (array) $item->classes, array( 'current-menu-item', 'current_page_item' ) );
			}
		}
	}
	return $items;
}, 10, 2 );

// Marca el enlace de la página actual con la clase "activo" del CSS.
add_filter( 'nav_menu_link_attributes', function ( $atts, $item, $args ) {
	if ( isset( $args->theme_location ) && 'principal' === $args->theme_location && $item->current && false === strpos( $item->url, '#' ) ) {
		$atts['class'] = 'activo';
	}
	return $atts;
}, 10, 3 );

// Documentos PDF (miembros, actas y resoluciones).
// Icono por formato de archivo (PDF, XLS, DOC…), lo usan las listas de documentos, la búsqueda y la biblioteca.
require get_template_directory() . "/inc/arch.php";

require get_template_directory() . "/inc/documentos.php";
require get_template_directory() . "/inc/documentos-vista.php";

// Páginas de accesos en tarjetas a partir de un menú ([enlaces menu="slug"]).
require get_template_directory() . "/inc/enlaces.php";

// Carrusel del personal con autoridad destacada ([equipo]).
require get_template_directory() . "/inc/equipo.php";
require get_template_directory() . "/inc/slide-duotono.php";
require get_template_directory() . "/inc/archivos-lista.php";
require get_template_directory() . "/inc/pestanas.php";
// Estantes de la biblioteca de archivos ([biblioteca]).
require get_template_directory() . "/inc/biblioteca.php";
// Tarjetas de acceso rápido ([accesos]).
require get_template_directory() . "/inc/accesos.php";
require get_template_directory() . "/inc/sistemas-modal.php";

require get_template_directory() . "/inc/slide-admin.php";

// Búsqueda con documentos, página 404 y datos para buscadores y redes.
require get_template_directory() . "/inc/busqueda.php";
require get_template_directory() . "/inc/chatbot.php";
require get_template_directory() . "/inc/seo.php";

// Horario de atención editable.
require get_template_directory() . "/inc/horario.php";

// Organigrama de personal editable (Personal / Áreas del organigrama).
require get_template_directory() . "/inc/organigrama.php";
require get_template_directory() . "/inc/medios.php";
require get_template_directory() . "/inc/documentos-admin.php";
require get_template_directory() . "/inc/admin-guia.php";
require get_template_directory() . "/inc/editor.php";
require get_template_directory() . "/inc/seguridad.php";
require get_template_directory() . "/inc/host-dinamico.php";
require get_template_directory() . "/inc/identidad.php";
require get_template_directory() . "/inc/seguridad-contenido.php";
require get_template_directory() . "/inc/slide-vista.php";
require get_template_directory() . "/inc/vista-previa.php";
require get_template_directory() . "/inc/pagina-banner.php";
require get_template_directory() . "/inc/patrones.php";
require get_template_directory() . "/inc/editor-bloques.php";
require get_template_directory() . "/inc/personalizar.php";
require get_template_directory() . "/inc/rol.php";
