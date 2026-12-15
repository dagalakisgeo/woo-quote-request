<?php
/**
 * Small stand-ins for the WordPress functions that the tested classes call.
 *
 * Each stub does only what the tests need. They are not WordPress: a passing
 * test proves the plugin's own logic, not how WordPress behaves.
 */

/**
 * Returns the text untranslated, as WordPress does when no translation is loaded.
 *
 * @param string $text   The text to translate.
 * @param string $domain The text domain.
 * @return string The same text.
 */
function __( string $text, string $domain = 'default' ): string {
    return $text;
}

/**
 * One hour in seconds, as WordPress defines it.
 */
define( 'HOUR_IN_SECONDS', 3600 );

/**
 * Clears what the stubs remember, so that no test sees another test's data.
 * Call it from each test's setUp().
 */
function dgwqr_test_reset(): void {
    $GLOBALS['dgwqr_test_transients'] = array();
    $GLOBALS['dgwqr_test_filters']    = array();
}

dgwqr_test_reset();

/**
 * Returns a stored transient, or false when there is none.
 *
 * @param string $transient The transient name.
 * @return mixed The stored value, or false.
 */
function get_transient( string $transient ): mixed {
    return $GLOBALS['dgwqr_test_transients'][ $transient ]['value'] ?? false;
}

/**
 * Stores a transient in memory, with the expiration it was given.
 *
 * @param string $transient  The transient name.
 * @param mixed  $value      The value to store.
 * @param int    $expiration Seconds until it expires. The stub keeps it but never expires anything.
 * @return bool Always true.
 */
function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
    $GLOBALS['dgwqr_test_transients'][ $transient ] = array(
        'value'      => $value,
        'expiration' => $expiration,
    );

    return true;
}

/**
 * Hashes a string with a fixed test key, as wp_hash() does with the site's salt.
 *
 * @param string $data   The string to hash.
 * @param string $scheme The salt scheme. Ignored.
 * @return string The hash.
 */
function wp_hash( string $data, string $scheme = 'auth' ): string {
    return hash_hmac( 'md5', $data, 'test-salt' );
}

/**
 * Removes the slashes WordPress adds to request data.
 *
 * @param mixed $value The value to unslash.
 * @return mixed The value without slashes.
 */
function wp_unslash( mixed $value ): mixed {
    return is_string( $value ) ? stripslashes( $value ) : $value;
}

/**
 * Registers a filter callback.
 *
 * @param string   $hook_name The filter name.
 * @param callable $callback  The function to run.
 * @return bool Always true.
 */
function add_filter( string $hook_name, callable $callback ): bool {
    $GLOBALS['dgwqr_test_filters'][ $hook_name ][] = $callback;

    return true;
}

/**
 * Runs the callbacks registered for a filter, in order, and returns the result.
 *
 * @param string $hook_name The filter name.
 * @param mixed  $value     The value to filter.
 * @param mixed  ...$args   Extra arguments for the callbacks.
 * @return mixed The filtered value.
 */
function apply_filters( string $hook_name, mixed $value, mixed ...$args ): mixed {
    foreach ( $GLOBALS['dgwqr_test_filters'][ $hook_name ] ?? array() as $callback ) {
        $value = $callback( $value, ...$args );
    }

    return $value;
}
