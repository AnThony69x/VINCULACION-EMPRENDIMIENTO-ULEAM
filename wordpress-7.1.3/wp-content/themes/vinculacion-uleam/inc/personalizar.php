<?php
// Personalizador ordenado: un panel "Configuración del sitio" con una sección por tema. Los nombres de los ajustes no cambian.

add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'uleam', array( 'title' => 'Vinculación ULEAM', 'priority' => 30 ) );
	$c->add_setting( 'uleam_email', array( 'default' => ULEAM_CORREO, 'sanitize_callback' => 'sanitize_email' ) );
	$c->add_control( 'uleam_email', array( 'section' => 'uleam', 'label' => 'Correo de la barra superior', 'type' => 'email' ) );
	foreach ( REDES as $k => $r ) {
		$c->add_setting( "uleam_$k", array( 'default' => $r[1], 'sanitize_callback' => 'esc_url_raw' ) );
		$c->add_control( "uleam_$k", array( 'section' => 'uleam', 'label' => $r[0] . ' (URL, vacío = no se muestra)', 'type' => 'url' ) );
		$c->add_setting( "uleam_{$k}_barra", array( 'default' => $r[2], 'sanitize_callback' => 'rest_sanitize_boolean' ) );
		$c->add_control( "uleam_{$k}_barra", array( 'section' => 'uleam', 'label' => 'Mostrar ' . $r[0] . ' en la barra superior', 'type' => 'checkbox' ) );
	}
	$c->add_setting( 'uleam_siguenos', array( 'default' => ULEAM_SIGUENOS, 'sanitize_callback' => 'sanitize_text_field' ) );
	$c->add_control( 'uleam_siguenos', array( 'section' => 'uleam', 'label' => 'Texto junto a las redes (barra superior y pie)', 'type' => 'text' ) );
	$c->add_setting( 'uleam_buscar', array( 'default' => ULEAM_BUSCAR, 'sanitize_callback' => 'sanitize_text_field' ) );
	$c->add_control( 'uleam_buscar', array( 'section' => 'uleam', 'label' => 'Texto de ayuda del buscador', 'type' => 'text' ) );
	$c->add_setting( 'uleam_slide_seg', array( 'default' => 6, 'sanitize_callback' => fn( $v ) => min( 30, max( 3, absint( $v ) ) ) ) );
	$c->add_control( 'uleam_slide_seg', array( 'section' => 'uleam', 'label' => 'Segundos que dura cada slide de la portada (3 a 30)', 'type' => 'number', 'input_attrs' => array( 'min' => 3, 'max' => 30 ) ) );
	$c->add_setting( 'uleam_slide_auto', array( 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
	$c->add_control( 'uleam_slide_auto', array( 'section' => 'uleam', 'label' => 'Cambiar los slides de la portada automáticamente', 'type' => 'checkbox' ) );
	$c->add_setting( 'uleam_bus_max', array( 'default' => 50, 'sanitize_callback' => fn( $v ) => min( 500, max( 10, absint( $v ) ) ) ) );
	$c->add_control( 'uleam_bus_max', array( 'section' => 'uleam', 'label' => 'Documentos que se listan como máximo en la búsqueda (10 a 500)', 'type' => 'number', 'input_attrs' => array( 'min' => 10, 'max' => 500 ) ) );
	foreach ( ULEAM_PIE_COLS as $k => $d ) {
		$c->add_setting( "uleam_$k", array( 'default' => $d[1], 'sanitize_callback' => 'textarea' === $d[2] ? 'sanitize_textarea_field' : 'sanitize_text_field' ) );
		$c->add_control( "uleam_$k", array( 'section' => 'uleam', 'label' => $d[0], 'type' => $d[2] ) );
	}
	$c->add_setting( 'uleam_pie_texto', array( 'default' => ULEAM_PIE, 'sanitize_callback' => 'sanitize_textarea_field' ) );
	$c->add_control( 'uleam_pie_texto', array( 'section' => 'uleam', 'label' => 'Texto del pie ({año} = año actual, se actualiza solo)', 'type' => 'textarea' ) );
} );

// Secciones del panel: id => [título, ayuda]. Las que ya existen (identidad, horario, asistente) se mueven al panel.
const PER_SECCIONES = array(
	'title_tagline'  => array( 'Logo, nombre y favicon', 'El favicon es el "Icono del sitio": el dibujo de la pestaña del navegador.' ),
	'uleam_colores'  => array( 'Colores', 'Elija una paleta. Los colores institucionales son los de siempre.' ),
	'uleam_contacto' => array( 'Contacto y redes sociales', 'Correo y redes de la barra superior y del pie.' ),
	'uleam_portada'  => array( 'Portada (carrusel)', 'Las imágenes y textos de cada slide se editan en el menú "Slides del hero".' ),
	'uleam_pie'      => array( 'Pie de página', 'Los enlaces del pie se arman en Apariencia → Menús → «Enlaces del pie».' ),
	'uleam_horario'  => array( 'Horario de atención', '' ),
	'uleam_docs'     => array( 'Documentos', 'Textos y opciones de las listas de documentos.' ),
	'uleam_busqueda' => array( 'Buscador y página no encontrada', '' ),
	'uleam_chat'     => array( 'Asistente (chat)', 'Las preguntas se editan en el menú «Preguntas frecuentes».' ),
);

// A qué sección va cada ajuste que otros archivos registran en la antigua sección "uleam".
function per_seccion( $id ) {
	$reglas = array(
		'uleam_portada'  => '/^uleam_slide_/',
		'uleam_pie'      => '/^uleam_pie_/',
		'uleam_docs'     => '/^uleam_(doc|hist|ci)_/',
		'uleam_busqueda' => '/^uleam_(bus|e404|buscar)/',
		'title_tagline'  => '/^uleam_meta_desc$/',
	);
	foreach ( $reglas as $s => $r ) {
		if ( preg_match( $r, $id ) ) {
			return $s;
		}
	}
	return 'uleam_contacto';
}

add_action( 'customize_register', function ( $c ) {
	$c->add_panel( 'uleam_panel', array( 'title' => 'Configuración del sitio', 'priority' => 10 ) );
	$n = 10;
	foreach ( PER_SECCIONES as $id => $d ) {
		$s = $c->get_section( $id ) ?: $c->add_section( $id, array() );
		$s->panel       = 'uleam_panel';
		$s->title       = $d[0];
		$s->description = $d[1];
		$s->priority    = $n += 10;
	}
	foreach ( $c->controls() as $control ) {
		if ( 'uleam' === $control->section ) {
			$control->section = per_seccion( $control->id );
		}
	}
	$c->remove_section( 'uleam' );
	if ( $i = $c->get_control( 'site_icon' ) ) {
		$i->label       = 'Favicon (icono del sitio)';
		$i->description = 'Imagen cuadrada de 512 × 512 px o más. Si no sube ninguna, se usa el emblema de la Uleam.';
	}
	// Lápices en la vista previa: un clic sobre la zona abre su ajuste.
	if ( isset( $c->selective_refresh ) ) {
		foreach ( array( 'uleam_email' => '.topbar', 'uleam_pie_sobre' => '.pie-sobre', 'uleam_pie_texto' => '.pie-texto' ) as $id => $sel ) {
			$c->selective_refresh->add_partial( $id, array( 'selector' => $sel ) );
		}
	}
}, 100 );
