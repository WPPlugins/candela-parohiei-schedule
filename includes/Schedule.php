<?php
/**
 * Builds the list of services and activities for a range of days from:
 * - the usual week (template),
 * - special periods of the year (Great Lent, Holy Week, Nativity Fast, summer...), each with its own
 *   template that either replaces or adds to the usual week; bounds are fixed dates (MM-DD) or
 *   offsets from Pascha (P-48, P+6), so movable periods follow the Paschalion by themselves,
 * - changes entered by the priest (extra or cancelled services on a date),
 * - weekday feasts (automatic Divine Liturgy).
 *
 * Pure PHP, unit-tested.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe;

use ProgramSlujbe\Calendar\Paschalion;

defined( 'ABSPATH' ) || exit;

/**
 * Schedule calculator.
 */
final class Schedule {

	/** Day keys => ISO-8601 day number. */
	public const DAYS = array(
		'mon' => 1,
		'tue' => 2,
		'wed' => 3,
		'thu' => 4,
		'fri' => 5,
		'sat' => 6,
		'sun' => 7,
	);

	/**
	 * Preset periods: key => [from, until, default mode].
	 * Bounds: 'MM-DD' (fixed) or 'P+N' / 'P-N' (days from Pascha).
	 */
	public const PRESETS = array(
		'great-lent'     => array( 'P-48', 'P-9', 'add' ),
		'holy-week'      => array( 'P-6', 'P-1', 'replace' ),
		'bright-week'    => array( 'P+1', 'P+6', 'add' ),
		'apostles-fast'  => array( 'P+57', '06-28', 'add' ),
		'dormition-fast' => array( '08-01', '08-14', 'add' ),
		'nativity-fast'  => array( '11-15', '12-24', 'add' ),
	);

	/**
	 * Services between $start (inclusive) and $start + $days (exclusive).
	 *
	 * @param array              $week         Usual week: list of [day, time, service, weeks?, place?, note?, kind?].
	 * @param array              $changes      List of [date Y-m-d, time, service, cancelled?, place?, note?].
	 * @param \DateTimeImmutable $start        First day.
	 * @param int                $days         Number of days.
	 * @param array              $feasts       List of [date DateTimeImmutable, name] for the feast-day Liturgy.
	 * @param string             $feast_time   Time of the feast-day Liturgy ('' = do not add).
	 * @param string             $liturgy_name Display name of the Liturgy (translated by the caller).
	 * @param array              $periods      List of [name, from, until, mode ('add'|'replace'), week, calendar?]; calendar
	 *                                         'old' reads the fixed bounds as Julian dates (default 'new' = civil dates).
	 * @return list<array{date:string, time:string, service:string, place:string, note:string, source:string, kind:string, period:string}>
	 */
	public static function range( array $week, array $changes, \DateTimeImmutable $start, int $days, array $feasts = array(), string $feast_time = '', string $liturgy_name = 'Divine Liturgy', array $periods = array() ): array {
		$d0        = new \DateTimeImmutable( $start->format( 'Y-m-d' ), new \DateTimeZone( 'UTC' ) );
		$out       = array();
		$cancelled = array();

		foreach ( $changes as $c ) {
			if ( ! empty( $c['cancelled'] ) ) {
				$cancelled[ ( $c['date'] ?? '' ) . ' ' . ( $c['time'] ?? '' ) ] = true;
			}
		}

		for ( $i = 0; $i < $days; $i++ ) {
			$day  = $d0->modify( "+{$i} days" );
			$date = $day->format( 'Y-m-d' );
			$iso  = (int) $day->format( 'N' );
			$nth  = intdiv( (int) $day->format( 'j' ) - 1, 7 ) + 1; // Nth weekday of the month.

			// Templates for today: the usual week, unless a replacing period is active; plus adding periods.
			$active = array();
			foreach ( $periods as $p ) {
				if ( Paschalion::in_period( $day, (string) ( $p['from'] ?? '' ), (string) ( $p['until'] ?? '' ), (string) ( $p['calendar'] ?? 'new' ) ) ) {
					$active[] = $p;
				}
			}
			$replacing = null;
			foreach ( $active as $p ) {
				if ( 'replace' === ( $p['mode'] ?? 'add' ) ) {
					$replacing = $p; // The last one listed wins (more specific periods go lower).
				}
			}
			$sources = array( array( $replacing ? (array) ( $replacing['week'] ?? array() ) : $week, $replacing ? (string) ( $replacing['name'] ?? '' ) : '' ) );
			foreach ( $active as $p ) {
				if ( 'replace' !== ( $p['mode'] ?? 'add' ) ) {
					$sources[] = array( (array) ( $p['week'] ?? array() ), (string) ( $p['name'] ?? '' ) );
				}
			}

			foreach ( $sources as $source ) {
				foreach ( $source[0] as $s ) {
					if ( ( self::DAYS[ $s['day'] ?? '' ] ?? 0 ) !== $iso ) {
						continue;
					}
					if ( ! empty( $s['weeks'] ) && ! in_array( $nth, array_map( 'intval', (array) $s['weeks'] ), true ) ) {
						continue;
					}
					if ( isset( $cancelled[ $date . ' ' . ( $s['time'] ?? '' ) ] ) ) {
						continue;
					}
					$out[] = self::row( $date, $s, 'week', $source[1] );
				}
			}

			foreach ( $changes as $c ) {
				if ( empty( $c['cancelled'] ) && ( $c['date'] ?? '' ) === $date ) {
					$out[] = self::row( $date, $c, 'change' );
				}
			}

			if ( '' !== $feast_time && 7 !== $iso ) {
				foreach ( $feasts as $f ) {
					if ( $f['date']->format( 'Y-m-d' ) !== $date ) {
						continue;
					}
					$has_liturgy = false;
					foreach ( $out as $r ) {
						if ( $r['date'] === $date && false !== stripos( $r['service'], $liturgy_name ) ) {
							$has_liturgy = true;
						}
					}
					if ( ! $has_liturgy ) {
						$out[] = self::row(
							$date,
							array(
								'time'    => $feast_time,
								'service' => $liturgy_name,
								'note'    => $f['name'],
							),
							'feast'
						);
					}
					break; // One Liturgy per day, even if two feasts share the date.
				}
			}
		}

		usort(
			$out,
			static function ( $a, $b ) {
				return array( $a['date'], $a['time'] ) <=> array( $b['date'], $b['time'] );
			}
		);
		return $out;
	}

