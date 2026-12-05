<?php
// En las páginas, un elemento de lista que sea solo un enlace a un archivo se muestra como fila de documento
// (icono según el formato, Ver y Descargar). "Nombre — Contenido pendiente" se muestra como fila sin botones.
// Basta con escribir la lista en el editor; no hace falta ninguna clase.
function uleam_fila_archivo( $titulo, $url = '', $nota = '' ) {
	$ext = $url ? doc_ext( $url ) : '';
	$sub = $url ? $ext : 'Contenido pendiente';
	if ( $url ) {
		$dir  = wp_get_upload_dir();
		$rel  = explode( '/uploads/', (string) wp_parse_url( $url, PHP_URL_PATH ), 2 )[1] ?? '';
		$ruta = $rel && false === strpos( $rel, '..' ) ? $dir['basedir'] . '/' . rawurldecode( $rel ) : '';
		if ( $ruta && is_file( $ruta ) ) {
			$sub .= ' · ' . size_format( filesize( $ruta ), 1 );
		}
		$sub .= $nota ? ' · ' . trim( $nota, " ()" ) : '';
	}
	$botones = '';
	if ( $url ) {
		$u       = esc_url( $url );
		$nombre  = esc_attr( wp_strip_all_tags( $titulo ) );
		$botones = '<span class="doc-acciones"><a class="btn pq doc-ver" href="' . $u . '" target="_blank" rel="noopener" aria-label="Ver: ' . $nombre . '">' . uleam_icon( 'eye' ) . '<span>Ver</span></a>'
			. '<a class="btn azul pq doc-bajar" href="' . $u . '" download aria-label="Descargar: ' . $nombre . '">' . uleam_icon( 'download' ) . '<span>Descargar</span></a></span>';
	}
	return '<li class="doc-fila fila-arch' . ( $url ? '' : ' pendiente' ) . '">' . doc_arch( $url ) . '<span class="doc-t"><span>' . $titulo . '</span><small>' . esc_html( $sub ) . '</small></span>' . $botones . '</li>';
}

function uleam_listas_archivos( $html ) {
	$html = preg_replace_callback(
		'#<li>\s*<a\b[^>]*href="([^"]+\.(?:pdf|docx?|xlsx?|pptx?|zip|jpe?g|png|webp))"[^>]*>([^<]+)</a>\s*(\([^<()]*\))?\s*</li>#iu',
		fn( $m ) => uleam_fila_archivo( $m[2], html_entity_decode( $m[1] ), html_entity_decode( $m[3] ?? '' ) ),
		(string) $html
	);
	return preg_replace_callback( '#<li>([^<]+?)\s*(?:—|&\#8212;)\s*Contenido pendiente\s*</li>#u', fn( $m ) => uleam_fila_archivo( $m[1] ), (string) $html );
}
add_filter( 'the_content', 'uleam_listas_archivos', 20 );
