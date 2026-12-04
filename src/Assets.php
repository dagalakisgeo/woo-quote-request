<?php
/**
 * Front-end script and stylesheet for Woo Quote Request.
 */

namespace Dagalakisgeo\WooQuoteRequest;

use Dagalakisgeo\WooQuoteRequest\Rest\QuotesController;

/**
 * Registers the quote script and stylesheet, and gives the script its settings and strings.
 */
final class Assets {

    /**
     * The handle of both the script and the stylesheet.
     */
    public const HANDLE = 'dgwqr-quote';

    /**
     * Keeps the main plugin file, to build the URLs and paths of the assets.
     */
    public function __construct( private readonly string $plugin_file ) {}

    /**
     * Registers the script, the stylesheet and the script's settings. Runs on wp_enqueue_scripts.
     */
    public function register(): void {
        wp_register_script(
            self::HANDLE,
            plugins_url( 'assets/js/quote.js', $this->plugin_file ),
            array(),
            $this->version( 'assets/js/quote.js' ),
            array( 'in_footer' => true )
        );

        wp_register_style(
            self::HANDLE,
            plugins_url( 'assets/css/quote.css', $this->plugin_file ),
            array(),
            $this->version( 'assets/css/quote.css' )
        );

        wp_add_inline_script(
            self::HANDLE,
            'window.dgwqrConfig = ' . wp_json_encode( $this->config(), JSON_HEX_TAG ) . ';',
            'before'
        );
    }

    /**
     * Loads the script and the stylesheet on the current page.
     *
     * The button and the quote form call it when they print, so other pages load nothing.
     */
    public static function enqueue(): void {
        wp_enqueue_script( self::HANDLE );
        wp_enqueue_style( self::HANDLE );
    }

    /**
     * Returns a file's modification time, so every build gets a new version in its URL.
     *
     * @param string $path The file's path inside the plugin folder.
     * @return string The version.
     */
    private function version( string $path ): string {
        return (string) filemtime( plugin_dir_path( $this->plugin_file ) . $path );
    }

    /**
     * Returns the settings and strings the script reads as window.dgwqrConfig.
     *
     * The keys of i18n must match STRING_KEYS in assets/ts/config.ts.
     * maxItems and maxQuantity copy the items schema in QuotesController::create_item_args().
     *
     * @return array<string, mixed> The script's settings.
     */
    private function config(): array {
        return array(
            'restUrl'     => rest_url( QuotesController::ROUTE_NAMESPACE . QuotesController::ROUTE_BASE ),
            'maxItems'    => 50,
            'maxQuantity' => 999,
            'i18n'        => array(
                'added'        => __( 'Added to your quote.', 'woo-quote-request' ),
                /* translators: %d: number of products in the quote. */
                'inQuote'      => __( 'Products in your quote: %d', 'woo-quote-request' ),
                /* translators: %d: the most products a quote can hold. */
                'basketFull'   => __( 'Your quote can hold up to %d products.', 'woo-quote-request' ),
                'storageError' => __( 'Your browser did not let the shop save your quote. Check its privacy settings.', 'woo-quote-request' ),
                'empty'        => __( 'Your quote is empty. Add products from their pages.', 'woo-quote-request' ),
                'product'      => __( 'Product', 'woo-quote-request' ),
                'quantity'     => __( 'Quantity', 'woo-quote-request' ),
                'remove'       => __( 'Remove', 'woo-quote-request' ),
                /* translators: %s: product name. */
                'removed'      => __( 'Removed: %s', 'woo-quote-request' ),
                'required'     => __( 'This field is required.', 'woo-quote-request' ),
                'fixErrors'    => __( 'Please correct the fields marked below.', 'woo-quote-request' ),
                'sending'      => __( 'Sending…', 'woo-quote-request' ),
                /* translators: %d: quote ID. */
                'success'      => __( 'Thank you. Your quote request #%d has been sent.', 'woo-quote-request' ),
                /* translators: %s: the time the visitor may try again, such as 14:35. */
                'rateLimited'  => __( 'Too many requests from your connection. Please try again after %s.', 'woo-quote-request' ),
                'serverError'  => __( 'Something went wrong. Please try again later.', 'woo-quote-request' ),
                'networkError' => __( 'Could not reach the shop. Check your connection and try again.', 'woo-quote-request' ),
            ),
        );
    }
}
