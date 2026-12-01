<?php
/**
 * Arknights Terminal theme bootstrap.
 *
 * @package Arknights_Terminal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AK_THEME_VERSION', '1.1.0' );
define( 'AK_THEME_DIR', get_template_directory() );
define( 'AK_THEME_URI', get_template_directory_uri() );

$ak_includes = array(
	'/inc/customizer.php',
	'/inc/setup.php',
	'/inc/assets.php',
	'/inc/rewrite.php',
	'/inc/taxonomy-image.php',
	'/inc/template-tags.php',
	'/inc/comments-logic.php',
	'/inc/ajax.php',
	'/inc/migrate-hsiren.php',
);

foreach ( $ak_includes as $ak_file ) {
	$ak_path = AK_THEME_DIR . $ak_file;
	if ( file_exists( $ak_path ) ) {
		require_once $ak_path;
	}
}
