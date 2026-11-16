<?php
/**
 * Plugin Name: Test Plugin — Mirad Options Demo
 * Description: A very simple support modal built with the Mirad Options framework.
 * Version: 1.2.0
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Author: Pouya PZH
 * License: GPL-2.0-or-later
 * Text Domain: test-plugin
 *
 * @package TestPlugin
 */

defined( 'ABSPATH' ) || exit;

define( 'TEST_PLUGIN_VERSION', '1.2.0' );
define( 'TEST_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'TEST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once TEST_PLUGIN_PATH . 'mirad-options/mirad-options.php';
require_once TEST_PLUGIN_PATH . 'includes/class-settings.php';
require_once TEST_PLUGIN_PATH . 'includes/class-support-modal.php';

Test_Plugin_Settings::boot();
Test_Plugin_Support_Modal::boot();
