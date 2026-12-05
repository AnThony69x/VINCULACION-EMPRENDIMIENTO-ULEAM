<?php
// Foto de fondo del slide en "Azul institucional": copia en duotono (sombras azul profundo, luces azul grisáceo),
// misma receta que el sitio de Calidad. Se genera una vez junto al original (…-azul-v1.jpg); el original no se toca.
function uleam_duotono( $id ) {
	$ruta = $id ? wp_get_original_image_path( $id ) : '';
	$url  = $id ? wp_get_original_image_url( $id ) : '';
	if ( ! $ruta || ! $url || ! file_exists( $ruta ) || ! function_exists( 'imagecreatefromstring' ) ) {
		return '';
	}
	$colores = uleam_colores();
	$destino = preg_replace( '/\.[^.]+$/', '', $ruta ) . ( $colores ? '-duo-' . substr( md5( $colores[0] ), 0, 8 ) . '.jpg' : '-azul-v1.jpg' );
	$salida  = str_replace( wp_basename( $ruta ), wp_basename( $destino ), $url );
	if ( file_exists( $destino ) && filemtime( $destino ) >= filemtime( $ruta ) ) {
		return $salida;
	}
	$img = @imagecreatefromstring( (string) file_get_contents( $ruta ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	if ( ! $img ) {
		return '';
	}
	$ancho  = min( 1600, imagesx( $img ) );
	$alto   = (int) round( $ancho * imagesy( $img ) / imagesx( $img ) );
	$lienzo = imagecreatetruecolor( $ancho, $alto );
	imagecopyresampled( $lienzo, $img, 0, 0, 0, 0, $ancho, $alto, imagesx( $img ), imagesy( $img ) );
	imagefilter( $lienzo, IMG_FILTER_GRAYSCALE );
	imagefilter( $lienzo, IMG_FILTER_CONTRAST, -10 );
	// Gris → paleta de 256 tonos → cada tono se reemplaza por su azul.
	imagetruecolortopalette( $lienzo, false, 256 );
	$oscuro = array( 0, 22, 58 );
	$claro  = array( 118, 152, 196 );
	if ( $colores ) {
		$oscuro = uleam_mapear( $oscuro, $colores );
		$claro  = uleam_mapear( $claro, $colores );
	}
	for ( $i = 0, $n = imagecolorstotal( $lienzo ); $i < $n; $i++ ) {
		$t = imagecolorsforindex( $lienzo, $i )['red'] / 255;
		imagecolorset( $lienzo, $i, (int) ( $oscuro[0] + ( $claro[0] - $oscuro[0] ) * $t ), (int) ( $oscuro[1] + ( $claro[1] - $oscuro[1] ) * $t ), (int) ( $oscuro[2] + ( $claro[2] - $oscuro[2] ) * $t ) );
	}
	imagepalettetotruecolor( $lienzo );
	return imagejpeg( $lienzo, $destino, 78 ) ? $salida : '';
}
