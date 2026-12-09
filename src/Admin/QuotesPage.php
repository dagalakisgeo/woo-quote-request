<?php
/**
 * The Quote requests screen in wp-admin.
 */

namespace Dagalakisgeo\WooQuoteRequest\Admin;

use Dagalakisgeo\WooQuoteRequest\Plugin;
use Dagalakisgeo\WooQuoteRequest\QuoteRepository;
use Dagalakisgeo\WooQuoteRequest\QuoteStatus;

/**
 * Adds the Quote requests screen under WooCommerce and prints it.
 */
final class QuotesPage {

    /**
     * The screen's slug: the page= value in its URL.
     */
    public const SLUG = 'dgwqr-quotes';

    /**
     * The admin-post action of the status form: admin-post.php fires admin_post_ plus this value.
     */
    public const ACTION = 'dgwqr_update_status';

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
            $this->render_result_notice();
            $table->views();
            $table->display();
            ?>
        </div>
        <?php
    }

    /**
     * Saves a status sent by a row's form, then goes back to the list. Runs on admin_post_dgwqr_update_status.
     *
     * The redirect always runs, so reloading the list never sends the form again.
     */
    public function handle_status_update(): void {
        if ( ! current_user_can( Plugin::CAPABILITY ) ) {
            wp_die( esc_html__( 'You are not allowed to change quote requests.', 'woo-quote-request' ), 403 );
        }

        $id = absint( $_POST['quote_id'] ?? 0 );

        check_admin_referer( self::ACTION . '_' . $id );

        $status = QuoteStatus::tryFrom( sanitize_key( wp_unslash( $_POST['status'] ?? '' ) ) );
        $result = 'error';

        if ( null !== $status && null !== $this->repository->find( $id ) && $this->repository->update_status( $id, $status ) ) {
            $result = 'updated';
        }

        $back = wp_get_referer() ?: admin_url( 'admin.php?page=' . self::SLUG );

        wp_safe_redirect( add_query_arg( 'dgwqr_result', $result, $back ) );
        exit;
    }

    /**
     * Adds dgwqr_result to the arguments WordPress removes from admin URLs. Runs on removable_query_args.
     *
     * WordPress then drops it from the address bar and from the table's paging links,
     * so the notice shows once and not again on the next page.
     *
     * @param string[] $args The argument names WordPress removes.
     * @return string[] The same names, plus dgwqr_result.
     */
    public function removable_query_args( array $args ): array {
        $args[] = 'dgwqr_result';

        return $args;
    }

    /**
     * Prints the notice that follows a status change, read from the URL's dgwqr_result value.
     */
    private function render_result_notice(): void {
        if ( ! isset( $_GET['dgwqr_result'] ) ) {
            return;
        }

        $result = sanitize_key( wp_unslash( $_GET['dgwqr_result'] ) );

        if ( 'updated' === $result ) {
            wp_admin_notice(
                __( 'Quote status changed.', 'woo-quote-request' ),
                array(
                    'type'        => 'success',
                    'dismissible' => true,
                )
            );
        } elseif ( 'error' === $result ) {
            wp_admin_notice(
                __( 'The quote status could not be changed.', 'woo-quote-request' ),
                array( 'type' => 'error' )
            );
        }
    }
}
