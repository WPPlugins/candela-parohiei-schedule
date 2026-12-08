<?php
/**
 * The feasts of a year and the "next feast" lookup.
 *
 * Pure PHP. Fixed feasts follow the new calendar (Revised Julian: same day and month as the civil
 * calendar) or the old calendar (Julian: 13 days later in the civil calendar); movable feasts come
 * from the Paschalion and are the same on both.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Feast list.
 */
final class Feasts {

	/**
	 * Fixed feasts: key => [month-day, kind]. Kinds: 'great' (Great Feast of the Lord or of the
	 * Mother of God, marked with a red cross in the church calendar), 'major' (great saint).
	 */
	public const FIXED = array(
		'circumcision-st-basil'      => array( '01-01', 'major' ),
		'theophany'                  => array( '01-06', 'great' ),
		'synaxis-st-john'            => array( '01-07', 'major' ),
		'three-hierarchs'            => array( '01-30', 'major' ),
		'meeting-of-the-lord'        => array( '02-02', 'great' ),
		'annunciation'               => array( '03-25', 'great' ),
		'st-george'                  => array( '04-23', 'major' ),
		'sts-constantine-helen'      => array( '05-21', 'major' ),
		'nativity-st-john'           => array( '06-24', 'major' ),
		'sts-peter-paul'             => array( '06-29', 'major' ),
		'st-elijah'                  => array( '07-20', 'major' ),
		'transfiguration'            => array( '08-06', 'great' ),
		'dormition'                  => array( '08-15', 'great' ),
		'beheading-st-john'          => array( '08-29', 'major' ),
		'nativity-theotokos'         => array( '09-08', 'great' ),
		'exaltation-cross'           => array( '09-14', 'great' ),
		'st-paraskeva'               => array( '10-14', 'major' ),
		'st-demetrius'               => array( '10-26', 'major' ),
		'archangels'                 => array( '11-08', 'major' ),
		'entry-theotokos'            => array( '11-21', 'great' ),
		'st-andrew'                  => array( '11-30', 'major' ),
		'st-nicholas'                => array( '12-06', 'major' ),
		'nativity'                   => array( '12-25', 'great' ),
		'synaxis-theotokos'          => array( '12-26', 'major' ),
		'st-stephen'                 => array( '12-27', 'major' ),
	);

	/** Movable feasts shown in the calendar and the countdown, with their kind. */
	public const MOVABLE_SHOWN = array(
		'palm-sunday'        => 'great',
		'pascha'             => 'great',
		'life-giving-spring' => 'major',
		'ascension'          => 'great',
		'pentecost'          => 'great',
		'holy-spirit-monday' => 'major',
	);

	/**
	 * Feasts falling in a civil year, sorted by date. On the old calendar the fixed feasts are Julian
	 * dates, so the Nativity of the Lord of the previous church year falls on 7 January of this one.
	 *
	 * @param int    $year     Civil year.
	 * @param array  $extra    Extra fixed feasts (e.g. the church's patron feast): key => [MM-DD, kind, name?].
	 * @param string $calendar 'new' (Revised Julian) or 'old' (Julian).
	 * @return list<array{key:string, date:\DateTimeImmutable, kind:string}>
	 */
	public static function year( int $year, array $extra = array(), string $calendar = 'new' ): array {
		$out = array();
		foreach ( array_merge( self::FIXED, $extra ) as $key => $def ) {
			if ( ! preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', (string) $def[0] ) ) {
				continue;
			}
			foreach ( 'old' === $calendar ? array( $year - 1, $year ) : array( $year ) as $church_year ) {
				$date = Paschalion::fixed( $church_year, (string) $def[0], $calendar );
				if ( ! $date || (int) $date->format( 'Y' ) !== $year ) {
					continue; // 29 February in a common year, or a Julian date of another civil year.
				}
				$out[] = array(
					'key'  => (string) $key,
					'date' => $date,
					'kind' => $def[1],
				);
			}
		}
		$movable = Paschalion::movable( $year );
		foreach ( self::MOVABLE_SHOWN as $key => $kind ) {
			$out[] = array(
				'key'  => $key,
				'date' => $movable[ $key ],
				'kind' => $kind,
			);
		}
		usort(
			$out,
			static function ( $x, $y ) {
				return $x['date'] <=> $y['date'];
			}
		);
		return $out;
	}

	/**
	 * The first feast on or after a day, with the number of days left; null if none (e.g. a key filter that matches nothing).
	 *
	 * @param \DateTimeImmutable $today    Today (only the date part is used).
	 * @param array              $extra    Extra fixed feasts, as in year().
	 * @param string[]           $kinds    Kinds to consider.
	 * @param string[]           $keys     Only these feast keys (e.g. array( 'pascha' )); empty = all.
	 * @param string             $calendar 'new' or 'old'.
	 * @return array{key:string, date:\DateTimeImmutable, kind:string, days:int}|null
	 */
	public static function next( \DateTimeImmutable $today, array $extra = array(), array $kinds = array( 'great', 'major' ), array $keys = array(), string $calendar = 'new' ): ?array {
		$day  = new \DateTimeImmutable( $today->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$year = (int) $day->format( 'Y' );
		foreach ( array( $year, $year + 1 ) as $y ) {
			if ( $y > Paschalion::LAST_YEAR ) {
				break;
			}
			foreach ( self::year( $y, $extra, $calendar ) as $f ) {
				if ( $keys && ! in_array( $f['key'], $keys, true ) ) {
					continue;
				}
				if ( in_array( $f['kind'], $kinds, true ) && $f['date'] >= $day ) {
					$f['days'] = (int) $day->diff( $f['date'] )->days;
					return $f;
				}
			}
		}
		return null;
	}

	/**
	 * Feasts falling on each day of a range.
	 *
	 * @param \DateTimeImmutable $start    First day.
	 * @param int                $days     Number of days.
	 * @param array              $extra    Extra fixed feasts, as in year().
	 * @param string             $calendar 'new' or 'old'.
	 * @return array<string, list<array{key:string, kind:string}>> Y-m-d => feasts of that day.
	 */
	public static function in_range( \DateTimeImmutable $start, int $days, array $extra = array(), string $calendar = 'new' ): array {
		$d0  = new \DateTimeImmutable( $start->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$d1  = $d0->modify( '+' . max( 0, $days - 1 ) . ' days' );
		$out = array();
		foreach ( array_unique( array( (int) $d0->format( 'Y' ), (int) $d1->format( 'Y' ) ) ) as $y ) {
			if ( $y < Paschalion::FIRST_YEAR || $y > Paschalion::LAST_YEAR ) {
				continue;
			}
			foreach ( self::year( $y, $extra, $calendar ) as $f ) {
				if ( $f['date'] >= $d0 && $f['date'] <= $d1 ) {
					$out[ $f['date']->format( 'Y-m-d' ) ][] = array(
						'key'  => $f['key'],
						'kind' => $f['kind'],
					);
				}
			}
		}
		return $out;
	}
}
