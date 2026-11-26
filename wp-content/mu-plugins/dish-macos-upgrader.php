<?php
/**
 * Plugin Name: Dish macOS Upgrader Compatibility
 * Description: Ignore macOS metadata when WordPress validates extracted plugin and theme packages.
 */

if ( ! defined( 'ABSPATH' ) || 'Darwin' !== PHP_OS_FAMILY ) {
	return;
}

add_filter( 'upgrader_source_selection', static function ( $source ) {
	if ( is_wp_error( $source ) || ! is_string( $source ) || ! is_dir( $source ) ) {
		return $source;
	}

	$entries = scandir( $source );
	if ( false === $entries ) {
		return $source;
	}

	$package_directories = array();

	foreach ( $entries as $entry ) {
		if ( in_array( $entry, array( '.', '..', '.DS_Store', '__MACOSX' ), true ) ) {
			continue;
		}

		$path = trailingslashit( $source ) . $entry;
		if ( ! is_dir( $path ) ) {
			return $source;
		}

		$package_directories[] = $path;
	}

	if ( 1 !== count( $package_directories ) ) {
		return $source;
	}

	return trailingslashit( $package_directories[0] );
}, 9, 1 );
