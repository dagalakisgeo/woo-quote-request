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
    $GLOBALS['dgwqr_test_products']   = array();
    unset( $GLOBALS['dgwqr_test_schema_error'] );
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

/**
 * The error object that WordPress functions return. Only the parts the tests read.
 */
class WP_Error {

    /**
     * Keeps the error code, message and data.
     *
     * @param string $code    The error code.
     * @param string $message The error message.
     * @param mixed  $data    Extra data, such as the HTTP status.
     */
    public function __construct(
        private string $code = '',
        private string $message = '',
        private mixed $data = '',
    ) {}

    /**
     * Returns the error code.
     */
    public function get_error_code(): string {
        return $this->code;
    }

    /**
     * Returns the error message.
     */
    public function get_error_message(): string {
        return $this->message;
    }

    /**
     * Returns the extra data.
     */
    public function get_error_data(): mixed {
        return $this->data;
    }
}

/**
 * Tells whether a value is a WP_Error.
 *
 * @param mixed $thing The value to check.
 * @return bool True for a WP_Error.
 */
function is_wp_error( mixed $thing ): bool {
    return $thing instanceof WP_Error;
}

/**
 * An empty REST request. The validators only pass it on to rest_validate_request_arg().
 */
class WP_REST_Request {}

/**
 * Stands in for the schema check. Returns true, or the error a test puts in
 * $GLOBALS['dgwqr_test_schema_error'].
 *
 * @param mixed           $value   The value to check.
 * @param WP_REST_Request $request The request.
 * @param string          $param   The parameter name.
 * @return bool|WP_Error True, or the test's error.
 */
function rest_validate_request_arg( mixed $value, WP_REST_Request $request, string $param ): bool|WP_Error {
    return $GLOBALS['dgwqr_test_schema_error'] ?? true;
}

/**
 * Sanitizes the way WordPress does for the inputs the tests use: removes tags,
 * turns tabs and line breaks into spaces, collapses spaces and trims.
 *
 * @param string $str The text to sanitize.
 * @return string The sanitized text.
 */
function sanitize_text_field( string $str ): string {
    return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( $str ) ) );
}

/**
 * A product with only the two fields that validate_items() reads.
 */
class WC_Product {

    /**
     * Keeps the product's status and price.
     *
     * @param string $status The post status, such as publish or draft.
     * @param string $price  The price, or an empty string for no price.
     */
    public function __construct(
        private string $status = 'publish',
        private string $price = '',
    ) {}

    /**
     * Returns the post status.
     */
    public function get_status(): string {
        return $this->status;
    }

    /**
     * Returns the price, or an empty string.
     */
    public function get_price(): string {
        return $this->price;
    }
}

/**
 * Returns a product that a test put in $GLOBALS['dgwqr_test_products'], or false.
 *
 * @param int $product_id The product ID.
 * @return WC_Product|false The product, or false when there is none.
 */
function wc_get_product( int $product_id ): WC_Product|false {
    return $GLOBALS['dgwqr_test_products'][ $product_id ] ?? false;
}
