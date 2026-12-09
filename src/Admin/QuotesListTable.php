<?php
/**
 * The quotes table on the Quote requests screen.
 */

namespace Dagalakisgeo\WooQuoteRequest\Admin;

use Dagalakisgeo\WooQuoteRequest\QuoteRepository;
use Dagalakisgeo\WooQuoteRequest\QuoteStatus;

/**
 * Lists quote requests in wp-admin, newest first, with status links and paging.
 */
final class QuotesListTable extends \WP_List_Table {

    /**
     * The most quotes on one page.
     */
    private const PER_PAGE = 20;

    /**
     * Keeps the repository and gives WP_List_Table the table's names.
     */
    public function __construct( private readonly QuoteRepository $repository ) {
        parent::__construct(
            array(
                'singular' => 'quote',
                'plural'   => 'quotes',
                'ajax'     => false,
            )
        );
    }

    /**
     * Returns the columns, keyed by name, with their header text.
     *
     * @return array<string, string> The columns.
     */
    public function get_columns(): array {
        return array(
            'id'       => __( 'ID', 'woo-quote-request' ),
            'date'     => __( 'Date', 'woo-quote-request' ),
            'customer' => __( 'Customer', 'woo-quote-request' ),
            'products' => __( 'Products', 'woo-quote-request' ),
            'message'  => __( 'Message', 'woo-quote-request' ),
            'status'   => __( 'Status', 'woo-quote-request' ),
        );
    }

    /**
     * Loads one page of quotes and the paging numbers. Runs before the table prints.
     */
    public function prepare_items(): void {
        $status = $this->current_status();
        $page   = $this->get_pagenum();

        $this->items           = $this->repository->find_page( $status, self::PER_PAGE, ( $page - 1 ) * self::PER_PAGE );
        $this->_column_headers = array( $this->get_columns(), array(), array() );

        $this->set_pagination_args(
            array(
                'total_items' => $this->repository->count( $status ),
                'per_page'    => self::PER_PAGE,
            )
        );
    }

    /**
     * Returns the links above the table: All, then one per status, each with its count.
     *
     * @return array<string, string> The links' HTML, keyed by status.
     */
    protected function get_views(): array {
        $current = $this->current_status();
        $base    = remove_query_arg( array( 'status', 'paged', 'dgwqr_result' ) );

        $views = array(
            'all' => $this->view_link( $base, __( 'All', 'woo-quote-request' ), $this->repository->count( null ), null === $current ),
        );

        foreach ( QuoteStatus::cases() as $status ) {
            $views[ $status->value ] = $this->view_link(
                add_query_arg( 'status', $status->value, $base ),
                $status->label(),
                $this->repository->count( $status ),
                $status === $current
            );
        }

        return $views;
    }

    /**
     * Prints a column that has no column_ method of its own.
     *
     * @param array  $item        The quote's row.
     * @param string $column_name The column's name.
     * @return string The cell's HTML.
     */
    protected function column_default( $item, $column_name ) {
        return esc_html( (string) ( $item[ $column_name ] ?? '' ) );
    }

    /**
     * Prints the date the quote was sent, in the site's time zone and formats.
     *
     * @param array $item The quote's row.
     * @return string The cell's HTML.
     */
    protected function column_date( array $item ): string {
        $format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );

        return esc_html( get_date_from_gmt( $item['created_at'], $format ) );
    }

    /**
     * Prints the customer's name, email link and phone.
     *
     * @param array $item The quote's row.
     * @return string The cell's HTML.
     */
    protected function column_customer( array $item ): string {
        $lines = array(
            esc_html( $item['customer_name'] ),
            sprintf(
                '<a href="%1$s">%2$s</a>',
                esc_url( 'mailto:' . $item['customer_email'] ),
                esc_html( $item['customer_email'] )
            ),
        );

        if ( '' !== $item['customer_phone'] ) {
            $lines[] = esc_html( $item['customer_phone'] );
        }

        return implode( '<br>', $lines );
    }

    /**
     * Prints one line per product: its name and quantity.
     *
     * @param array $item The quote's row.
     * @return string The cell's HTML.
     */
    protected function column_products( array $item ): string {
        $products = json_decode( $item['items'], true );

        if ( ! is_array( $products ) ) {
            return '';
        }

        $lines = array();

        foreach ( $products as $product ) {
            if ( ! is_array( $product ) ) {
                continue;
            }

            $lines[] = sprintf(
                '%1$s × %2$d',
                esc_html( (string) ( $product['name'] ?? '' ) ),
                (int) ( $product['quantity'] ?? 0 )
            );
        }

        return implode( '<br>', $lines );
    }

    /**
     * Prints the message, keeping its line breaks.
     *
     * @param array $item The quote's row.
     * @return string The cell's HTML.
     */
    protected function column_message( array $item ): string {
        return nl2br( esc_html( $item['message'] ) );
    }

    /**
     * Prints a form that changes the quote's status, with the current status selected.
     *
     * The form posts to admin-post.php, which runs QuotesPage::handle_status_update().
     * The nonce's action holds the quote's id, so it is valid for this quote only.
     *
     * @param array $item The quote's row.
     * @return string The cell's HTML.
     */
    protected function column_status( array $item ): string {
        $id      = (int) $item['id'];
        $options = '';

        foreach ( QuoteStatus::cases() as $status ) {
            $options .= sprintf(
                '<option value="%1$s"%2$s>%3$s</option>',
                esc_attr( $status->value ),
                selected( $status->value, $item['status'], false ),
                esc_html( $status->label() )
            );
        }

        return sprintf(
            '<form method="post" action="%1$s">'
                . '<input type="hidden" name="action" value="%2$s">'
                . '<input type="hidden" name="quote_id" value="%3$d">'
                . '%4$s'
                . '<label class="screen-reader-text" for="dgwqr-status-%3$d">%5$s</label>'
                . '<select name="status" id="dgwqr-status-%3$d">%6$s</select> '
                . '<button type="submit" class="button">%7$s</button>'
                . '</form>',
            esc_url( admin_url( 'admin-post.php' ) ),
            esc_attr( QuotesPage::ACTION ),
            $id,
            wp_nonce_field( QuotesPage::ACTION . '_' . $id, '_wpnonce', true, false ),
            esc_html__( 'Status', 'woo-quote-request' ),
            $options,
            esc_html__( 'Change', 'woo-quote-request' )
        );
    }

    /**
     * Prints the text shown when there are no quotes to list.
     */
    public function no_items(): void {
        esc_html_e( 'No quote requests yet.', 'woo-quote-request' );
    }

    /**
     * Returns the status in the URL's status= value, or null for all statuses.
     *
     * @return QuoteStatus|null The status to list.
     */
    private function current_status(): ?QuoteStatus {
        if ( ! isset( $_GET['status'] ) ) {
            return null;
        }

        $value = wp_unslash( $_GET['status'] );

        return is_string( $value ) ? QuoteStatus::tryFrom( sanitize_key( $value ) ) : null;
    }

    /**
     * Returns one link for the list above the table.
     *
     * @param string $url     Where the link goes.
     * @param string $label   The link's text.
     * @param int    $count   How many quotes it lists.
     * @param bool   $current True when it is the list on screen.
     * @return string The link's HTML.
     */
    private function view_link( string $url, string $label, int $count, bool $current ): string {
        return sprintf(
            '<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
            esc_url( $url ),
            $current ? ' class="current" aria-current="page"' : '',
            esc_html( $label ),
            esc_html( number_format_i18n( $count ) )
        );
    }
}
