<?php
/**
 * The plugin's single option (`program_slujbe_ortodoxe_settings`): usual week, periods, feast Liturgy, patron feast,
 * changes on a date, the church calendar (new or old), the old-style date display and the opt-in credit link.
 * Sanitising and reading.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe;

use ProgramSlujbe\Calendar\FeastNames;
use ProgramSlujbe\Calendar\Feasts;

defined( 'ABSPATH' ) || exit;

/**
 * Settings storage.
 */
final class Settings {

	public const OPTION = 'program_slujbe_ortodoxe_settings';

	/** Most rows kept in one template, changes kept, custom periods kept. */
	public const MAX_ROWS    = 40;
	public const MAX_CHANGES = 200;
	public const MAX_CUSTOM  = 6;

	/**
	 * Default value.
	 */
	public static function defaults(): array {
		return array(
			'week'        => array(),
			'periods'     => array(),
			'feast_time'  => '',
			'feast_kinds' => 'all',
			'patron_date' => '',
			'patron_name' => '',
			'changes'     => array(),
			'credit'      => false,
			'calendar'    => 'new',
			'julian_date' => false,
		);
	}

	/**
	 * The church calendar of the site: 'new' (Revised Julian) or 'old' (Julian).
	 */
	public static function calendar(): string {
		return 'old' === self::get()['calendar'] ? 'old' : 'new';
	}

	/**
	 * Whether the old-style (Julian) date is shown in brackets next to the civil date.
	 */
	public static function show_julian(): bool {
		return ! empty( self::get()['julian_date'] );
	}

