<?php
/**
 * Compatibility helpers: multibyte string functions with fallbacks.
 *
 * TobPress does not declare the mbstring extension as required, so
 * calling mb_* directly would fatal on hosts without it. These
 * wrappers use mbstring when present and degrade gracefully when
 * not: lowercasing/search fall back to the byte-wise functions
 * (exact for ASCII, and CJK text has no case to fold), and length
 * counts UTF-8 code points via PCRE when mb_strlen is missing.
 *
 * @package TobPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lowercase a string, multibyte-aware when mbstring is available.
 *
 * @param string $text Input.
 * @return string
 */
function tobpress_strtolower( $text ) {
	$text = (string) $text;
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

/**
 * Find $needle in $haystack (byte offset), or false when absent.
 * Both sides are expected pre-lowercased by the caller when doing
 * case-insensitive matching.
 *
 * @param string $haystack Haystack.
 * @param string $needle   Needle.
 * @return int|false
 */
function tobpress_strpos( $haystack, $needle ) {
	return function_exists( 'mb_strpos' )
		? mb_strpos( (string) $haystack, (string) $needle, 0, 'UTF-8' )
		: strpos( (string) $haystack, (string) $needle );
}

/**
 * Character length of a UTF-8 string without requiring mbstring.
 *
 * @param string $text Input.
 * @return int
 */
function tobpress_strlen( $text ) {
	$text = (string) $text;
	if ( function_exists( 'mb_strlen' ) ) {
		return mb_strlen( $text, 'UTF-8' );
	}
	// PCRE in UTF-8 mode counts code points; invalid UTF-8 makes
	// preg_match_all return false, in which case byte length is
	// the honest fallback.
	$count = preg_match_all( '/./us', $text );
	return false === $count ? strlen( $text ) : $count;
}

/**
 * Substring by character offset, multibyte-aware when available.
 *
 * @param string $text   Input.
 * @param int    $start  Start offset in characters.
 * @param int    $length Length in characters.
 * @return string
 */
function tobpress_substr( $text, $start, $length ) {
	return function_exists( 'mb_substr' )
		? mb_substr( (string) $text, $start, $length, 'UTF-8' )
		: substr( (string) $text, $start, $length );
}
