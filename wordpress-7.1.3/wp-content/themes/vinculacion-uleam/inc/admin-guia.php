<?php
// Ayudas de administración: panel de inicio con botones, aviso claro al editar páginas con contenido automático
// y columna "Qué muestra" en la lista de páginas.

// Pantalla de menús abierta directamente en el menú de esa ubicación.
function uleam_menu_admin( $ubicacion ) {
	$id = (int) ( get_nav_menu_locations()[ $ubicacion ] ?? 0 );
	return 'nav-menus.php' . ( $id ? '?action=edit&menu=' . $id : '' );
}

// Shortcode → qué es y dónde se cambia su contenido (todo editable sin código).
function uleam_guia_bloques() {
	$doc = array( 'Documentos', 'Esta lista se arma sola con los documentos subidos. Para agregar uno, súbalo desde Documentos.', array( 'Subir un documento' => 'post-new.php?post_type=documento', 'Subir varios' => 'edit.php?post_type=documento&page=doc-varios', 'Ver todos' => 'edit.php?post_type=documento' ) );
	$per = array( 'Equipo de personal', 'Se arma solo con las personas registradas. Agregue o edite personas desde Personal.', array( 'Añadir persona' => 'post-new.php?post_type=persona', 'Ver personal' => 'edit.php?post_type=persona' ) );
	$hor = array( 'Horario y contacto', 'El horario, correo y ubicación se cambian en Personalizar → Configuración del sitio → Horario de atención.', array( 'Editar el horario' => 'customize.php?autofocus[section]=uleam_horario' ) );
	$acc = array( 'Accesos rápidos', 'Las tarjetas salen del menú «Accesos rápidos». Cámbielas en Apariencia → Menús.', array( 'Editar los accesos' => uleam_menu_admin( 'accesos' ) ) );
	return array( 'consejo' => $doc, 'organigrama' => $per, 'equipo' => $per, 'horario' => $hor, 'accesos' => $acc, 'biblioteca' => $doc, 'pestanas' => array( 'Página con pestañas', 'Cada pestaña es una página aparte (su título, extracto y contenido). Edítela desde Páginas.', array( 'Ver páginas' => 'edit.php?post_type=page' ) ), 'enlaces' => array( 'Tarjetas de enlaces', 'Las tarjetas salen del menú elegido. Cámbielas en Apariencia → Menús.', array( 'Editar menús' => 'nav-menus.php' ) ) );
}

function uleam_guia_de( $contenido ) {
	foreach ( uleam_guia_bloques() as $sc => $g ) {
		if ( has_shortcode( $contenido, $sc ) ) {
			return $g;
		}
	}
	return null;
}

// El editor muestra la página con el aspecto real del sitio (tipografía, colores y tarjetas).
add_action( 'after_setup_theme', function () {
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap', 'assets/css/07-mision-vision.css', 'assets/admin/editor.css' ) );
} );
// Variables de color y espacios: se toman de 01-base.css para no duplicar la paleta.
add_filter( 'block_editor_settings_all', function ( $s ) {
	preg_match_all( '/:root\{[^}]*\}/', (string) file_get_contents( get_template_directory() . '/assets/css/01-base.css' ), $m );
	$s['styles'][] = array( 'css' => implode( '', $m[0] ) );
	return $s;
} );
add_action( 'enqueue_block_editor_assets', function () {
	$f = get_template_directory() . '/assets/admin/admin.css';
	wp_enqueue_style( 'uleam-admin', get_template_directory_uri() . '/assets/admin/admin.css', array(), filemtime( $f ) );
	// Sin la guía de bienvenida en inglés/ventana emergente al abrir el editor.
	wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/preferences").set("core/edit-post","welcomeGuide",false);});' );
} );

// Aviso dentro del editor: aparece arriba, con botones, en lugar de dejar al usuario frente a "[consejo]".
add_action( 'enqueue_block_editor_assets', function () {
	$s = get_current_screen();
	$p = get_post();
	if ( ! $s || 'page' !== $s->post_type || ! $p ) {
		return;
	}
	if ( ! ( $g = uleam_guia_de( $p->post_content ) ) ) { // página de texto libre: explica dónde va cada dato del banner
		wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("info","Escriba el texto debajo del título. El título de la página es el encabezado del banner; su subtítulo está en Extracto y las etiquetas en el panel lateral (icono de la derecha, arriba). Para cambiar algo, haga clic sobre el texto y escriba.",{isDismissible:true});});' );
		return;
	}
	$acciones = array();
	foreach ( $g[2] as $l => $u ) {
		$acciones[] = array( 'label' => $l, 'url' => admin_url( $u ), 'variant' => $acciones ? 'secondary' : 'primary' );
	}
	wp_add_inline_script( 'wp-edit-post', 'wp.domReady(function(){wp.data.dispatch("core/notices").createNotice("info",' . wp_json_encode( $g[0] . ': ' . $g[1] . ' No borre el recuadro azul punteado que verá más abajo.' ) . ',{isDismissible:false,actions:' . wp_json_encode( $acciones ) . '});});' );
} );

// Lista de páginas: sin Autor ni Comentarios (no se usan) y con "Qué muestra" junto al título.
add_filter( 'manage_pages_columns', fn( $c ) => array( 'cb' => $c['cb'], 'title' => $c['title'], 'uleam_guia' => 'Qué muestra', 'date' => $c['date'] ) );
add_action( 'manage_pages_custom_column', function ( $col, $id ) {
	if ( 'uleam_guia' !== $col ) {
		return;
	}
	$g = uleam_guia_de( get_post_field( 'post_content', $id ) );
	echo $g ? esc_html( $g[0] ) . ' <small>(se llena solo)</small>' : 'Texto e imágenes editables';
}, 10, 2 );

