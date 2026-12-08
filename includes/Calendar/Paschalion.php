<?php
/**
 * Orthodox Paschalion: date of Pascha and of the movable feasts.
 *
 * Pure PHP, no WordPress dependency, so it can be unit-tested anywhere.
 * Pascha is computed on the Julian calendar (Meeus' Julian algorithm) and converted to the civil
 * (Gregorian) calendar. It does not need PHP's `calendar` extension (absent on some hosts).
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Paschalion helpers.
 */
final class Paschalion {

	/**
	 * Movable days, as offsets from Pascha (Romanian Orthodox usage).
	 * Keys are stable identifiers; display names live in FeastNames.
	 */
	public const MOVABLE = array(
		'publican-pharisee'   => -70,
		'prodigal-son'        => -63,
		'last-judgement'      => -56,
		'forgiveness-sunday'  => -49,
		'clean-monday'        => -48,
		'sunday-of-orthodoxy' => -42,
		'palm-sunday'         => -7,
		'holy-thursday'       => -3,
		'holy-friday'         => -2,
		'pascha'              => 0,
		'life-giving-spring'  => 5,
		'thomas-sunday'       => 7,
		'ascension'           => 39,
		'pentecost'           => 49,
		'holy-spirit-monday'  => 50,
		'all-saints-sunday'   => 56,
	);

	/** The two calendars for the fixed feasts. */
	public const CALENDARS = array( 'new', 'old' );

	/** First and last supported year (the Julian/Gregorian gap is 13 days in that range). */
	public const FIRST_YEAR = 1900;
	public const LAST_YEAR  = 2099;

	/**
	 * Date of Orthodox Pascha in the civil (Gregorian) calendar.
	 *
	 * @param int $year Year, 1900-2099.
	 * @return \DateTimeImmutable Midnight, in UTC; callers compare dates, not times.
	 * @throws \InvalidArgumentException Outside the supported range.
	 */
	public static function pascha( int $year ): \DateTimeImmutable {
		if ( $year < self::FIRST_YEAR || $year > self::LAST_YEAR ) {
			throw new \InvalidArgumentException( 'Supported years: 1900-2099.' );
		}
		$a     = $year % 4;
		$b     = $year % 7;
		$c     = $year % 19;
		$d     = ( 19 * $c + 15 ) % 30;
		$e     = ( 2 * $a + 4 * $b - $d + 34 ) % 7;
		$month = intdiv( $d + $e + 114, 31 );
		$day   = ( ( $d + $e + 114 ) % 31 ) + 1;
		return self::julian_to_civil( $year, $month, $day );
	}

	/**
	 * A Julian (old style) date as a civil (Gregorian) date. Works for any year through the Julian
	 * Day Number, so the gap is right everywhere: 12 days until 28 February 1900, 13 days from
	 * 1 March 1900 to 28 February 2100.
	 *
	 * @param int $year  Julian year.
	 * @param int $month Julian month.
	 * @param int $day   Julian day.
	 * @return \DateTimeImmutable Midnight, in UTC.
	 */
	public static function julian_to_civil( int $year, int $month, int $day ): \DateTimeImmutable {
		$a   = intdiv( 14 - $month, 12 );
		$y   = $year + 4800 - $a;
		$m   = $month + 12 * $a - 3;
		$jdn = $day + intdiv( 153 * $m + 2, 5 ) + 365 * $y + intdiv( $y, 4 ) - 32083;
		return ( new \DateTimeImmutable( '1970-01-01', new \DateTimeZone( 'UTC' ) ) )->modify( sprintf( '%+d days', $jdn - 2440588 ) );
	}

