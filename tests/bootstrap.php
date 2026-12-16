<?php
/**
 * Loads the plugin's classes and the WordPress stubs before the unit tests run.
 *
 * The unit tests run without WordPress. Every WordPress or WooCommerce function
 * that the tested code calls is replaced by a small stub in tests/stubs.php.
 */

// Composer's autoloader: the plugin's classes and PHPUnit.
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Stand-ins for the WordPress functions that the tested code calls.
require_once __DIR__ . '/stubs.php';
