<?php
/**
 * Fasting status of a day: which of the four fasts is running, whether the day is a fast day
 * (Wednesday and Friday outside the fast-free weeks, a few fixed strict days) and whether it falls
 * in a fast-free week. It does not compute the allowances (fish, wine and oil): those vary between
 * calendars and are left to the printed church calendar.
 *
 * Pure PHP, unit-tested. Bounds: 'MM-DD' (fixed) or 'P+N' / 'P-N' (days from Pascha).
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Fasts.
 */
final class Fasts {

	/** The four fasting periods of the year (Great Lent includes Holy Week). */
	public const FASTS = array(
		'great-lent'     => array( 'P-48', 'P-1' ),
		'apostles-fast'  => array( 'P+57', '06-28' ),
		'dormition-fast' => array( '08-01', '08-14' ),
		'nativity-fast'  => array( '11-15', '12-24' ),
	);

	/** Fast-free weeks: Christmas to Theophany eve, Bright Week, the week after Pentecost, the week of the Publican and the Pharisee. */
	public const FAST_FREE = array(
		array( '12-25', '01-04' ),
		array( 'P+1', 'P+6' ),
		array( 'P+50', 'P+56' ),
		array( 'P-69', 'P-64' ),
	);

	/** Fixed strict fast days, whatever the weekday: Theophany eve, Beheading of St John, Exaltation of the Cross. */
	public const STRICT_DAYS = array( '01-05', '08-29', '09-14' );

	/**
	 * Status of a day. On the old calendar the fixed bounds and the strict days are Julian dates
	 * (the Nativity Fast runs from 28 November to 6 January in the civil calendar).
	 *
	 * @param \DateTimeImmutable $day      Day (only the date part is used).
	 * @param string             $calendar 'new' or 'old'.
	 * @return array{fast:string, fast_day:bool, fast_free:bool} fast = key from FASTS or ''.
	 */
	public static function day( \DateTimeImmutable $day, string $calendar = 'new' ): array {
		$day       = new \DateTimeImmutable( $day->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$fast      = '';
		$fast_free = false;
		foreach ( self::FASTS as $key => $bounds ) {
			if ( Paschalion::in_period( $day, $bounds[0], $bounds[1], $calendar ) ) {
				$fast = $key;
				break;
			}
		}
		foreach ( self::FAST_FREE as $bounds ) {
			if ( Paschalion::in_period( $day, $bounds[0], $bounds[1], $calendar ) ) {
				$fast_free = true;
				break;
			}
		}
		$iso = (int) $day->format( 'N' );
		if ( 'old' === $calendar ) {
			$jul    = Paschalion::civil_to_julian( $day );
			$church = sprintf( '%02d-%02d', $jul[1], $jul[2] );
		} else {
			$church = $day->format( 'm-d' );
		}
		$strict = in_array( $church, self::STRICT_DAYS, true );
		return array(
			'fast'      => $fast,
			'fast_day'  => '' !== $fast || $strict || ( ! $fast_free && ( 3 === $iso || 5 === $iso ) ),
			'fast_free' => $fast_free && ! $strict,
		);
	}
}
