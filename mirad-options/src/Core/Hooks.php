<?php
/**
 * Hook name constants.
 *
 * @package Mirad\Options
 */

namespace Mirad\Options\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Central registry of hook names used by the framework.
 */
final class Hooks {

	public const INIT                 = 'mirad_options/init';
	public const PANEL_ARGS           = 'mirad_options/panel_args';
	public const REGISTER_FIELD_TYPES = 'mirad_options/register_field_types';
	public const FIELD_VALUE          = 'mirad_options/field_value';
	public const BEFORE_SAVE          = 'mirad_options/before_save';
	public const SAVED                = 'mirad_options/saved';
	public const RESET                = 'mirad_options/reset';
	public const CAPABILITY           = 'mirad_options/capability';
	public const THEME                = 'mirad_options/theme';

	/**
	 * Prevent instantiation.
	 */
	private function __construct() {
	}
}
