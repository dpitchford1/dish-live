<?php
/**
 * Money / currency helper.
 *
 * The plugin stores all monetary values as integer cents (e.g. $45.00 = 4500).
 * This helper converts between cents and display strings, always respecting
 * the currency symbol, decimal separator, and thousands separator stored in
 * Dish plugin settings (falling back to sensible CAD defaults).
 *
 * Usage:
 *   echo MoneyHelper::cents_to_display( 4500 );   // "$45.00"
 *   $cents = MoneyHelper::display_to_cents( '45.00' );  // 4500
 *
 * @package Dish\Events\Helpers
 */

declare( strict_types=1 );

namespace Dish\Events\Helpers;

use Dish\Events\Admin\Settings;

/**
 * Class MoneyHelper
 */
final class MoneyHelper {

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Convert an integer cent value to a formatted currency string.
	 *
	 * @param int  $cents       Amount in cents (e.g. 4500).
	 * @param bool $symbol      Whether to prepend the currency symbol. Default true.
	 * @return string           e.g. "$45.00"
	 */
	public static function cents_to_display( int $cents, bool $symbol = true ): string {
		[ $negative, $whole, $fraction ] = self::split_cents( $cents );
		$formatted = number_format( (int) $whole, 0, '', self::thousands_sep() )
			. self::decimal_sep()
			. $fraction;

		if ( $negative ) {
			$formatted = '-' . $formatted;
		}

		if ( $symbol ) {
			$formatted = self::currency_symbol() . $formatted;
		}

		return $formatted;
	}

	/**
	 * Return integer cents as an ungrouped decimal string.
	 *
	 * @param int $cents Amount in cents.
	 * @return string e.g. "45.00"
	 */
	public static function cents_to_decimal( int $cents ): string {
		[ $negative, $whole, $fraction ] = self::split_cents( $cents );
		$value = $whole . '.' . $fraction;

		return $negative ? '-' . $value : $value;
	}

	/**
	 * Parse a user-supplied price string into integer cents.
	 *
	 * Strips currency symbol, thousands separators, and whitespace before
	 * converting to cents. Accepts both "45.00" and "$45.00".
	 *
	 * @param string $display e.g. "$45.00" or "45.00" or "45"
	 * @return int            e.g. 4500. Returns 0 for unparseable input.
	 */
	public static function display_to_cents( string $display ): int {
		// Strip everything that isn't a digit, dot, or comma.
		$clean = preg_replace( '/[^\d.,]/', '', trim( $display ) );

		if ( null === $clean || '' === $clean ) {
			return 0;
		}

		$dec = self::decimal_sep();
		$tho = self::thousands_sep();

		if ( '' !== $tho ) {
			$clean = str_replace( $tho, '', $clean );
		}

		$parts = explode( $dec, $clean, 2 );
		$whole = ctype_digit( $parts[0] ?? '' ) ? ltrim( $parts[0], '0' ) : '';
		$whole = '' !== $whole ? $whole : '0';
		$fraction_raw = $parts[1] ?? '';

		if ( '' !== $fraction_raw && ! ctype_digit( $fraction_raw ) ) {
			return 0;
		}

		$fraction = (int) str_pad( substr( $fraction_raw, 0, 2 ), 2, '0' );
		if ( isset( $fraction_raw[2] ) && (int) $fraction_raw[2] >= 5 ) {
			++$fraction;
		}

		$max_whole    = intdiv( PHP_INT_MAX, 100 );
		$max_fraction = PHP_INT_MAX % 100;
		if ( strlen( $whole ) > strlen( (string) $max_whole ) ) {
			return 0;
		}

		$whole_int = (int) $whole;
		if ( $whole_int > $max_whole || ( $whole_int === $max_whole && $fraction > $max_fraction ) ) {
			return 0;
		}

		return $whole_int * 100 + $fraction;
	}

	/**
	 * Format a decimal price as a display string.
	 *
	 * @param int|string $price  Dollar amount, e.g. 45 or "45.00".
	 * @param bool       $symbol Whether to prepend the currency symbol.
	 * @return string
	 */
	public static function format_price( int|string $price, bool $symbol = true ): string {
		return self::cents_to_display( self::display_to_cents( (string) $price ), $symbol );
	}

	// -------------------------------------------------------------------------
	// Internals
	// -------------------------------------------------------------------------

	/**
	 * Split an integer cent value without overflow-prone absolute-value math.
	 *
	 * @return array{bool,string,string}
	 */
	private static function split_cents( int $cents ): array {
		$digits   = (string) $cents;
		$negative = str_starts_with( $digits, '-' );
		$digits   = ltrim( $digits, '-' );
		$digits   = str_pad( $digits, 3, '0', STR_PAD_LEFT );

		return [
			$negative,
			substr( $digits, 0, -2 ),
			substr( $digits, -2 ),
		];
	}

	/**
	 * Currency symbol from plugin settings. Default: "$".
	 *
	 * @return string
	 */
	private static function currency_symbol(): string {
		return (string) Settings::get( 'currency_symbol', '$' );
	}

	/**
	 * Decimal separator from plugin settings. Default: ".".
	 *
	 * @return string
	 */
	private static function decimal_sep(): string {
		return (string) Settings::get( 'decimal_separator', '.' );
	}

	/**
	 * Thousands separator from plugin settings. Default: ",".
	 *
	 * @return string
	 */
	private static function thousands_sep(): string {
		return (string) Settings::get( 'thousands_separator', ',' );
	}
}
