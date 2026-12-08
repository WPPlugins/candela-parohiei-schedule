<?php
/**
 * The «Service schedule» admin page: usual week, feasts, fasts and periods, changes on a date,
 * display options. Built for a non-technical priest: plain rows, no dates to type for the Paschal periods.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe;

use ProgramSlujbe\Calendar\FeastNames;
use ProgramSlujbe\Calendar\Paschalion;

defined( 'ABSPATH' ) || exit;

/**
 * Admin page.
 */
final class Admin {

	public const PAGE = 'candela-parohiei-schedule';

	/**
	 * Capability needed to edit the schedule (editors and administrators by default).
	 */
	public static function capability(): string {
		/**
		 * Filters the capability needed to edit the service schedule.
		 *
		 * @since 1.0.0
		 * @param string $capability Default 'edit_pages'.
		 */
		return (string) apply_filters( 'program_slujbe_ortodoxe_capability', 'edit_pages' );
	}

	/**
	 * Hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_program_slujbe_ortodoxe_save', array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
	}

	/**
	 * Menu entry.
	 */
	public function menu(): void {
		add_menu_page(
			__( 'Candela Parohiei – Orthodox Service Schedule', 'candela-parohiei-schedule' ),
			__( 'Candela Parohiei – Orthodox Service Schedule', 'candela-parohiei-schedule' ),
			self::capability(),
			self::PAGE,
			array( $this, 'page' ),
			'dashicons-clock'
		);
	}

