<?php
/**
 * Wiring: blocks, shortcodes, assets, the admin page, the settings link.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin bootstrap.
 */
final class Plugin {

	/** Blocks shipped in /blocks (folder names). */
	public const BLOCKS = array( 'schedule', 'countdown', 'today' );

	/**
	 * Registers the hooks.
	 */
	public static function boot(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PROGRAM_SLUJBE_ORTODOXE_FILE ), array( self::class, 'action_links' ) );
		( new Admin() )->register();
	}

	/**
	 * Assets, blocks and shortcodes.
	 */
	public static function register(): void {
		wp_register_style( 'candela-parohiei-schedule-public', plugins_url( 'assets/public.css', PROGRAM_SLUJBE_ORTODOXE_FILE ), array(), PROGRAM_SLUJBE_ORTODOXE_VERSION );
		wp_register_script(
			'candela-parohiei-schedule-print',
			plugins_url( 'assets/print.js', PROGRAM_SLUJBE_ORTODOXE_FILE ),
			array(),
			PROGRAM_SLUJBE_ORTODOXE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		foreach ( self::BLOCKS as $block ) {
			$type = register_block_type( PROGRAM_SLUJBE_ORTODOXE_DIR . '/blocks/' . $block );
			if ( $type && ! empty( $type->editor_script_handles ) ) {
				foreach ( $type->editor_script_handles as $handle ) {
					wp_set_script_translations( $handle, 'candela-parohiei-schedule' );
				}
			}
		}

		add_shortcode( 'candela_schedule', array( self::class, 'shortcode_schedule' ) );
		add_shortcode( 'candela_countdown', array( self::class, 'shortcode_countdown' ) );
		add_shortcode( 'candela_today', array( self::class, 'shortcode_today' ) );
		// The shortcodes of 1.0 and 1.1.0 keep working.
		add_shortcode( 'program_slujbe', array( self::class, 'shortcode_schedule' ) );
		add_shortcode( 'program_slujbe_countdown', array( self::class, 'shortcode_countdown' ) );
		add_shortcode( 'program_slujbe_today', array( self::class, 'shortcode_today' ) );
	}

	/**
	 * [candela_schedule view="days|month|list|days-list|next|week" days="7" until_patron="0"], also [program_slujbe]
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function shortcode_schedule( $atts ): string {
		$atts = shortcode_atts(
			array(
				'view'         => 'days',
				'days'         => 7,
				'until_patron' => '0',
			),
			(array) $atts,
			'program_slujbe'
		);
		wp_enqueue_style( 'candela-parohiei-schedule-public' );
		return Render::schedule(
			array(
				'view'        => sanitize_key( $atts['view'] ),
				'days'        => absint( $atts['days'] ),
				'untilPatron' => in_array( strtolower( (string) $atts['until_patron'] ), array( '1', 'yes', 'true' ), true ),
			)
		);
	}

	/**
	 * [candela_countdown target="feast|great|pascha|patron" url=""], also [program_slujbe_countdown]
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function shortcode_countdown( $atts ): string {
		$atts = shortcode_atts(
			array(
				'target' => 'feast',
				'url'    => '',
			),
			(array) $atts,
			'program_slujbe_countdown'
		);
		wp_enqueue_style( 'candela-parohiei-schedule-public' );
		return Render::countdown(
			array(
				'target' => sanitize_key( $atts['target'] ),
				'url'    => esc_url_raw( (string) $atts['url'] ),
			)
		);
	}

	/**
	 * [candela_today fast="1" next="1"], also [program_slujbe_today]
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function shortcode_today( $atts ): string {
		$atts = shortcode_atts(
			array(
				'fast' => '1',
				'next' => '1',
			),
			(array) $atts,
			'program_slujbe_today'
		);
		wp_enqueue_style( 'candela-parohiei-schedule-public' );
		return Render::today(
			array(
				'showFast' => ! in_array( strtolower( (string) $atts['fast'] ), array( '0', 'no', 'false' ), true ),
				'showNext' => ! in_array( strtolower( (string) $atts['next'] ), array( '0', 'no', 'false' ), true ),
			)
		);
	}

	/**
	 * «Settings» link on the Plugins screen.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . Admin::PAGE ) ) . '">' . esc_html__( 'Settings', 'candela-parohiei-schedule' ) . '</a>' );
		return $links;
	}
}