	/**
	 * A civil (Gregorian) date as a Julian (old style) date.
	 *
	 * @param \DateTimeImmutable $day Day (only the date part is used).
	 * @return array{0:int, 1:int, 2:int} Julian year, month, day.
	 */
	public static function civil_to_julian( \DateTimeImmutable $day ): array {
		$epoch = new \DateTimeImmutable( '1970-01-01', new \DateTimeZone( 'UTC' ) );
		$civil = new \DateTimeImmutable( $day->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$days  = (int) $epoch->diff( $civil )->format( '%r%a' );
		$c     = $days + 2440588 + 32082;
		$d     = intdiv( 4 * $c + 3, 1461 );
		$e     = $c - intdiv( 1461 * $d, 4 );
		$m     = intdiv( 5 * $e + 2, 153 );
		return array(
			$d - 4800 + intdiv( $m, 10 ),
			$m + 3 - 12 * intdiv( $m, 10 ),
			$e - intdiv( 153 * $m + 2, 5 ) + 1,
		);
	}

	/**
	 * Whether a month-day exists in a year of a calendar (29 February: every fourth year on the
	 * Julian calendar, also in 1900 and 2100).
	 *
	 * @param int    $month    Month.
	 * @param int    $day      Day.
	 * @param int    $year     Year.
	 * @param string $calendar 'new' or 'old'.
	 */
	public static function valid_day( int $month, int $day, int $year, string $calendar = 'new' ): bool {
		if ( 'old' === $calendar && 2 === $month && 29 === $day ) {
			return 0 === $year % 4;
		}
		return checkdate( $month, $day, $year );
	}

	/**
	 * The civil date of a fixed church date (month-day) in a church year.
	 *
	 * @param int    $year     Church year (Julian year on the old calendar).
	 * @param string $md       'MM-DD'.
	 * @param string $calendar 'new' (Revised Julian: same as the civil date) or 'old' (Julian).
	 * @return \DateTimeImmutable|null Null if the day does not exist that year.
	 */
	public static function fixed( int $year, string $md, string $calendar = 'new' ): ?\DateTimeImmutable {
		$m = (int) substr( $md, 0, 2 );
		$d = (int) substr( $md, 3, 2 );
		if ( ! self::valid_day( $m, $d, $year, $calendar ) ) {
			return null;
		}
		if ( 'old' === $calendar ) {
			return self::julian_to_civil( $year, $m, $d );
		}
		return new \DateTimeImmutable( sprintf( '%04d-%s', $year, $md ), new \DateTimeZone( 'UTC' ) );
	}

	/**
	 * All movable days of a year.
	 *
	 * @param int $year Year.
	 * @return array<string, \DateTimeImmutable> Key => date.
	 */
	public static function movable( int $year ): array {
		$pascha = self::pascha( $year );
		$out    = array();
		foreach ( self::MOVABLE as $key => $days ) {
			$out[ $key ] = $pascha->modify( sprintf( '%+d days', $days ) );
		}
		return $out;
	}

	/**
	 * Resolves a bound ('MM-DD' fixed, or 'P+N' / 'P-N' days from Pascha) to a civil date in a year; null if invalid.
	 * On the old calendar a fixed bound is a Julian date, so it falls 13 days later in the civil calendar
	 * (25 December = 7 January of the next civil year); Pascha is the same on both calendars.
	 *
	 * @param string $bound    Bound.
	 * @param int    $year     Year (church year for fixed bounds).
	 * @param string $calendar 'new' or 'old'.
	 */
	public static function bound( string $bound, int $year, string $calendar = 'new' ): ?\DateTimeImmutable {
		if ( $year < self::FIRST_YEAR || $year > self::LAST_YEAR ) {
			return null;
		}
		if ( preg_match( '/^P([+-]\d{1,3})$/', $bound, $m ) ) {
			return self::pascha( $year )->modify( sprintf( '%+d days', (int) $m[1] ) );
		}
		if ( preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $bound ) ) {
			return self::fixed( $year, $bound, $calendar );
		}
		return null;
	}

	/**
	 * The occurrence of a period that starts in a year, as civil dates [start, end]; null when it does
	 * not occur (invalid bound, or a movable period whose end comes before its start, such as the
	 * Apostles' Fast on the new calendar when Pascha is late). Fixed periods may cross the new year.
	 *
	 * @param string $from     Start bound.
	 * @param string $until    End bound.
	 * @param int    $year     Year.
	 * @param string $calendar 'new' or 'old'.
	 * @return array{0:\DateTimeImmutable, 1:\DateTimeImmutable}|null
	 */
	public static function span( string $from, string $until, int $year, string $calendar = 'new' ): ?array {
		$d1 = self::bound( $from, $year, $calendar );
		$d2 = self::bound( $until, $year, $calendar );
		if ( ! $d1 || ! $d2 ) {
			return null;
		}
		if ( $d2 < $d1 ) {
			if ( 0 === strpos( $from, 'P' ) || 0 === strpos( $until, 'P' ) ) {
				return null; // Empty movable period this year.
			}
			$d2 = self::bound( $until, $year + 1, $calendar ); // Crosses the new year.
			if ( ! $d2 ) {
				return null;
			}
		}
		return array( $d1, $d2 );
	}

	/**
	 * Whether a day falls between two bounds (inclusive). Fixed periods may cross the new year
	 * (12-25 to 01-07); a movable period whose end comes before its start (a very short Apostles'
	 * Fast that vanishes) never matches.
	 *
	 * @param \DateTimeImmutable $day      Day (only the date part is used).
	 * @param string             $from     Start bound.
	 * @param string             $until    End bound.
	 * @param string             $calendar 'new' or 'old'.
	 */
	public static function in_period( \DateTimeImmutable $day, string $from, string $until, string $calendar = 'new' ): bool {
		$day  = new \DateTimeImmutable( $day->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$year = (int) $day->format( 'Y' );
		foreach ( array( $year, $year - 1 ) as $y ) {
			$span = self::span( $from, $until, $y, $calendar );
			if ( $span && $day >= $span[0] && $day <= $span[1] ) {
				return true;
			}
		}
		return false;
	}
}
