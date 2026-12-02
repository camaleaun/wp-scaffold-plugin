<?php
/**
 * Computed variables for camaleaun/wp-scaffold-plugin.
 *
 * Receives $vars (slug, wp_version, and all resolved parameters) and
 * returns the array with additional computed keys added.
 *
 * Helpers are closures (not named functions) because the engine loads this
 * file with `require`, so it may be included more than once per process.
 *
 * Values meant for a specific context have a suffix:
 *   *_php  — content of a single-quoted PHP string literal.
 *   *_json — content of a JSON string (between the double quotes).
 *
 * @param array<string,mixed> $vars
 * @return array<string,mixed>
 */
return function ( array $vars ): array {
	$slug = (string) ( $vars['slug'] ?? '' );

	// Free-text values end up in PHP docblocks, readme.txt, JSON and PHP strings:
	// keep them on one line and never let them close a comment.
	$text = static function ( $value ): string {
		$value = trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) );
		return str_replace( '*/', '* /', $value );
	};

	// A valid PHP identifier from any string: words in StudlyCase,
	// non-identifier characters dropped, never starting with a digit.
	$identifier = static function ( string $value, string $fallback ): string {
		$value = str_replace( [ "'", '’' ], '', $value ); // Tom's → Toms, not TomS.
		$words = preg_split( '/[^A-Za-z0-9_\x80-\xff]+/', $value, -1, PREG_SPLIT_NO_EMPTY );
		$id    = implode( '', array_map( 'ucfirst', $words ) );
		if ( '' === $id ) {
			$id = $fallback;
		}
		if ( '' !== $id && ctype_digit( $id[0] ) ) {
			$id = '_' . $id;
		}
		return $id;
	};

	$php_string  = static fn ( string $value ): string => addcslashes( $value, "'\\" );
	$json_string = static fn ( string $value ): string => substr(
		(string) json_encode( $value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
		1,
		-1
	);

	foreach ( [ 'plugin_name', 'plugin_description', 'plugin_author', 'plugin_author_uri', 'plugin_uri' ] as $key ) {
		$vars[ $key ] = $text( $vars[ $key ] ?? '' );
	}

	// Defensive fallback; scaffold.yml already derives "My Plugin" from "my-plugin".
	if ( '' === $vars['plugin_name'] ) {
		$vars['plugin_name'] = ucwords( str_replace( [ '-', '_' ], ' ', $slug ) );
	}
	$name = $vars['plugin_name'];

	// Namespace: each space-separated word of the name becomes a segment,
	// "My Plugin" → My\Plugin, "Awesome-Plugin" → AwesomePlugin.
	$segments = array_map(
		static fn ( string $word ): string => $identifier( $word, '' ),
		preg_split( '/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY )
	);
	$segments = array_values( array_filter( $segments, 'strlen' ) );
	if ( ! $segments ) {
		$segments = [ $identifier( $slug, 'Plugin' ) ];
	}
	$namespace = implode( '\\', $segments );

	$vars['plugin_package']        = implode( '_', $segments );
	$vars['plugin_namespace']      = $namespace;
	$vars['plugin_namespace_test'] = $namespace . '\\Tests';

	// Composer PSR-4 keys: JSON-escaped (every backslash doubled) with the
	// mandatory trailing namespace separator.
	$vars['plugin_namespace_json']      = $json_string( $namespace . '\\' );
	$vars['plugin_namespace_test_json'] = $json_string( $namespace . '\\Tests\\' );

	// Constant prefix: my-plugin → MY_PLUGIN (MY_PLUGIN_VERSION, MY_PLUGIN_PATH, ...).
	$prefix = strtoupper( trim( (string) preg_replace( '/[^A-Za-z0-9]+/', '_', $slug ), '_' ) );
	if ( '' === $prefix ) {
		$prefix = 'PLUGIN';
	}
	if ( ctype_digit( $prefix[0] ) ) {
		$prefix = '_' . $prefix;
	}
	$vars['plugin_const_prefix'] = $prefix;

	$vars['textdomain']          = $slug;
	$vars['plugin_tested_up_to'] = $vars['wp_version'] ?? '';

	$vars['plugin_name_php'] = $php_string( $name );
	$vars['textdomain_php']  = $php_string( $slug );
	$vars['slug_php']        = $php_string( $slug );

	// Composer rejects the whole composer.json when authors[].homepage is not a URL
	// (e.g. the "YOUR SITE HERE" placeholder), so it is only emitted for real URLs.
	$vars['plugin_author_uri_is_url'] = false !== filter_var( $vars['plugin_author_uri'], FILTER_VALIDATE_URL );

	foreach ( [ 'plugin_description', 'plugin_author', 'plugin_author_uri', 'slug' ] as $key ) {
		$vars[ $key . '_json' ] = $json_string( (string) $vars[ $key ] );
	}

	return $vars;
};