	/**
	 * Styles of the page, only on the page.
	 *
	 * @param string $hook Current admin page.
	 */
	public function assets( string $hook ): void {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'candela-parohiei-schedule-admin', plugins_url( 'assets/admin.css', PROGRAM_SLUJBE_ORTODOXE_FILE ), array(), PROGRAM_SLUJBE_ORTODOXE_VERSION );
	}

	/**
	 * Day names.
	 *
	 * @return array<string, string>
	 */
	private static function days(): array {
		return array(
			'mon' => __( 'Monday', 'candela-parohiei-schedule' ),
			'tue' => __( 'Tuesday', 'candela-parohiei-schedule' ),
			'wed' => __( 'Wednesday', 'candela-parohiei-schedule' ),
			'thu' => __( 'Thursday', 'candela-parohiei-schedule' ),
			'fri' => __( 'Friday', 'candela-parohiei-schedule' ),
			'sat' => __( 'Saturday', 'candela-parohiei-schedule' ),
			'sun' => __( 'Sunday', 'candela-parohiei-schedule' ),
		);
	}

	/**
	 * Month names in the site language.
	 *
	 * @return array<int, string>
	 */
	private static function months(): array {
		global $wp_locale;
		$out = array();
		for ( $m = 1; $m <= 12; $m++ ) {
			$out[ $m ] = $wp_locale ? $wp_locale->get_month( $m ) : (string) $m;
		}
		return $out;
	}

	/**
	 * Editable rows of a template (usual week or a period), with empty rows at the end.
	 *
	 * @param string $prefix Field name prefix, e.g. "pso[week]".
	 * @param array  $rows   Existing rows.
	 * @param int    $blank  Empty rows to add.
	 */
	private static function rows( string $prefix, array $rows, int $blank = 2 ): void {
		$rows = array_merge( $rows, array_fill( 0, $blank, array() ) );
		echo '<div class="pso-admin__rows">';
		foreach ( $rows as $i => $r ) {
			$n = $prefix . '[' . (int) $i . ']';
			?>
			<div class="pso-admin__row<?php echo empty( $r ) ? ' pso-admin__row--new' : ''; ?>">
				<label><span><?php esc_html_e( 'Day', 'candela-parohiei-schedule' ); ?></span>
					<select name="<?php echo esc_attr( $n ); ?>[day]">
						<option value=""></option>
						<?php foreach ( self::days() as $k => $d ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $r['day'] ?? '', $k ); ?>><?php echo esc_html( $d ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
				<label><span><?php esc_html_e( 'Time', 'candela-parohiei-schedule' ); ?></span>
					<input type="time" name="<?php echo esc_attr( $n ); ?>[time]" value="<?php echo esc_attr( $r['time'] ?? '' ); ?>">
				</label>
				<label class="pso-admin__wide"><span><?php esc_html_e( 'Service or activity', 'candela-parohiei-schedule' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $n ); ?>[service]" value="<?php echo esc_attr( $r['service'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. Divine Liturgy', 'candela-parohiei-schedule' ); ?>">
				</label>
				<label><span><?php esc_html_e( 'Kind', 'candela-parohiei-schedule' ); ?></span>
					<select name="<?php echo esc_attr( $n ); ?>[kind]">
						<option value="service" <?php selected( $r['kind'] ?? 'service', 'service' ); ?>><?php esc_html_e( 'Service', 'candela-parohiei-schedule' ); ?></option>
						<option value="activity" <?php selected( $r['kind'] ?? '', 'activity' ); ?>><?php esc_html_e( 'Activity (catechesis, choir)', 'candela-parohiei-schedule' ); ?></option>
					</select>
				</label>
				<label class="pso-admin__mid"><span><?php esc_html_e( 'Place (optional)', 'candela-parohiei-schedule' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $n ); ?>[place]" value="<?php echo esc_attr( $r['place'] ?? '' ); ?>">
				</label>
				<fieldset class="pso-admin__weeks"><legend><?php esc_html_e( 'Only in weeks of the month', 'candela-parohiei-schedule' ); ?></legend>
					<?php for ( $w = 1; $w <= 5; $w++ ) : ?>
						<label class="pso-admin__small"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[weeks][]" value="<?php echo (int) $w; ?>" <?php checked( in_array( $w, array_map( 'intval', (array) ( $r['weeks'] ?? array() ) ), true ) ); ?>> <?php echo (int) $w; ?></label>
					<?php endfor; ?>
				</fieldset>
			</div>
			<?php
		}
		echo '</div>';
	}

	/**
	 * Day and month selects for a fixed date (MM-DD).
	 *
	 * @param string $name  Field name.
	 * @param string $value Current value MM-DD ('' = none).
	 * @param bool   $empty Offer an empty choice.
	 */
	private static function day_month( string $name, string $value, bool $empty = false ): void {
		$d = (int) substr( $value, 3, 2 );
		$m = (int) substr( $value, 0, 2 );
		echo '<select name="' . esc_attr( $name ) . '[d]" aria-label="' . esc_attr__( 'Day', 'candela-parohiei-schedule' ) . '">';
		if ( $empty ) {
			echo '<option value="0"></option>';
		}
		for ( $i = 1; $i <= 31; $i++ ) {
			echo '<option value="' . (int) $i . '"' . selected( $d, $i, false ) . '>' . (int) $i . '</option>';
		}
		echo '</select> <select name="' . esc_attr( $name ) . '[m]" aria-label="' . esc_attr__( 'Month', 'candela-parohiei-schedule' ) . '">';
		if ( $empty ) {
			echo '<option value="0"></option>';
		}
		foreach ( self::months() as $i => $label ) {
			echo '<option value="' . (int) $i . '"' . selected( $m, $i, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Human description of a period's dates: the occurrence running now or the next one. Preset periods
	 * follow the church calendar of the site; the priest's own periods use civil dates.
	 *
	 * @param array  $p        Period.
	 * @param string $calendar Church calendar of the site ('new' or 'old').
	 */
	private static function dates_text( array $p, string $calendar ): string {
		$utc   = new \DateTimeZone( 'UTC' );
		$today = new \DateTimeImmutable( current_datetime()->format( 'Y-m-d' ), $utc );
		$year  = (int) $today->format( 'Y' );
		$cal   = '' !== (string) ( $p['preset'] ?? '' ) ? $calendar : 'new';
		$span  = null;
		foreach ( array( $year - 1, $year ) as $y ) {
			$s = Paschalion::span( (string) $p['from'], (string) $p['until'], $y, $cal );
			if ( $s && $s[1] >= $today ) {
				$span = $s;
				break;
			}
		}
		if ( ! $span ) {
			$end = Paschalion::bound( (string) $p['until'], $year, $cal );
			if ( ! Paschalion::span( (string) $p['from'], (string) $p['until'], $year, $cal ) && $end && $end >= $today ) {
				return __( 'This year it does not occur.', 'candela-parohiei-schedule' ); // E.g. the Apostles' Fast after a late Pascha.
			}
			$span = Paschalion::span( (string) $p['from'], (string) $p['until'], $year + 1, $cal );
		}
		if ( ! $span ) {
			return __( 'This year it does not occur.', 'candela-parohiei-schedule' );
		}
		return sprintf(
			/* translators: 1: start date, 2: end date. */
			__( 'Next: %1$s to %2$s.', 'candela-parohiei-schedule' ),
			wp_date( 'j F Y', $span[0]->getTimestamp(), $utc ),
			wp_date( 'j F Y', $span[1]->getTimestamp(), $utc )
		);
	}

	/**
	 * The page.
	 */
	public function page(): void {
		if ( ! current_user_can( self::capability() ) ) {
			return;
		}
		$s       = Settings::get();
		$names   = FeastNames::periods();
		$periods = array();
		$custom  = array();
		foreach ( (array) $s['periods'] as $p ) {
			if ( '' === $p['preset'] ) {
				$custom[] = $p;
			} else {
				$periods[ $p['preset'] ] = $p;
			}
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag after the redirect.
		$saved = isset( $_GET['program_slujbe_saved'] );
		$today    = current_datetime()->format( 'Y-m-d' );
		$calendar = Settings::calendar();
		?>
		<div class="wrap pso-admin">
			<h1><?php esc_html_e( 'Service schedule', 'candela-parohiei-schedule' ); ?></h1>
			<?php if ( $saved ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. The website shows the new schedule.', 'candela-parohiei-schedule' ); ?></p></div>
			<?php endif; ?>

			<div class="pso-admin__layout">
			<form class="pso-admin__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="program_slujbe_ortodoxe_save">
				<?php wp_nonce_field( 'program_slujbe_ortodoxe_save', 'program_slujbe_ortodoxe_nonce' ); ?>

				<section class="pso-admin__card">
					<h2><?php esc_html_e( '1. The usual week', 'candela-parohiei-schedule' ); ?></h2>
					<p class="pso-admin__sub"><?php esc_html_e( 'These services repeat every week by themselves. Empty the service name to remove a row.', 'candela-parohiei-schedule' ); ?></p>
					<?php self::rows( 'pso[week]', (array) $s['week'], max( 2, 6 - count( (array) $s['week'] ) ) ); ?>
				</section>

				<section class="pso-admin__card">
					<h2><?php esc_html_e( '2. Feasts', 'candela-parohiei-schedule' ); ?></h2>
					<p class="pso-admin__sub"><?php esc_html_e( 'Feasts falling on a weekday get a Divine Liturgy by themselves. The dates come from the church calendar and the Paschalion; you do not type them.', 'candela-parohiei-schedule' ); ?></p>
					<fieldset class="pso-admin__line"><legend><?php esc_html_e( 'Church calendar', 'candela-parohiei-schedule' ); ?></legend>
						<label class="pso-admin__small"><input type="radio" name="pso[calendar]" value="new" <?php checked( $calendar, 'new' ); ?>> <?php esc_html_e( 'New calendar (Revised Julian): the Nativity of the Lord on 25 December', 'candela-parohiei-schedule' ); ?></label>
						<label class="pso-admin__small"><input type="radio" name="pso[calendar]" value="old" <?php checked( $calendar, 'old' ); ?>> <?php esc_html_e( 'Old calendar (Julian): the Nativity of the Lord on 7 January', 'candela-parohiei-schedule' ); ?></label>
						<span class="description"><?php esc_html_e( 'Pascha and the feasts that depend on it are the same on both calendars. On the old calendar the fixed feasts and fasts fall 13 days later in the civil calendar; the website always shows civil dates.', 'candela-parohiei-schedule' ); ?></span>
					</fieldset>
					<p class="pso-admin__line">
						<label><span><?php esc_html_e( 'Divine Liturgy on weekday feasts at', 'candela-parohiei-schedule' ); ?></span>
							<input type="time" name="pso[feast_time]" value="<?php echo esc_attr( $s['feast_time'] ); ?>">
						</label>
						<span class="description"><?php esc_html_e( 'Leave empty if not needed.', 'candela-parohiei-schedule' ); ?></span>
					</p>
					<fieldset class="pso-admin__line"><legend><?php esc_html_e( 'Which feasts', 'candela-parohiei-schedule' ); ?></legend>
						<label class="pso-admin__small"><input type="radio" name="pso[feast_kinds]" value="all" <?php checked( $s['feast_kinds'], 'all' ); ?>> <?php esc_html_e( 'Great feasts and great saints', 'candela-parohiei-schedule' ); ?></label>
						<label class="pso-admin__small"><input type="radio" name="pso[feast_kinds]" value="great" <?php checked( $s['feast_kinds'], 'great' ); ?>> <?php esc_html_e( 'Only the great feasts (red cross)', 'candela-parohiei-schedule' ); ?></label>
					</fieldset>
					<p class="pso-admin__line">
						<label><span><?php esc_html_e( 'Patron feast of your church (optional)', 'candela-parohiei-schedule' ); ?></span>
							<span class="pso-admin__inline"><?php self::day_month( 'pso[patron_date]', (string) $s['patron_date'], true ); ?></span>
						</label>
						<label class="pso-admin__wide"><span><?php esc_html_e( 'Patron saint or feast', 'candela-parohiei-schedule' ); ?></span>
							<input type="text" name="pso[patron_name]" value="<?php echo esc_attr( $s['patron_name'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. Saint Nicholas', 'candela-parohiei-schedule' ); ?>">
						</label>
						<span class="description"><?php esc_html_e( 'The date as written in the church calendar (6 December for Saint Nicholas). On the old calendar it moves to the civil date by itself.', 'candela-parohiei-schedule' ); ?></span>
					</p>
				</section>

				<section class="pso-admin__card">
					<h2><?php esc_html_e( '3. Fasts and special periods', 'candela-parohiei-schedule' ); ?></h2>
					<p class="pso-admin__sub"><?php esc_html_e( 'Tick the periods your church keeps. A period either adds services to the usual week (e.g. the Presanctified Liturgy in Great Lent) or replaces it (e.g. Holy Week). The Paschal periods move with Pascha by themselves.', 'candela-parohiei-schedule' ); ?></p>
					<?php
					$i = 0;
					foreach ( Schedule::PRESETS as $key => $def ) :
						$p = $periods[ $key ] ?? array(
							'preset'  => $key,
							'enabled' => false,
							'name'    => '',
							'from'    => $def[0],
							'until'   => $def[1],
							'mode'    => $def[2],
							'week'    => array(),
						);
						$n = 'pso[periods][' . $i . ']';
						++$i;
						?>
						<details class="pso-admin__period<?php echo $p['enabled'] ? ' pso-admin__period--on' : ''; ?>" <?php echo $p['enabled'] && empty( $p['week'] ) ? 'open' : ''; ?>>
							<summary>
								<strong><?php echo esc_html( $names[ $key ] ); ?></strong>
								<span><?php echo esc_html( $p['enabled'] ? ( 'replace' === $p['mode'] ? __( 'replaces the usual week', 'candela-parohiei-schedule' ) : __( 'adds to the usual week', 'candela-parohiei-schedule' ) ) : __( 'not used', 'candela-parohiei-schedule' ) ); ?> &middot; <?php echo esc_html( self::dates_text( $p, $calendar ) ); ?></span>
							</summary>
							<input type="hidden" name="<?php echo esc_attr( $n ); ?>[preset]" value="<?php echo esc_attr( $key ); ?>">
							<div class="pso-admin__row">
								<label class="pso-admin__small pso-admin__use"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1" <?php checked( $p['enabled'] ); ?>> <?php esc_html_e( 'Our church keeps this period', 'candela-parohiei-schedule' ); ?></label>
								<fieldset><legend><?php esc_html_e( 'This period', 'candela-parohiei-schedule' ); ?></legend>
									<label class="pso-admin__small"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="add" <?php checked( $p['mode'], 'add' ); ?>> <?php esc_html_e( 'adds services', 'candela-parohiei-schedule' ); ?></label>
									<label class="pso-admin__small"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="replace" <?php checked( $p['mode'], 'replace' ); ?>> <?php esc_html_e( 'replaces the usual week', 'candela-parohiei-schedule' ); ?></label>
								</fieldset>
							</div>
							<?php self::rows( $n . '[week]', (array) $p['week'] ); ?>
						</details>
					<?php endforeach; ?>

					<?php foreach ( $custom as $p ) : ?>
						<?php
						$n = 'pso[periods][' . $i . ']';
						++$i;
						?>
						<details class="pso-admin__period pso-admin__period--on" <?php echo empty( $p['week'] ) ? 'open' : ''; ?>>
							<summary>
								<strong><?php echo esc_html( '' !== $p['name'] ? $p['name'] : __( 'New period', 'candela-parohiei-schedule' ) ); ?></strong>
								<span><?php echo esc_html( 'replace' === $p['mode'] ? __( 'replaces the usual week', 'candela-parohiei-schedule' ) : __( 'adds to the usual week', 'candela-parohiei-schedule' ) ); ?> &middot; <?php echo esc_html( self::dates_text( $p, $calendar ) ); ?></span>
							</summary>
							<input type="hidden" name="<?php echo esc_attr( $n ); ?>[preset]" value="">
							<input type="hidden" name="<?php echo esc_attr( $n ); ?>[enabled]" value="1">
							<div class="pso-admin__row">
								<label class="pso-admin__wide"><span><?php esc_html_e( 'Name', 'candela-parohiei-schedule' ); ?></span>
									<input type="text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $p['name'] ); ?>">
								</label>
								<label><span><?php esc_html_e( 'From', 'candela-parohiei-schedule' ); ?></span> <span class="pso-admin__inline"><?php self::day_month( $n . '[from]', $p['from'] ); ?></span></label>
								<label><span><?php esc_html_e( 'To', 'candela-parohiei-schedule' ); ?></span> <span class="pso-admin__inline"><?php self::day_month( $n . '[until]', $p['until'] ); ?></span></label>
								<fieldset><legend><?php esc_html_e( 'This period', 'candela-parohiei-schedule' ); ?></legend>
									<label class="pso-admin__small"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="add" <?php checked( $p['mode'], 'add' ); ?>> <?php esc_html_e( 'adds services', 'candela-parohiei-schedule' ); ?></label>
									<label class="pso-admin__small"><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="replace" <?php checked( $p['mode'], 'replace' ); ?>> <?php esc_html_e( 'replaces the usual week', 'candela-parohiei-schedule' ); ?></label>
								</fieldset>
								<label class="pso-admin__small pso-admin__remove"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[remove]" value="1"> <?php esc_html_e( 'remove this period', 'candela-parohiei-schedule' ); ?></label>
							</div>
							<?php self::rows( $n . '[week]', (array) $p['week'] ); ?>
						</details>
					<?php endforeach; ?>
					<?php if ( count( $custom ) < Settings::MAX_CUSTOM ) : ?>
						<p class="pso-admin__line">
							<label class="pso-admin__small"><input type="checkbox" name="pso[add_custom]" value="1"> <?php esc_html_e( 'Add another period with fixed dates (summer, parish feast days)', 'candela-parohiei-schedule' ); ?></label>
							<span class="description"><?php esc_html_e( 'After saving, it appears above and you fill in its services.', 'candela-parohiei-schedule' ); ?></span>
						</p>
					<?php endif; ?>
				</section>

				<section class="pso-admin__card">
					<h2><?php esc_html_e( '4. Changes on a date (extra or cancelled services)', 'candela-parohiei-schedule' ); ?></h2>
					<?php
					$upcoming = array();
					foreach ( (array) $s['changes'] as $k => $c ) {
						if ( $c['date'] >= $today ) {
							$upcoming[ $k ] = $c;
						}
					}
					?>
					<?php if ( $upcoming ) : ?>
						<ul class="pso-admin__changes">
							<?php foreach ( $upcoming as $k => $c ) : ?>
								<li>
									<strong><?php echo esc_html( wp_date( 'l, j F Y', ( new \DateTimeImmutable( $c['date'], new \DateTimeZone( 'UTC' ) ) )->getTimestamp(), new \DateTimeZone( 'UTC' ) ) . ', ' . $c['time'] ); ?></strong>
									&middot; <?php echo esc_html( '' !== $c['service'] ? $c['service'] : __( 'usual service', 'candela-parohiei-schedule' ) ); ?>
									<?php if ( '' !== $c['place'] ) : ?>&middot; <?php echo esc_html( $c['place'] ); ?><?php endif; ?>
									<?php if ( $c['cancelled'] ) : ?><em>(<?php esc_html_e( 'cancelled', 'candela-parohiei-schedule' ); ?>)</em><?php endif; ?>
									<label class="pso-admin__small"><input type="checkbox" name="pso[remove_changes][]" value="<?php echo (int) $k; ?>"> <?php esc_html_e( 'remove', 'candela-parohiei-schedule' ); ?></label>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="pso-admin__sub"><?php esc_html_e( 'No changes planned.', 'candela-parohiei-schedule' ); ?></p>
					<?php endif; ?>
					<?php for ( $j = 0; $j < 2; $j++ ) : ?>
						<div class="pso-admin__row pso-admin__row--new">
							<label><span><?php esc_html_e( 'Date', 'candela-parohiei-schedule' ); ?></span> <input type="date" name="pso[new_changes][<?php echo (int) $j; ?>][date]" min="<?php echo esc_attr( $today ); ?>"></label>
							<label><span><?php esc_html_e( 'Time', 'candela-parohiei-schedule' ); ?></span> <input type="time" name="pso[new_changes][<?php echo (int) $j; ?>][time]"></label>
							<label class="pso-admin__wide"><span><?php esc_html_e( 'Service', 'candela-parohiei-schedule' ); ?></span> <input type="text" name="pso[new_changes][<?php echo (int) $j; ?>][service]"></label>
							<label class="pso-admin__mid"><span><?php esc_html_e( 'Place (optional)', 'candela-parohiei-schedule' ); ?></span> <input type="text" name="pso[new_changes][<?php echo (int) $j; ?>][place]"></label>
							<label class="pso-admin__small"><input type="checkbox" name="pso[new_changes][<?php echo (int) $j; ?>][cancelled]" value="1"> <?php esc_html_e( 'Cancel the usual service at this date and time', 'candela-parohiei-schedule' ); ?></label>
						</div>
					<?php endfor; ?>
				</section>

				<section class="pso-admin__card">
					<h2><?php esc_html_e( '5. Display', 'candela-parohiei-schedule' ); ?></h2>
					<p class="pso-admin__line">
						<label class="pso-admin__small"><input type="checkbox" name="pso[credit]" value="1" <?php checked( ! empty( $s['credit'] ) ); ?>> <?php esc_html_e( 'Show a small credit link under the schedule (off by default)', 'candela-parohiei-schedule' ); ?></label>
					</p>
					<p class="pso-admin__line">
						<label class="pso-admin__small"><input type="checkbox" name="pso[julian_date]" value="1" <?php checked( ! empty( $s['julian_date'] ) ); ?>> <?php esc_html_e( 'Also show the old style (Julian) date in brackets', 'candela-parohiei-schedule' ); ?></label>
					</p>
				</section>

				<p class="pso-admin__save"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save the schedule', 'candela-parohiei-schedule' ); ?></button></p>
			</form>

			<aside class="pso-admin__side">
				<div class="pso-admin__card">
					<h2><?php esc_html_e( 'Show it on your website', 'candela-parohiei-schedule' ); ?></h2>
					<p><?php esc_html_e( 'In the block editor, add one of these blocks:', 'candela-parohiei-schedule' ); ?></p>
					<ul class="pso-admin__help">
						<li><strong><?php esc_html_e( 'Service schedule', 'candela-parohiei-schedule' ); ?></strong>: <?php esc_html_e( 'next days, month calendar, printable list, next service or the usual week.', 'candela-parohiei-schedule' ); ?></li>
						<li><strong><?php esc_html_e( 'Feast countdown', 'candela-parohiei-schedule' ); ?></strong>: <?php esc_html_e( 'days left until the next feast, Pascha or your patron feast.', 'candela-parohiei-schedule' ); ?></li>
						<li><strong><?php esc_html_e( 'Today', 'candela-parohiei-schedule' ); ?></strong>: <?php esc_html_e( 'the date, the feast, the fast and the next service.', 'candela-parohiei-schedule' ); ?></li>
					</ul>
					<p><?php esc_html_e( 'With a classic theme, use the shortcodes:', 'candela-parohiei-schedule' ); ?></p>
					<p><code>[candela_schedule view="days" days="7"]</code><br><code>[candela_schedule view="month"]</code><br><code>[candela_schedule view="list" days="14"]</code><br><code>[candela_countdown target="pascha"]</code><br><code>[candela_today]</code></p>
				</div>
				<div class="pso-admin__card pso-admin__template">
					<p><?php esc_html_e( 'Want a complete parish website?', 'candela-parohiei-schedule' ); ?></p>
					<p><a href="<?php echo esc_url( 'https://researchmind.org/site-parohie/?ref=wporg' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See the Candela parish template', 'candela-parohiei-schedule' ); ?></a></p>
				</div>
			</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * MM-DD from a [d, m] pair; '' if incomplete.
	 *
	 * @param mixed $v Value.
	 */
	private static function md( $v ): string {
		if ( ! is_array( $v ) || empty( $v['d'] ) || empty( $v['m'] ) ) {
			return '';
		}
		return sprintf( '%02d-%02d', (int) $v['m'], (int) $v['d'] );
	}

	/**
	 * Saves the page.
	 */
	public function save(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'candela-parohiei-schedule' ), 403 );
		}
		check_admin_referer( 'program_slujbe_ortodoxe_save', 'program_slujbe_ortodoxe_nonce' );

		$in  = isset( $_POST['pso'] ) && is_array( $_POST['pso'] ) ? map_deep( wp_unslash( $_POST['pso'] ), 'sanitize_text_field' ) : array();
		$old = Settings::get();

		$periods = array();
		foreach ( (array) ( $in['periods'] ?? array() ) as $p ) {
			$p = (array) $p;
			if ( ! empty( $p['remove'] ) ) {
				continue;
			}
			if ( '' === ( $p['preset'] ?? '' ) ) {
				$p['from']  = self::md( $p['from'] ?? null );
				$p['until'] = self::md( $p['until'] ?? null );
			}
			$periods[] = $p;
		}
		if ( ! empty( $in['add_custom'] ) ) {
			$periods[] = array(
				'preset'  => '',
				'enabled' => true,
				'name'    => __( 'New period', 'candela-parohiei-schedule' ),
				'from'    => '07-01',
				'until'   => '08-31',
				'mode'    => 'add',
				'week'    => array(),
			);
		}

		// Changes: keep the stored ones (minus those removed and those older than a month), add the new ones.
		$remove  = array_map( 'intval', (array) ( $in['remove_changes'] ?? array() ) );
		$limit   = current_datetime()->modify( '-31 days' )->format( 'Y-m-d' );
		$changes = array();
		foreach ( (array) $old['changes'] as $k => $c ) {
			if ( ! in_array( (int) $k, $remove, true ) && $c['date'] >= $limit ) {
				$changes[] = $c;
			}
		}
		foreach ( (array) ( $in['new_changes'] ?? array() ) as $c ) {
			$changes[] = (array) $c;
		}

		update_option(
			Settings::OPTION,
			Settings::clean(
				array(
					'week'        => array_values( (array) ( $in['week'] ?? array() ) ),
					'periods'     => $periods,
					'feast_time'  => $in['feast_time'] ?? '',
					'feast_kinds' => $in['feast_kinds'] ?? 'all',
					'patron_date' => self::md( $in['patron_date'] ?? null ),
					'patron_name' => $in['patron_name'] ?? '',
					'changes'     => $changes,
					'credit'      => ! empty( $in['credit'] ),
					'calendar'    => $in['calendar'] ?? 'new',
					'julian_date' => ! empty( $in['julian_date'] ),
				)
			)
		);
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE . '&program_slujbe_saved=1' ) );
		exit;
	}
}
