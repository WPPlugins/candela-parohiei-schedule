<?php
/**
 * Server render of candela-parohiei-schedule/today. The markup is built and escaped in ProgramSlujbe\Render.
 *
 * @package ProgramSlujbe
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

echo ProgramSlujbe\Render::today( (array) $attributes, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every value is escaped in Render.
