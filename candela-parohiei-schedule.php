<?php
/**
 * Plugin Name:       Candela Parohiei – Orthodox Service Schedule
 * Description:       Orthodox service schedule for a parish website: the usual week, fasts and feasts computed from the Paschalion, changes on a date, a month calendar, a printable list, a feast countdown and a «Today» card.
 * Version:           1.1.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Candela Parohiei
 * Author URI:        https://researchmind.org/site-parohie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       candela-parohiei-schedule
 * Domain Path:       /languages
 *
 * @package ProgramSlujbe
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'PROGRAM_SLUJBE_ORTODOXE_VERSION' ) ) {
	return; // Another copy is already loaded.
}

define( 'PROGRAM_SLUJBE_ORTODOXE_VERSION', '1.1.2' );
define( 'PROGRAM_SLUJBE_ORTODOXE_FILE', __FILE__ );
define( 'PROGRAM_SLUJBE_ORTODOXE_DIR', __DIR__ );

require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Calendar/Paschalion.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Calendar/Feasts.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Calendar/Fasts.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Calendar/FeastNames.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Schedule.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Settings.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Render.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Admin.php';
require_once PROGRAM_SLUJBE_ORTODOXE_DIR . '/includes/Plugin.php';

ProgramSlujbe\Plugin::boot();
