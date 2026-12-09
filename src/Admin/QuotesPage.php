<?php
/**
 * The Quote requests screen in wp-admin.
 */

namespace Dagalakisgeo\WooQuoteRequest\Admin;

use Dagalakisgeo\WooQuoteRequest\Plugin;
use Dagalakisgeo\WooQuoteRequest\QuoteRepository;

/**
 * Adds the Quote requests screen under WooCommerce and prints it.
 */
final class QuotesPage {

    /**
     * The screen's slug: the page= value in its URL.
     */
    public const SLUG = 'dgwqr-quotes';

    /**
     * Keeps the repository for the table.
     */
    public function __construct( private readonly QuoteRepository $repository ) {}

    /**
     * Adds the screen to the WooCommerce menu. Runs on admin_menu.
     */
    public function register_menu(): void {
        add_submenu_page(
            'woocommerce',
            __( 'Quote requests', 'woo-quote-request' ),
            __( 'Quote requests', 'woo-quote-request' ),
            Plugin::CAPABILITY,
            self::SLUG,
            array( $this, 'render' )
        );
    }

    /**
     * Prints the screen.
     *
     * WordPress loads WP_List_Table only on its own list screens, so the file is
     * required here, before PHP reads the class that extends it.
     */
    public function render(): void {
        if ( ! current_user_can( Plugin::CAPABILITY ) ) {
            wp_die( esc_html__( 'You are not allowed to view quote requests.', 'woo-quote-request' ) );
        }

        require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

        $table = new QuotesListTable( $this->repository );
        $table->prepare_items();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'Quote requests', 'woo-quote-request' ); ?></h1>
            <?php
            $table->views();
            $table->display();
            ?>
        </div>
        <?php
    }
}
