<?php
/**
 * Bootstrap class for Woo Quote Request.
 */

namespace Dagalakisgeo\WooQuoteRequest;

/**
 * Boots the plugin and registers its WordPress hooks.
 */
final class Plugin {

	/**
	 * The capability a user needs to read and change quotes.
	 */
	public const CAPABILITY = 'manage_woocommerce';

	/**
	 * Keeps the main plugin file, for the classes that build asset URLs from it.
	 *
	 * @param string $plugin_file The full path of woo-quote-request.php.
	 */
	public function __construct( private readonly string $plugin_file ) {}

	/**
	 * Registers the plugin's hooks with WordPress.
	 */
	public function register(): void {
		$repository = new QuoteRepository();
		add_action( 'init', array( new Installer(), 'maybe_install' ) );
		add_action( 'wp_enqueue_scripts', array( new Assets( $this->plugin_file ), 'register' ) );
		add_action( 'woocommerce_single_product_summary', array( new QuoteButton(), 'render' ), 31 );
		add_shortcode( QuoteForm::SHORTCODE, array( new QuoteForm(), 'render' ) );
		$controller = new Rest\QuotesController( $repository, new RateLimiter(), new QuoteMailer() );
		add_action( 'rest_api_init', array( $controller, 'register_routes' ) );
		if ( is_admin() ) {
			$quotes_page = new Admin\QuotesPage( $repository );
			add_action( 'admin_menu', array( $quotes_page, 'register_menu' ) );
			add_action( 'admin_post_' . Admin\QuotesPage::ACTION, array( $quotes_page, 'handle_status_update' ) );
			add_filter( 'removable_query_args', array( $quotes_page, 'removable_query_args' ) );
		}
	}
}