	/**
	 * The stored settings, completed with defaults.
	 */
	public static function get(): array {
		$v = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $v ) ? $v : array() );
	}

	/**
	 * HH:MM check.
	 *
	 * @param string $x Value.
	 */
	public static function valid_time( string $x ): bool {
		return (bool) preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $x );
	}

	/**
	 * MM-DD or P+N / P-N check.
	 *
	 * @param string $x Value.
	 */
	public static function valid_bound( string $x ): bool {
		return (bool) preg_match( '/^(P[+-]\d{1,3}|(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01]))$/', $x );
	}

	/**
	 * Sanitises one template row; null if incomplete.
	 *
	 * @param mixed $s Row.
	 */
	public static function clean_row( $s ): ?array {
		$s = (array) $s;
		if ( ! isset( Schedule::DAYS[ $s['day'] ?? '' ] ) || ! self::valid_time( (string) ( $s['time'] ?? '' ) ) || '' === trim( (string) ( $s['service'] ?? '' ) ) ) {
			return null;
		}
		$weeks = array();
		foreach ( (array) ( $s['weeks'] ?? array() ) as $n ) {
			$n = (int) $n;
			if ( $n >= 1 && $n <= 5 ) {
				$weeks[] = $n;
			}
		}
		return array(
			'day'     => (string) $s['day'],
			'time'    => (string) $s['time'],
			'service' => sanitize_text_field( (string) $s['service'] ),
			'weeks'   => array_values( array_unique( $weeks ) ),
			'place'   => sanitize_text_field( (string) ( $s['place'] ?? '' ) ),
			'kind'    => 'activity' === ( $s['kind'] ?? '' ) ? 'activity' : 'service',
		);
	}

	/**
	 * Sanitises a list of template rows.
	 *
	 * @param mixed $rows Rows.
	 */
	public static function clean_rows( $rows ): array {
		$out = array();
		foreach ( (array) $rows as $s ) {
			$r = self::clean_row( $s );
			if ( $r ) {
				$out[] = $r;
			}
		}
		return array_slice( $out, 0, self::MAX_ROWS );
	}

	/**
	 * Sanitises the whole option.
	 *
	 * @param mixed $v Submitted value.
	 */
	public static function clean( $v ): array {
		$v   = (array) $v;
		$out = self::defaults();

		$out['week']        = self::clean_rows( $v['week'] ?? array() );
		$out['feast_time']  = self::valid_time( (string) ( $v['feast_time'] ?? '' ) ) ? (string) $v['feast_time'] : '';
		$out['feast_kinds'] = 'great' === ( $v['feast_kinds'] ?? '' ) ? 'great' : 'all';
		$patron             = (string) ( $v['patron_date'] ?? '' );
		$out['patron_date'] = preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $patron ) && checkdate( (int) substr( $patron, 0, 2 ), (int) substr( $patron, 3, 2 ), 2024 ) ? $patron : '';
		$out['patron_name'] = sanitize_text_field( (string) ( $v['patron_name'] ?? '' ) );
		$out['credit']      = ! empty( $v['credit'] );
		$out['calendar']    = 'old' === ( $v['calendar'] ?? '' ) ? 'old' : 'new';
		$out['julian_date'] = ! empty( $v['julian_date'] );

		$custom = 0;
		foreach ( (array) ( $v['periods'] ?? array() ) as $p ) {
			$p      = (array) $p;
			$preset = sanitize_key( (string) ( $p['preset'] ?? '' ) );
			if ( '' !== $preset && ! isset( Schedule::PRESETS[ $preset ] ) ) {
				continue;
			}
			if ( '' === $preset ) {
				if ( $custom >= self::MAX_CUSTOM ) {
					continue;
				}
				++$custom;
			}
			// Preset bounds always come from the code, never from the form.
			$from  = '' !== $preset ? Schedule::PRESETS[ $preset ][0] : (string) ( $p['from'] ?? '' );
			$until = '' !== $preset ? Schedule::PRESETS[ $preset ][1] : (string) ( $p['until'] ?? '' );
			if ( ! self::valid_bound( $from ) || ! self::valid_bound( $until ) ) {
				continue;
			}
			$out['periods'][] = array(
				'preset'  => $preset,
				'enabled' => ! empty( $p['enabled'] ),
				'name'    => sanitize_text_field( (string) ( $p['name'] ?? '' ) ),
				'from'    => $from,
				'until'   => $until,
				'mode'    => 'replace' === ( $p['mode'] ?? '' ) ? 'replace' : 'add',
				'week'    => self::clean_rows( $p['week'] ?? array() ),
			);
		}

		$changes = array();
		foreach ( (array) ( $v['changes'] ?? array() ) as $c ) {
			$c       = (array) $c;
			$date    = (string) ( $c['date'] ?? '' );
			$time    = (string) ( $c['time'] ?? '' );
			$service = sanitize_text_field( (string) ( $c['service'] ?? '' ) );
			$cancel  = ! empty( $c['cancelled'] );
			if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) || ! self::valid_time( $time ) || ( '' === $service && ! $cancel ) ) {
				continue;
			}
			$changes[] = array(
				'date'      => $date,
				'time'      => $time,
				'service'   => $service,
				'place'     => sanitize_text_field( (string) ( $c['place'] ?? '' ) ),
				'cancelled' => $cancel,
			);
		}
		usort(
			$changes,
			static function ( $a, $b ) {
				return array( $a['date'], $a['time'] ) <=> array( $b['date'], $b['time'] );
			}
		);
		$out['changes'] = array_slice( $changes, -self::MAX_CHANGES );
		return $out;
	}

	/**
	 * Extra feasts for this site: the patron feast plus whatever other code adds.
	 *
	 * @return array<string, array{0:string,1:string,2?:string}> key => [MM-DD, kind, name].
	 */
	public static function extra_feasts(): array {
		$s     = self::get();
		$extra = array();
		if ( '' !== $s['patron_date'] ) {
			$extra['patron'] = array(
				$s['patron_date'],
				'major',
				'' !== $s['patron_name']
					/* translators: %s: name of the church's patron saint or feast. */
					? sprintf( __( 'Patron feast: %s', 'candela-parohiei-schedule' ), $s['patron_name'] )
					: __( 'Patron feast of our church', 'candela-parohiei-schedule' ),
			);
		}
		/**
		 * Filters the extra feasts (local saints, the diocese's feasts). MM-DD is the date in the
		 * church calendar: on the old calendar it moves to the civil date by itself.
		 *
		 * @since 1.0.0
		 * @param array $extra key => [MM-DD, kind ('great'|'major'), display name].
		 */
		return (array) apply_filters( 'program_slujbe_ortodoxe_extra_feasts', $extra );
	}

	/**
	 * Name of the feast(s) of a day, or ''.
	 *
	 * @param string $date Y-m-d.
	 */
	public static function feast_of_day( string $date ): string {
		$extra = self::extra_feasts();
		$day   = new \DateTimeImmutable( $date, new \DateTimeZone( 'UTC' ) );
		$names = array();
		$list  = Feasts::in_range( $day, 1, $extra, self::calendar() )[ $date ] ?? array();
		foreach ( $list as $f ) {
			// The patron feast usually repeats a saint already listed (6 December = Saint Nicholas): keep the saint.
			if ( 'patron' === $f['key'] && count( $list ) > 1 ) {
				continue;
			}
			$names[] = FeastNames::get( $f['key'], $extra );
		}
		return implode( '; ', $names );
	}

	/**
	 * Services from a day (default: today, in the site's time zone) for $days days.
	 *
	 * @param int                     $days  Number of days (1 to 62).
	 * @param \DateTimeImmutable|null $start First day.
	 */
	public static function services( int $days = 7, ?\DateTimeImmutable $start = null ): array {
		$days  = max( 1, min( 62, $days ) );
		$start    = $start ? $start : current_datetime();
		$s        = self::get();
		$calendar = self::calendar();

		$periods = array();
		$names   = FeastNames::periods();
		foreach ( (array) $s['periods'] as $p ) {
			if ( empty( $p['enabled'] ) ) {
				continue;
			}
			if ( '' === (string) $p['name'] && isset( $names[ $p['preset'] ] ) ) {
				$p['name'] = $names[ $p['preset'] ];
			}
			// The fasts follow the church calendar; the priest's own periods use civil dates.
			$p['calendar'] = '' !== (string) $p['preset'] ? $calendar : 'new';
			$periods[]     = $p;
		}

		$feasts = array();
		if ( '' !== $s['feast_time'] ) {
			$extra = self::extra_feasts();
			$kinds = 'great' === $s['feast_kinds'] ? array( 'great' ) : array( 'great', 'major' );
			$year  = (int) $start->format( 'Y' );
			foreach ( array( $year, $year + 1 ) as $y ) {
				if ( $y > Calendar\Paschalion::LAST_YEAR ) {
					break;
				}
				foreach ( Feasts::year( $y, $extra, $calendar ) as $f ) {
					if ( in_array( $f['kind'], $kinds, true ) ) {
						$feasts[] = array(
							'date' => $f['date'],
							'name' => FeastNames::get( $f['key'], $extra ),
						);
					}
				}
			}
		}

		return Schedule::range( (array) $s['week'], (array) $s['changes'], $start, $days, $feasts, (string) $s['feast_time'], __( 'Divine Liturgy', 'candela-parohiei-schedule' ), $periods );
	}
}
