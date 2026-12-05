<?php
// "/wp-admin" sin barra final: el servidor local muestra el panel, pero sus enlaces relativos (edit.php…)
// apuntan a la raíz y dan error. Se redirige a "/wp-admin/" antes de pedir la sesión.
if ( is_admin() && str_ends_with( (string) strtok( $_SERVER['REQUEST_URI'] ?? '', '?' ), '/wp-admin' ) ) {
	$q = (string) ( $_SERVER['QUERY_STRING'] ?? '' );
	wp_safe_redirect( admin_url( $q ? "?$q" : '' ) );
	exit;
}

// Enlaces guardados en la base con http://localhost:8002: se reescriben al host real de la
// petición (túnel, IP de la red, dominio), sin tocar la base de datos.
function uleam_reescribir_host( $html ) {
	return str_replace(
		array( 'http://localhost:8002', 'http:\/\/localhost:8002' ),
		array( home_url(), str_replace( '/', '\/', home_url() ) ),
		$html
	);
}
add_action( 'template_redirect', function () {
	if ( ! is_admin() && ! is_feed() ) {
		ob_start( 'uleam_reescribir_host' );
	}
}, 0 );