add_action( 'admin_init', fn() => remove_action( 'welcome_panel', 'wp_welcome_panel' ) ); // el panel de bienvenida de WordPress tapa las tareas habituales
add_filter( 'get_user_option_screen_layout_dashboard', fn() => 1 ); // una columna: la tarjeta de tareas usa todo el ancho

// Panel de inicio: una sola tarjeta con las tareas habituales. Cada botón sale solo si el usuario puede hacer la tarea.
function uleam_tareas() {
	$per = fn( $s ) => "customize.php?autofocus[section]=$s";
	return array( // grupo => [ título, ayuda, dirección, icono, permiso ]
		'Contenido'  => array(
			array( 'Editar una página', 'Textos, imágenes y secciones', 'edit.php?post_type=page', 'lapiz', 'edit_pages' ),
			array( 'Crear una página', 'Elija una plantilla y escriba', 'post-new.php?post_type=page', 'copy', 'edit_pages' ),
			array( 'Imágenes de la portada', 'Slides del carrusel', 'edit.php?post_type=slide', 'monitor', 'edit_posts' ),
			array( 'Personal', 'Añadir o editar personas', 'edit.php?post_type=persona', 'users', 'edit_posts' ),
			array( 'Preguntas del asistente', 'Respuestas del chat', 'edit.php?post_type=faq', 'message-circle', 'edit_posts' ),
		),
		'Documentos' => array(
			array( 'Subir un documento', 'Un acta, informe o formato', 'post-new.php?post_type=documento', 'file-text', 'edit_posts' ),
			array( 'Subir varios documentos', 'Muchos archivos de una vez', 'edit.php?post_type=documento&page=doc-varios', 'archive', 'upload_files' ),
			array( 'Secciones de documentos', 'Crear apartados y elegir su icono', 'edit-tags.php?taxonomy=seccion&post_type=documento', 'folder', 'manage_categories' ),
		),
		'Diseño y datos' => array(
			array( 'Logo y favicon', 'Logo, nombre e icono de la pestaña', $per( 'title_tagline' ), 'star', 'edit_theme_options' ),
			array( 'Menú del sitio', 'Opciones y submenús de arriba', uleam_menu_admin( 'principal' ), 'menu', 'edit_theme_options' ),
			array( 'Accesos rápidos', 'Tarjetas de la portada', uleam_menu_admin( 'accesos' ), 'target', 'edit_theme_options' ),
			array( 'Contacto y redes', 'Correo y redes sociales', $per( 'uleam_contacto' ), 'mail', 'edit_theme_options' ),
			array( 'Horario y ubicación', 'Horas, días y dirección', $per( 'uleam_horario' ), 'calendar', 'edit_theme_options' ),
			array( 'Pie de página', 'Textos de abajo', $per( 'uleam_pie' ), 'landmark', 'edit_theme_options' ),
		),
	);
}

add_action( 'wp_dashboard_setup', function () {
	global $wp_meta_boxes;
	$wp_meta_boxes['dashboard'] = array(); // quita widgets que no se usan (novedades de WordPress, borradores rápidos…)
	wp_add_dashboard_widget( 'uleam_inicio', '¿Qué desea hacer hoy?', function () {
		foreach ( uleam_tareas() as $grupo => $tareas ) {
			if ( ! $tareas = array_filter( $tareas, fn( $x ) => current_user_can( $x[4] ) ) ) {
				continue;
			}
			echo '<h3 class="dx-grupo">' . esc_html( $grupo ) . '</h3><div class="dx-inicio">';
			foreach ( $tareas as $x ) {
				echo '<a href="' . esc_url( admin_url( $x[2] ) ) . '">' . uleam_icon( $x[3] ) . '<b>' . esc_html( $x[0] ) . '</b><span>' . esc_html( $x[1] ) . '</span></a>';
			}
			echo '</div>';
		}
	} );
	// La tarjeta ocupa la parte principal del panel.
	$wp_meta_boxes['dashboard']['normal']['core'] = array( 'uleam_inicio' => $wp_meta_boxes['dashboard']['normal']['core']['uleam_inicio'] ?? array() );
} );

// Colores y tipografía institucionales en todo el administrador.
add_action( 'admin_enqueue_scripts', function () {
	$f = get_template_directory() . '/assets/admin/admin.css';
	wp_enqueue_style( 'uleam-admin', get_template_directory_uri() . '/assets/admin/admin.css', array(), filemtime( $f ) );
} );
// Textos de WordPress que la traducción al español deja en inglés en el menú.
add_filter( 'gettext', function ( $t, $o ) {
	return array( 'Add Page' => 'Añadir página', 'Collapse Menu' => 'Contraer menú', 'Add New Page' => 'Añadir página', 'Add Post' => 'Añadir entrada', 'Add New Post' => 'Añadir entrada', 'Library' => 'Biblioteca', 'Add Media File' => 'Añadir archivo', 'Add New Media File' => 'Añadir archivo' )[ $o ] ?? $t;
}, 10, 2 );
add_filter( 'gettext_with_context', function ( $t, $o ) {
	return array( 'Add Page' => 'Añadir página', 'Collapse Menu' => 'Contraer menú', 'Add Post' => 'Añadir entrada', 'Library' => 'Biblioteca', 'View' => 'Ver', 'Preview' => 'Vista previa' )[ $o ] ?? $t;
}, 10, 2 );
