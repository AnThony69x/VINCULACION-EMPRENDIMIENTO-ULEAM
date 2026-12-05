<?php
// Caja "Así se verá" en slides, personal, documentos y preguntas: el mismo marcado y CSS de la web dentro de un marco aislado,
// para no mezclar estilos con el administrador. Se actualiza al guardar.

function uleam_marco( $cuerpo, $alto, $ancho = 100 ) {
	$archivos = glob( get_template_directory() . '/assets/css/*.css' );
	$hojas    = array( 'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap' );
	if ( $una = uleam_hoja_colores( $archivos ) ) {
		$hojas[] = $una;
	} else {
		foreach ( $archivos as $f ) {
			$hojas[] = get_template_directory_uri() . '/assets/css/' . basename( $f ) . '?ver=' . filemtime( $f );
		}
	}
	$doc = '<!doctype html><meta charset="utf-8">';
	foreach ( $hojas as $h ) {
		$doc .= '<link rel="stylesheet" href="' . esc_url( $h ) . '">';
	}
	$doc .= '<style>*{animation:none!important}body{margin:0;overflow:hidden}</style>' . $cuerpo;
	// $ancho > 100: se dibuja más grande y se reduce, para ver la versión de escritorio en poco espacio.
	$z = 100 / $ancho;
	echo '<div style="height:' . (int) ( $alto * $z ) . 'px;overflow:hidden;border:1px solid #dcdcde;border-radius:8px"><iframe title="Así se verá" sandbox="" tabindex="-1" style="border:0;width:' . (int) $ancho . '%;height:' . (int) $alto . 'px;transform:scale(' . esc_attr( $z ) . ');transform-origin:0 0" srcdoc="' . htmlspecialchars( $doc, ENT_QUOTES, 'UTF-8', true ) . '"></iframe></div>';
	echo '<p class="description">Así se ve en la web. Se actualiza al guardar.</p>';
}

function uleam_vista_de( $p ) {
	if ( 'auto-draft' === $p->post_status ) {
		echo '<p class="description">Guarde para ver cómo queda.</p>';
		return;
	}
	if ( 'slide' === $p->post_type ) {
		ob_start();
		// El lado "alternar" depende del puesto en el carrusel, igual que en la portada (index.php).
		$orden = get_posts( array( 'post_type' => 'slide', 'orderby' => 'menu_order', 'order' => 'ASC', 'numberposts' => 10, 'fields' => 'ids' ) );
		uleam_slide_pintar( $p, (int) array_search( $p->ID, $orden, true ), ' on' );
		uleam_marco( '<div class="hero" style="height:620px;min-height:0"><div class="slider">' . ob_get_clean() . '</div></div>', 620, 200 );
	} elseif ( 'persona' === $p->post_type ) {
		$area  = wp_get_post_terms( $p->ID, 'area' )[0] ?? null;
		$color = $area ? ( get_term_meta( $area->term_id, 'color', true ) ?: ULEAM_AZUL ) : ULEAM_AZUL;
		$main  = '1' === get_post_meta( $p->ID, 'principal', true );
		$card  = oc_tarjeta( $p, $main ? 'oc-main' : '', $main && $area ? get_term_meta( $area->term_id, 'insignia', true ) : '', $color, get_post_meta( $p->ID, 'cargo', true ) ?: ( $area->name ?? '' ) );
		uleam_marco( '<div class="eq" style="justify-content:center;display:flex;padding:20px"><div style="width:300px;--area-soft:#eef3f8">' . $card . '</div></div>', 460 );
	} elseif ( 'documento' === $p->post_type ) {
		$url = doc_url( $p->ID );
		uleam_marco( '<main class="pagina-cont" style="padding:16px"><ul style="list-style:none;padding:0">' . uleam_fila_archivo( esc_html( get_the_title( $p ) ), $url ) . '</ul></main>', 130 );
	} else {
		uleam_marco( '<div class="cb-msgs" style="min-height:260px"><div class="cb-fila yo"><div class="cb-m yo">' . esc_html( get_the_title( $p ) ) . '</div></div><div class="cb-fila bot"><div class="cb-m bot">' . wp_kses_post( wpautop( $p->post_content ) ) . '</div></div></div>', 260 );
	}
}

add_action( 'add_meta_boxes', function ( $tipo ) {
	if ( in_array( $tipo, array( 'slide', 'persona', 'documento', 'faq' ), true ) ) {
		add_meta_box( 'uleam_vista', 'Así se verá', 'uleam_vista_de', $tipo, 'normal', 'low' );
	}
} );

// Las preguntas del asistente son texto corto: editor clásico, con la vista del chat a la mano.
add_filter( 'use_block_editor_for_post_type', fn( $usa, $tipo ) => 'faq' === $tipo ? false : $usa, 10, 2 );