	/**
	 * The usual week grouped by day, Sunday first, each day sorted by time (for a short summary).
	 *
	 * @param array $week            Usual week rows.
	 * @param bool  $with_activities Include activities (catechesis, choir).
	 * @return array<string, list<array{time:string, service:string, weeks:int[]}>> day key => rows.
	 */
	public static function week_summary( array $week, bool $with_activities = false ): array {
		$order = array( 'sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat' );
		$out   = array();
		foreach ( $order as $d ) {
			$rows = array();
			foreach ( $week as $s ) {
				if ( ( $s['day'] ?? '' ) !== $d || ( ! $with_activities && 'activity' === ( $s['kind'] ?? '' ) ) ) {
					continue;
				}
				$rows[] = array(
					'time'    => (string) ( $s['time'] ?? '' ),
					'service' => (string) ( $s['service'] ?? '' ),
					'weeks'   => array_map( 'intval', (array) ( $s['weeks'] ?? array() ) ),
				);
			}
			if ( $rows ) {
				usort(
					$rows,
					static function ( $a, $b ) {
						return $a['time'] <=> $b['time'];
					}
				);
				$out[ $d ] = $rows;
			}
		}
		return $out;
	}

	/**
	 * Normalised row.
	 *
	 * @param string $date   Date.
	 * @param array  $s      Source row.
	 * @param string $source Origin: week | change | feast.
	 * @param string $period Period name ('' = usual week).
	 */
	private static function row( string $date, array $s, string $source, string $period = '' ): array {
		return array(
			'date'    => $date,
			'time'    => (string) ( $s['time'] ?? '' ),
			'service' => (string) ( $s['service'] ?? '' ),
			'place'   => (string) ( $s['place'] ?? '' ),
			'note'    => (string) ( $s['note'] ?? '' ),
			'source'  => $source,
			'kind'    => 'activity' === ( $s['kind'] ?? '' ) ? 'activity' : 'service',
			'period'  => $period,
		);
	}
}
