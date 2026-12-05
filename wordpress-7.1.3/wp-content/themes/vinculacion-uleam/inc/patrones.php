<?php
// Secciones que se insertan con un clic (botón + → Patrones → "Secciones ULEAM") y plantillas al crear una página.
// El marcado es el mismo de las páginas ya hechas; los textos van como "Contenido pendiente".

function pat_b( $nombre, $html, $atts = array() ) {
	return "<!-- wp:$nombre" . ( $atts ? ' ' . wp_json_encode( $atts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) . " -->\n$html\n<!-- /wp:$nombre -->";
}
function pat_grupo( $clase, $dentro ) {
	return pat_b( 'group', '<div class="wp-block-group ' . $clase . '">' . $dentro . '</div>', array( 'className' => $clase ) );
}
function pat_p( $texto, $clase = '' ) {
	return pat_b( 'paragraph', '<p' . ( $clase ? " class=\"$clase\"" : '' ) . ">$texto</p>", $clase ? array( 'className' => $clase ) : array() );
}
function pat_h( $texto, $nivel = 2, $clase = '' ) {
	$a = ( 2 === $nivel ? array() : array( 'level' => $nivel ) ) + ( $clase ? array( 'className' => $clase ) : array() );
	return pat_b( 'heading', "<h$nivel class=\"wp-block-heading" . ( $clase ? " $clase" : '' ) . "\">$texto</h$nivel>", $a );
}
function pat_lista( $items ) {
	$li = implode( "\n\n", array_map( fn( $x ) => pat_b( 'list-item', "<li>$x</li>" ), $items ) );
	return pat_b( 'list', "<ul class=\"wp-block-list\">$li</ul>" );
}
function pat_boton( $texto, $url = '#' ) {
	$b = pat_b( 'button', '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $url ) . '">' . $texto . '</a></div>' );
	return pat_b( 'buttons', "<div class=\"wp-block-buttons inicio-ver\">$b</div>", array( 'className' => 'inicio-ver' ) );
}
function pat_cabeza( $kicker, $titulo ) {
	return pat_p( $kicker, 'kicker' ) . "\n\n" . pat_h( $titulo, 2, 'titulo' );
}
function pat_tarjetas( $extra, $iconos, $boton = false ) {
	$t = '';
	foreach ( $iconos as $i ) {
		$t .= pat_grupo( "obj ico-$i", pat_h( 'Título de la tarjeta', 3 ) . "\n\n" . pat_p( 'Contenido pendiente.' ) . ( $boton ? "\n\n" . pat_boton( 'Ingresar' ) : '' ) );
	}
	return pat_grupo( trim( "obj-lista $extra" ), $t );
}
function pat_mv() {
	$t = '';
	foreach ( array( 'Propósito y compromiso' => 'Misión', 'Horizonte institucional' => 'Visión' ) as $k => $h ) {
		$t .= pat_grupo( 'mv-tarjeta', pat_p( $k, 'mv-kick' ) . pat_h( $h ) . pat_p( 'Contenido pendiente.' ) . pat_lista( array( 'Etiqueta' ) ) );
	}
	return pat_grupo( 'mv-pag', $t );
}
function pat_anios() {
	$anio = wp_date( 'Y' );
	$d    = pat_b( 'details', "<details class=\"wp-block-details\"><summary><strong>Año $anio</strong> <em>1 proyecto</em></summary>" . pat_lista( array( 'Contenido pendiente<em>Carrera · Sede</em>' ) ) . '</details>' );
	return pat_grupo( 'obj-sec proyectos', pat_cabeza( 'Historial', 'Proyectos por año' ) . "\n\n" . $d );
}

// slug => [título, ayuda, contenido]
function uleam_patrones() {
	$texto    = pat_grupo( 'obj-sec', pat_cabeza( 'Antetítulo', 'Título de la sección' ) . pat_p( 'Contenido pendiente.', 'obj-intro' ) );
	$numeradas = pat_grupo( 'obj-sec', pat_cabeza( 'Antetítulo', 'Objetivos' ) . pat_tarjetas( 'obj-num', array( 'target', 'users', 'brujula' ) ) );
	$filas    = pat_grupo( 'obj-sec', pat_cabeza( 'Antetítulo', 'Lista destacada' ) . pat_tarjetas( 'obj-num obj-filas', array( 'gestion', 'enlace' ) ) );
	$accesos  = pat_grupo( 'obj-sec', pat_cabeza( 'Accesos', 'Tarjetas con botón' ) . pat_tarjetas( '', array( 'graduation-cap', 'users', 'capas' ), true ) );
	$archivos = pat_grupo( 'obj-sec', pat_cabeza( 'Descargas', 'Archivos' ) . pat_p( 'Escriba cada archivo en la lista y enlácelo al documento subido.', 'obj-intro' ) . pat_lista( array( 'Nombre del archivo — Contenido pendiente' ) ) );
	$portada  = pat_grupo( 'inicio-sec', pat_cabeza( 'Antetítulo', 'Sección de la portada' ) . pat_p( 'Contenido pendiente.' ) . pat_boton( 'Ver más' ) );
	return array(
		'texto'     => array( 'Texto con título', 'Antetítulo, título con raya roja y párrafo.', $texto ),
		'mision'    => array( 'Misión y Visión', 'Dos tarjetas con icono y etiquetas.', pat_mv() ),
		'numeradas' => array( 'Tarjetas numeradas', 'Objetivos o puntos con icono y número.', $numeradas ),
		'filas'     => array( 'Tarjetas en filas', 'Una tarjeta ancha por punto.', $filas ),
		'accesos'   => array( 'Tarjetas con botón', 'Sistemas o servicios con enlace.', $accesos ),
		'archivos'  => array( 'Lista de archivos', 'Filas con Ver y Descargar.', $archivos ),
		'anios'     => array( 'Proyectos o registros por año', 'Listas plegables con buscador.', pat_anios() ),
		'portada'   => array( 'Sección de portada', 'Para la página «Contenido de la portada».', $portada ),
	);
}

add_action( 'init', function () {
	register_block_pattern_category( 'uleam', array( 'label' => 'Secciones ULEAM' ) );
	foreach ( uleam_patrones() as $slug => $p ) {
		register_block_pattern( "uleam/$slug", array( 'title' => $p[0], 'description' => $p[1], 'content' => $p[2], 'categories' => array( 'uleam' ) ) );
	}
	$paginas = array(
		'pagina-texto'    => array( 'Página de texto', array( 'texto' ) ),
		'pagina-tarjetas' => array( 'Página con tarjetas', array( 'texto', 'numeradas' ) ),
		'pagina-archivos' => array( 'Página de descargas', array( 'archivos' ) ),
	);
	$todos = uleam_patrones();
	foreach ( $paginas as $slug => $p ) {
		register_block_pattern( "uleam/$slug", array( 'title' => $p[0], 'categories' => array( 'uleam' ), 'blockTypes' => array( 'core/post-content' ), 'postTypes' => array( 'page' ),
			'content' => implode( "\n\n", array_map( fn( $s ) => $todos[ $s ][2], $p[1] ) ) ) );
	}
} );
// Solo las secciones del sitio: sin los patrones genéricos de WordPress (otra línea gráfica).
add_action( 'after_setup_theme', fn() => remove_theme_support( 'core-block-patterns' ), 20 );
add_filter( 'should_load_remote_block_patterns', '__return_false' );
