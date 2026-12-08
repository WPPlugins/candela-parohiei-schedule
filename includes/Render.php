<?php
/**
 * Front-end markup shared by the blocks and the shortcodes. Every value is escaped here.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe;

use ProgramSlujbe\Calendar\FeastNames;
use ProgramSlujbe\Calendar\Feasts;
use ProgramSlujbe\Calendar\Fasts;
use ProgramSlujbe\Calendar\Paschalion;

defined( 'ABSPATH' ) || exit;

/**
 * Renderers.
 */
final class Render {

	/** Views of the schedule. */
	public const VIEWS = array( 'days', 'month', 'list', 'days-list', 'next', 'week' );

	/** Countdown targets. */
	public const TARGETS = array( 'feast', 'great', 'pascha', 'patron' );

	/**
	 * Wrapper attributes: the block supports (colours, spacing) inside a block, a plain class otherwise.
	 *
	 * @param string $classes  CSS classes.
	 * @param bool   $is_block Rendering a block.
	 */
	private static function wrapper( string $classes, bool $is_block ): string {
		$attrs = $is_block ? get_block_wrapper_attributes( array( 'class' => $classes ) ) : '';
		return '' !== $attrs ? $attrs : 'class="' . esc_attr( $classes ) . '"';
	}

	/**
	 * First letter upper case (day names come lower case in Romanian).
	 *
	 * @param string $s Text.
	 */
	private static function ucfirst( string $s ): string {
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 ) : ucfirst( $s );
	}

	/**
	 * A date (Y-m-d) in the site language.
	 *
	 * @param string $date   Y-m-d.
	 * @param string $format Date format.
	 */
	private static function date_text( string $date, string $format ): string {
		$utc = new \DateTimeZone( 'UTC' );
		return self::ucfirst( (string) wp_date( $format, ( new \DateTimeImmutable( $date, $utc ) )->getTimestamp(), $utc ) );
	}

	/**
	 * The old-style (Julian) date of a day, in brackets with a leading space, when the site shows it; '' otherwise.
	 *
	 * @param string $date Y-m-d (civil).
	 */
	private static function julian( string $date ): string {
		if ( ! Settings::show_julian() ) {
			return '';
		}
		$utc = new \DateTimeZone( 'UTC' );
		$jul = Paschalion::civil_to_julian( new \DateTimeImmutable( $date, $utc ) );
		// Day and month in the site language; 2000 is a leap year, so a Julian 29 February formats too.
		$text = (string) wp_date( 'j F', ( new \DateTimeImmutable( sprintf( '2000-%02d-%02d', $jul[1], $jul[2] ), $utc ) )->getTimestamp(), $utc );
		/* translators: %s: the same day in the Julian (old style) calendar, e.g. "17 November". */
		return ' ' . sprintf( __( '(%s old style)', 'candela-parohiei-schedule' ), $text );
	}

	/**
	 * The old-style day number for a cell of the month calendar (safe HTML), when the site shows it.
	 *
	 * @param string $date Y-m-d (civil).
	 */
	private static function julian_day( string $date ): string {
		if ( ! Settings::show_julian() ) {
			return '';
		}
		$jul = Paschalion::civil_to_julian( new \DateTimeImmutable( $date, new \DateTimeZone( 'UTC' ) ) );
		return '<span class="pso-month__jul" aria-hidden="true">' . (int) $jul[2] . '</span>';
	}

	/**
	 * The opt-in credit line (empty unless the site owner turned it on).
	 */
	public static function credit(): string {
		if ( empty( Settings::get()['credit'] ) ) {
			return '';
		}
		return '<p class="pso-credit"><a href="' . esc_url( 'https://researchmind.org/site-parohie/' ) . '">' . esc_html__( 'Schedule made with Candela Parohiei', 'candela-parohiei-schedule' ) . '</a></p>';
	}

	/**
	 * Groups rows by date.
	 *
	 * @param array $rows Rows from Settings::services().
	 * @return array<string, array>
	 */
	private static function by_date( array $rows ): array {
		$out = array();
		foreach ( $rows as $r ) {
			$out[ $r['date'] ][] = $r;
		}
		return $out;
	}

	/**
	 * Period names present in a day's rows.
	 *
	 * @param array $rows Rows of one day.
	 */
	private static function periods_of( array $rows ): array {
		return array_values( array_unique( array_filter( array_column( $rows, 'period' ) ) ) );
	}

	/**
	 * One service as a list item.
	 *
	 * @param array $s Row.
	 */
	private static function item( array $s ): string {
		$h  = '<li class="pso-item pso-item--' . esc_attr( $s['source'] ) . ' pso-item--' . esc_attr( $s['kind'] ) . '">';
		$h .= '<span class="pso-time">' . esc_html( $s['time'] ) . '</span>';
		$h .= '<span class="pso-name">' . esc_html( $s['service'] );
		if ( '' !== $s['note'] ) {
			$h .= '<span class="pso-note">' . esc_html( $s['note'] ) . '</span>';
		}
		if ( '' !== $s['place'] ) {
			$h .= '<span class="pso-place">' . esc_html( $s['place'] ) . '</span>';
		}
		return $h . '</span></li>';
	}

	/**
	 * Message shown when nothing is scheduled.
	 */
	private static function empty_message(): string {
		return '<p class="pso-empty">' . esc_html__( 'The schedule will be announced soon.', 'candela-parohiei-schedule' ) . '</p>';
	}

	/**
	 * The service schedule.
	 *
	 * @param array $atts     view, days, untilPatron.
	 * @param bool  $is_block Rendering a block.
	 */
	public static function schedule( array $atts, bool $is_block = false ): string {
		$view = in_array( $atts['view'] ?? 'days', self::VIEWS, true ) ? (string) $atts['view'] : 'days';
		$days = max( 1, min( 62, (int) ( $atts['days'] ?? 7 ) ) );
		$now  = current_datetime();
		$today = $now->format( 'Y-m-d' );

		if ( 'next' === $view ) {
			$next = null;
			foreach ( Settings::services( 8 ) as $r ) {
				if ( 'activity' === $r['kind'] ) {
					continue;
				}
				if ( $r['date'] > $today || $r['time'] >= $now->format( 'H:i' ) ) {
					$next = $r;
					break;
				}
			}
			$h = '<p ' . self::wrapper( 'pso pso-next', $is_block ) . '><span class="pso-next__label">' . esc_html__( 'Next service', 'candela-parohiei-schedule' ) . '</span> ';
			if ( $next ) {
				$when = $next['date'] === $today ? __( 'Today', 'candela-parohiei-schedule' ) : self::date_text( $next['date'], 'l, j F' ) . self::julian( $next['date'] );
				$h   .= '<strong>' . esc_html( $when . ', ' . $next['time'] ) . '</strong> <span class="pso-next__service">' . esc_html( $next['service'] ) . '</span>';
			} else {
				$h .= '<span class="pso-next__service">' . esc_html__( 'The schedule will be announced soon.', 'candela-parohiei-schedule' ) . '</span>';
			}
			return $h . '</p>' . self::credit();
		}

		if ( 'week' === $view ) {
			$labels  = array(
				'sun' => __( 'On Sundays', 'candela-parohiei-schedule' ),
				'mon' => __( 'On Mondays', 'candela-parohiei-schedule' ),
				'tue' => __( 'On Tuesdays', 'candela-parohiei-schedule' ),
				'wed' => __( 'On Wednesdays', 'candela-parohiei-schedule' ),
				'thu' => __( 'On Thursdays', 'candela-parohiei-schedule' ),
				'fri' => __( 'On Fridays', 'candela-parohiei-schedule' ),
				'sat' => __( 'On Saturdays', 'candela-parohiei-schedule' ),
			);
			$summary = Schedule::week_summary( (array) Settings::get()['week'] );
			$h       = '<div ' . self::wrapper( 'pso pso-week', $is_block ) . '>';
			if ( ! $summary ) {
				$h .= self::empty_message();
			}
			foreach ( $summary as $d => $rows ) {
				$parts = array();
				foreach ( $rows as $r ) {
					$part = $r['service'] . ' ' . $r['time'];
					if ( $r['weeks'] ) {
						/* translators: %s: list of weeks of the month, e.g. "1, 3". */
						$part .= ' ' . sprintf( __( '(weeks %s of the month)', 'candela-parohiei-schedule' ), implode( ', ', $r['weeks'] ) );
					}
					$parts[] = $part;
				}
				$h .= '<p><span class="pso-week__day">' . esc_html( $labels[ $d ] ) . ':</span> ' . esc_html( implode( ', ', $parts ) ) . '</p>';
			}
			return $h . '</div>' . self::credit();
		}

		if ( 'days-list' === $view ) {
			$extra = Settings::extra_feasts();
			if ( ! empty( $atts['untilPatron'] ) && isset( $extra['patron'] ) ) {
				$p = Feasts::next( $now, $extra, array( 'great', 'major' ), array( 'patron' ), Settings::calendar() );
				if ( $p ) {
					$days = max( 7, min( 14, $p['days'] + 1 ) );
				}
			}
			$feasts = Feasts::in_range( $now, $days, $extra, Settings::calendar() );
			$groups = self::by_date( Settings::services( $days ) );
			$h      = '<div ' . self::wrapper( 'pso pso-days-list', $is_block ) . '>';
			if ( ! $groups ) {
				$h .= self::empty_message();
			} else {
				$h .= '<ul class="pso-dl">';
			}
			foreach ( $groups as $date => $rows ) {
				$is_patron = in_array( 'patron', array_column( $feasts[ $date ] ?? array(), 'key' ), true );
				$feast     = isset( $feasts[ $date ] ) ? Settings::feast_of_day( $date ) : '';
				$small     = self::date_text( $date, 'j F' ) . self::julian( $date ) . ( '' !== $feast ? ' · ' . $feast : '' );
				$classes   = 'pso-dl__day' . ( $is_patron ? ' pso-dl__day--patron' : '' ) . ( $date === $today ? ' pso-dl__day--today' : '' );
				$h        .= '<li class="' . esc_attr( $classes ) . '"><p class="pso-dl__date">' . esc_html( self::date_text( $date, 'l' ) );
				if ( $is_patron ) {
					$h .= ' <span class="pso-dl__patron">· ' . esc_html__( 'patron feast', 'candela-parohiei-schedule' ) . '</span>';
				}
				$h .= '<small>' . esc_html( $small ) . '</small></p><ul class="pso-dl__services">';
				foreach ( $rows as $s ) {
					$h .= '<li class="pso-item--' . esc_attr( $s['kind'] ) . '"><b>' . esc_html( $s['time'] ) . '</b> ' . esc_html( $s['service'] );
					foreach ( array( 'note', 'place' ) as $k ) {
						if ( '' !== $s[ $k ] && false === strpos( $feast, $s[ $k ] ) ) {
							$h .= '<span class="pso-dl__note">' . esc_html( $s[ $k ] ) . '</span>';
						}
					}
					$h .= '</li>';
				}
				$h .= '</ul></li>';
			}
			return $h . ( $groups ? '</ul>' : '' ) . '</div>' . self::credit();
		}

		if ( 'month' === $view ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation between months.
			$asked = isset( $_GET['slujbe_luna'] ) ? sanitize_text_field( wp_unslash( $_GET['slujbe_luna'] ) ) : '';
			$month = preg_match( '/^(19\d\d|20\d\d)-(0[1-9]|1[0-2])$/', $asked ) ? $asked : $now->format( 'Y-m' );
			$first = new \DateTimeImmutable( $month . '-01', new \DateTimeZone( 'UTC' ) );
			$count = (int) $first->format( 't' );
			$rows  = self::by_date( Settings::services( $count, $first ) );
			$link  = static function ( \DateTimeImmutable $d ) {
				return add_query_arg( 'slujbe_luna', $d->format( 'Y-m' ) ) . '#pso-month';
			};
			$blank = (int) $first->format( 'N' ) - 1; // Weeks start on Monday.

			$h  = '<div ' . self::wrapper( 'pso pso-month', $is_block ) . '><div class="pso-month__inner" id="pso-month">';
			$h .= '<div class="pso-month__head">';
			if ( $first > new \DateTimeImmutable( '1900-01-31', new \DateTimeZone( 'UTC' ) ) ) {
				$h .= '<a class="pso-month__nav" href="' . esc_url( $link( $first->modify( '-1 month' ) ) ) . '" aria-label="' . esc_attr__( 'Previous month', 'candela-parohiei-schedule' ) . '">&larr;</a>';
			}
			$h .= '<h3 class="pso-month__title">' . esc_html( self::date_text( $first->format( 'Y-m-d' ), 'F Y' ) ) . '</h3>';
			if ( $first < new \DateTimeImmutable( '2099-12-01', new \DateTimeZone( 'UTC' ) ) ) {
				$h .= '<a class="pso-month__nav" href="' . esc_url( $link( $first->modify( '+1 month' ) ) ) . '" aria-label="' . esc_attr__( 'Next month', 'candela-parohiei-schedule' ) . '">&rarr;</a>';
			}
			$h .= '</div><div class="pso-month__grid" role="list">';
			$short = array( __( 'Mon', 'candela-parohiei-schedule' ), __( 'Tue', 'candela-parohiei-schedule' ), __( 'Wed', 'candela-parohiei-schedule' ), __( 'Thu', 'candela-parohiei-schedule' ), __( 'Fri', 'candela-parohiei-schedule' ), __( 'Sat', 'candela-parohiei-schedule' ), __( 'Sun', 'candela-parohiei-schedule' ) );
			foreach ( $short as $d ) {
				$h .= '<div class="pso-month__dow" aria-hidden="true">' . esc_html( $d ) . '</div>';
			}
			$h     .= str_repeat( '<div class="pso-month__cell pso-month__cell--blank" aria-hidden="true"></div>', $blank );
			$feasts = Feasts::in_range( $first, $count, Settings::extra_feasts(), Settings::calendar() );
			for ( $d = 1; $d <= $count; $d++ ) {
				$date    = $first->format( 'Y-m-' ) . sprintf( '%02d', $d );
				$sl      = $rows[ $date ] ?? array();
				$classes = 'pso-month__cell' . ( $date === $today ? ' pso-month__cell--today' : '' ) . ( $sl ? '' : ' pso-month__cell--free' ) . ( $date < $today ? ' pso-month__cell--past' : '' );
				$great   = in_array( 'great', array_column( $feasts[ $date ] ?? array(), 'kind' ), true );
				$h      .= '<div class="' . esc_attr( $classes ) . '" role="listitem"><p class="pso-month__date"><span class="pso-month__nr' . ( $great ? ' pso-month__nr--great' : '' ) . '">' . (int) $d . '</span>' . self::julian_day( $date ) . '<span class="pso-month__long">' . esc_html( self::date_text( $date, 'l, j F' ) . self::julian( $date ) ) . '</span></p>';
				if ( isset( $feasts[ $date ] ) ) {
					$h .= '<p class="pso-month__feast">' . esc_html( Settings::feast_of_day( $date ) ) . '</p>';
				}
				$per = self::periods_of( $sl );
				if ( $per ) {
					$h .= '<p class="pso-period">' . esc_html( implode( ', ', $per ) ) . '</p>';
				}
				if ( $sl ) {
					if ( isset( $feasts[ $date ] ) ) {
						$feast_name = Settings::feast_of_day( $date );
						foreach ( $sl as $k => $row ) {
							if ( $row['note'] === $feast_name ) {
								$sl[ $k ]['note'] = ''; // Already shown above the services.
							}
						}
					}
					$h .= '<ul class="pso-list">' . implode( '', array_map( array( self::class, 'item' ), $sl ) ) . '</ul>';
				}
				$h .= '</div>';
			}
			return $h . '</div></div></div>' . self::credit();
		}

		$groups = self::by_date( Settings::services( $days ) );

		if ( 'list' === $view ) {
			wp_enqueue_script( 'candela-parohiei-schedule-print' );
			$h  = '<div ' . self::wrapper( 'pso pso-print-list', $is_block ) . '>';
			$h .= '<p class="pso-print-list__button"><button type="button" class="wp-element-button pso-print-button">' . esc_html__( 'Print the schedule', 'candela-parohiei-schedule' ) . '</button></p>';
			if ( ! $groups ) {
				return $h . self::empty_message() . '</div>';
			}
			$h .= '<table class="pso-table"><tbody>';
			foreach ( $groups as $date => $sl ) {
				foreach ( $sl as $k => $s ) {
					$h .= '<tr class="' . ( 0 === $k ? 'pso-table__first ' : '' ) . 'pso-item--' . esc_attr( $s['kind'] ) . '">';
					if ( 0 === $k ) {
						$h  .= '<th scope="rowgroup" rowspan="' . count( $sl ) . '">' . esc_html( self::date_text( $date, 'l, j F' ) . self::julian( $date ) );
						$per = self::periods_of( $sl );
						if ( $per ) {
							$h .= '<span class="pso-period">' . esc_html( implode( ', ', $per ) ) . '</span>';
						}
						$h .= '</th>';
					}
					$h .= '<td class="pso-time">' . esc_html( $s['time'] ) . '</td><td>' . esc_html( $s['service'] );
					if ( '' !== $s['note'] ) {
						$h .= '<span class="pso-note">' . esc_html( $s['note'] ) . '</span>';
					}
					if ( '' !== $s['place'] ) {
						$h .= '<span class="pso-place">' . esc_html( $s['place'] ) . '</span>';
					}
					$h .= '</td></tr>';
				}
			}
			return $h . '</tbody></table></div>' . self::credit();
		}

		// Default: cards for the next days.
		$h = '<div ' . self::wrapper( 'pso pso-days', $is_block ) . '>';
		if ( ! $groups ) {
			$h .= self::empty_message();
		}
		foreach ( $groups as $date => $sl ) {
			$h .= '<div class="pso-day' . ( $date === $today ? ' pso-day--today' : '' ) . '"><p class="pso-day__date">';
			if ( $date === $today ) {
				$h .= '<span class="pso-day__badge">' . esc_html__( 'Today', 'candela-parohiei-schedule' ) . '</span> ';
			}
			$h  .= esc_html( self::date_text( $date, 'l, j F' ) . self::julian( $date ) ) . '</p>';
			$per = self::periods_of( $sl );
			if ( $per ) {
				$h .= '<p class="pso-period">' . esc_html( implode( ', ', $per ) ) . '</p>';
			}
			$h .= '<ul class="pso-list">' . implode( '', array_map( array( self::class, 'item' ), $sl ) ) . '</ul></div>';
		}
		return $h . '</div>' . self::credit();
	}

	/**
	 * Countdown sentence («5 days until the Nativity of the Lord»).
	 *
	 * @param array $atts     target ('feast'|'great'|'pascha'|'patron'), url.
	 * @param bool  $is_block Rendering a block.
	 */
	public static function countdown( array $atts, bool $is_block = false ): string {
		$target = in_array( $atts['target'] ?? 'feast', self::TARGETS, true ) ? (string) $atts['target'] : 'feast';
		$kinds  = 'great' === $target || 'pascha' === $target ? array( 'great' ) : array( 'great', 'major' );
		$keys   = 'pascha' === $target ? array( 'pascha' ) : ( 'patron' === $target ? array( 'patron' ) : array() );
		$text   = self::countdown_text( $kinds, $keys );
		if ( '' === $text ) {
			return ''; // No patron feast set, or past the supported years.
		}
		$url = (string) ( $atts['url'] ?? '' );
		$h   = '<div ' . self::wrapper( 'pso pso-countdown' . ( 'patron' === $target ? ' pso-countdown--patron' : '' ), $is_block ) . '>';
		if ( '' !== $url ) {
			$h .= '<a class="pso-countdown__link" href="' . esc_url( $url ) . '">';
		}
		$h .= '<p class="pso-countdown__text">' . $text . '</p>';
		if ( '' !== $url ) {
			$h .= '</a>';
		}
		return $h . '</div>';
	}

	/**
	 * The countdown sentence as safe HTML, or '' when there is nothing to count down to.
	 *
	 * @param string[] $kinds Feast kinds.
	 * @param string[] $keys  Only these feast keys; empty = all.
	 */
	private static function countdown_text( array $kinds, array $keys = array() ): string {
		$extra = Settings::extra_feasts();
		$f     = Feasts::next( current_datetime(), $extra, $kinds, $keys, Settings::calendar() );
		if ( ! $f ) {
			return '';
		}
		$name = '<strong>' . esc_html( FeastNames::get( $f['key'], $extra ) ) . '</strong>';
		if ( 0 === $f['days'] ) {
			/* translators: %s: feast name (HTML). */
			$text = sprintf( esc_html__( 'Today we celebrate %s', 'candela-parohiei-schedule' ), $name );
		} elseif ( 1 === $f['days'] ) {
			/* translators: %s: feast name (HTML). */
			$text = sprintf( esc_html__( 'Tomorrow we celebrate %s', 'candela-parohiei-schedule' ), $name );
		} else {
			$text = sprintf(
				/* translators: 1: number of days (HTML), 2: feast name (HTML). */
				esc_html( _n( '%1$s day until %2$s', '%1$s days until %2$s', $f['days'], 'candela-parohiei-schedule' ) ),
				'<span class="pso-countdown__days">' . (int) $f['days'] . '</span>',
				$name
			);
		}
		return $text;
	}

	/**
	 * The «Today» card: date, feast of the day (or countdown), fast, next service.
	 *
	 * @param array $atts     showFast, showNext.
	 * @param bool  $is_block Rendering a block.
	 */
	public static function today( array $atts, bool $is_block = false ): string {
		$now   = current_datetime();
		$today = $now->format( 'Y-m-d' );
		$utc   = new \DateTimeZone( 'UTC' );
		$ts    = ( new \DateTimeImmutable( $today, $utc ) )->getTimestamp();

		/**
		 * Filters the saint or feast shown as the title of the «Today» card (e.g. from a synaxarion).
		 *
		 * @since 1.0.0
		 * @param string $name Plain text ('' = use the built-in feast list).
		 * @param string $date Today, Y-m-d (site time zone).
		 */
		$feast = trim( (string) apply_filters( 'program_slujbe_ortodoxe_saint_of_the_day', '', $today ) );
		if ( '' === $feast ) {
			$feast = Settings::feast_of_day( $today );
		}
		if ( '' !== $feast ) {
			$title = esc_html( $feast );
		} else {
			$title = self::countdown_text( array( 'great', 'major' ) ); // Safe HTML.
		}

		$fast = '';
		if ( ! isset( $atts['showFast'] ) || ! empty( $atts['showFast'] ) ) {
			$st = Fasts::day( $now, Settings::calendar() );
			if ( '' !== $st['fast'] ) {
				$fast = FeastNames::periods()[ $st['fast'] ] ?? '';
			} elseif ( $st['fast_day'] ) {
				$fast = __( 'Fast day', 'candela-parohiei-schedule' );
			} elseif ( $st['fast_free'] ) {
				$fast = __( 'Fast-free week', 'candela-parohiei-schedule' );
			}
		}

		$next = null;
		if ( ! isset( $atts['showNext'] ) || ! empty( $atts['showNext'] ) ) {
			foreach ( Settings::services( 8 ) as $r ) {
				if ( 'activity' === $r['kind'] ) {
					continue;
				}
				if ( $r['date'] > $today || $r['time'] >= $now->format( 'H:i' ) ) {
					$next = $r;
					break;
				}
			}
		}
		$when = '';
		if ( $next && $next['date'] !== $today ) {
			$tomorrow = ( new \DateTimeImmutable( $today, $utc ) )->modify( '+1 day' )->format( 'Y-m-d' );
			$when     = $next['date'] === $tomorrow ? __( 'Tomorrow', 'candela-parohiei-schedule' ) : self::date_text( $next['date'], 'l' );
		}

		$h  = '<aside ' . self::wrapper( 'pso pso-today', $is_block ) . ' aria-label="' . esc_attr__( 'Today', 'candela-parohiei-schedule' ) . '">';
		/* translators: %s: today's date, e.g. "29 November". */
		$h .= '<p class="pso-today__label">' . esc_html( sprintf( __( 'Today · %s', 'candela-parohiei-schedule' ), wp_date( 'j F', $ts, $utc ) . self::julian( $today ) ) ) . '</p>';
		$h .= '<p class="pso-today__title">' . $title . '</p>';
		if ( '' !== $fast ) {
			$h .= '<p class="pso-today__fast">' . esc_html( $fast ) . '</p>';
		}
		if ( $next ) {
			$h .= '<p class="pso-today__next">';
			if ( '' !== $when ) {
				$h .= '<span class="pso-today__when">' . esc_html( $when ) . '</span>';
			}
			$h .= '<b>' . esc_html( $next['time'] ) . '</b> <span class="pso-today__service">' . esc_html( $next['service'] ) . '</span></p>';
		}
		return $h . '</aside>';
	}
}
