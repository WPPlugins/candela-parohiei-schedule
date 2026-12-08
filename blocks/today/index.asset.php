<?php
/**
 * Dependencies of the editor script (no build step: plain ES5 with WordPress globals).
 *
 * @package ProgramSlujbe
 */

defined( 'ABSPATH' ) || exit;

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
	'version'      => '1.0.0',
);
