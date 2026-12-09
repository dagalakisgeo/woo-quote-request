<?php
/**
 * The statuses a quote request can have.
 */

namespace Dagalakisgeo\WooQuoteRequest;

/**
 * Lists the quote statuses. Each value is what the table and the REST API hold.
 */
enum QuoteStatus: string {

    case New        = 'new';
    case InProgress = 'in_progress';
    case Quoted     = 'quoted';
    case Closed     = 'closed';

    /**
     * Returns the stored value of every status, in the order the cases are written.
     *
     * @return string[] The status values.
     */
    public static function values(): array {
        return array_column( self::cases(), 'value' );
    }

    /**
     * Returns the name people see for this status, translated.
     *
     * @return string The translated name.
     */
    public function label(): string {
        return match ( $this ) {
            self::New        => __( 'New', 'woo-quote-request' ),
            self::InProgress => __( 'In progress', 'woo-quote-request' ),
            self::Quoted     => __( 'Quoted', 'woo-quote-request' ),
            self::Closed     => __( 'Closed', 'woo-quote-request' ),
        };
    }
}
