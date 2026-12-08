<?php
/**
 * Display names of feasts, fasts and periods. Literal strings, so translation tools can extract them.
 *
 * @package ProgramSlujbe
 */

namespace ProgramSlujbe\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Names (English source, translated through the `candela-parohiei-schedule` text domain).
 */
final class FeastNames {

	/**
	 * Name of a feast by key; extra feasts may carry their own name as third element.
	 *
	 * @param string $key   Feast key.
	 * @param array  $extra Extra feasts (key => [MM-DD, kind, name]).
	 */
	public static function get( string $key, array $extra = array() ): string {
		$all = self::all();
		if ( isset( $all[ $key ] ) ) {
			return $all[ $key ];
		}
		return isset( $extra[ $key ][2] ) ? (string) $extra[ $key ][2] : $key;
	}

	/**
	 * All built-in feast names.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return array(
			'circumcision-st-basil' => __( 'Circumcision of the Lord; Saint Basil the Great', 'candela-parohiei-schedule' ),
			'theophany'             => __( 'Theophany (Baptism of the Lord)', 'candela-parohiei-schedule' ),
			'synaxis-st-john'       => __( 'Synaxis of Saint John the Baptist', 'candela-parohiei-schedule' ),
			'three-hierarchs'       => __( 'The Three Holy Hierarchs', 'candela-parohiei-schedule' ),
			'meeting-of-the-lord'   => __( 'Meeting of the Lord', 'candela-parohiei-schedule' ),
			'annunciation'          => __( 'Annunciation', 'candela-parohiei-schedule' ),
			'st-george'             => __( 'Saint George the Great Martyr', 'candela-parohiei-schedule' ),
			'sts-constantine-helen' => __( 'Saints Constantine and Helen', 'candela-parohiei-schedule' ),
			'nativity-st-john'      => __( 'Nativity of Saint John the Baptist', 'candela-parohiei-schedule' ),
			'sts-peter-paul'        => __( 'Holy Apostles Peter and Paul', 'candela-parohiei-schedule' ),
			'st-elijah'             => __( 'Holy Prophet Elijah', 'candela-parohiei-schedule' ),
			'transfiguration'       => __( 'Transfiguration of the Lord', 'candela-parohiei-schedule' ),
			'dormition'             => __( 'Dormition of the Mother of God', 'candela-parohiei-schedule' ),
			'beheading-st-john'     => __( 'Beheading of Saint John the Baptist', 'candela-parohiei-schedule' ),
			'nativity-theotokos'    => __( 'Nativity of the Mother of God', 'candela-parohiei-schedule' ),
			'exaltation-cross'      => __( 'Exaltation of the Holy Cross', 'candela-parohiei-schedule' ),
			'st-paraskeva'          => __( 'Saint Paraskeva', 'candela-parohiei-schedule' ),
			'st-demetrius'          => __( 'Saint Demetrius the Myrrh-streamer', 'candela-parohiei-schedule' ),
			'archangels'            => __( 'Holy Archangels Michael and Gabriel', 'candela-parohiei-schedule' ),
			'entry-theotokos'       => __( 'Entry of the Mother of God into the Temple', 'candela-parohiei-schedule' ),
			'st-andrew'             => __( 'Holy Apostle Andrew', 'candela-parohiei-schedule' ),
			'st-nicholas'           => __( 'Saint Nicholas', 'candela-parohiei-schedule' ),
			'nativity'              => __( 'Nativity of the Lord (Christmas)', 'candela-parohiei-schedule' ),
			'synaxis-theotokos'     => __( 'Synaxis of the Mother of God', 'candela-parohiei-schedule' ),
			'st-stephen'            => __( 'Holy Archdeacon Stephen', 'candela-parohiei-schedule' ),
			'palm-sunday'           => __( 'Entry of the Lord into Jerusalem (Palm Sunday)', 'candela-parohiei-schedule' ),
			'pascha'                => __( 'Resurrection of the Lord (Pascha)', 'candela-parohiei-schedule' ),
			'life-giving-spring'    => __( 'Life-giving Spring', 'candela-parohiei-schedule' ),
			'ascension'             => __( 'Ascension of the Lord', 'candela-parohiei-schedule' ),
			'pentecost'             => __( 'Pentecost', 'candela-parohiei-schedule' ),
			'holy-spirit-monday'    => __( 'Holy Trinity', 'candela-parohiei-schedule' ),
		);
	}

	/**
	 * Names of the preset periods (the four fasts plus Holy Week and Bright Week).
	 *
	 * @return array<string, string>
	 */
	public static function periods(): array {
		return array(
			'great-lent'     => __( 'Great Lent', 'candela-parohiei-schedule' ),
			'holy-week'      => __( 'Holy Week', 'candela-parohiei-schedule' ),
			'bright-week'    => __( 'Bright Week', 'candela-parohiei-schedule' ),
			'apostles-fast'  => __( 'Fast of the Holy Apostles', 'candela-parohiei-schedule' ),
			'dormition-fast' => __( 'Dormition Fast', 'candela-parohiei-schedule' ),
			'nativity-fast'  => __( 'Nativity Fast', 'candela-parohiei-schedule' ),
		);
	}
}
