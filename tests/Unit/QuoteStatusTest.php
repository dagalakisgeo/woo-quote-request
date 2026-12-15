<?php
/**
 * Tests for the QuoteStatus enum.
 */

namespace Dagalakisgeo\WooQuoteRequest\Tests\Unit;

use Dagalakisgeo\WooQuoteRequest\QuoteStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( QuoteStatus::class )]
final class QuoteStatusTest extends TestCase {

    public function test_values_lists_every_status_in_case_order(): void {
        $this->assertSame(
            array( 'new', 'in_progress', 'quoted', 'closed' ),
            QuoteStatus::values()
        );
    }

    /**
     * Each status and the English name it should show.
     *
     * @return array<string, array{QuoteStatus, string}>
     */
    public static function label_provider(): array {
        return array(
            'new'         => array( QuoteStatus::New, 'New' ),
            'in progress' => array( QuoteStatus::InProgress, 'In progress' ),
            'quoted'      => array( QuoteStatus::Quoted, 'Quoted' ),
            'closed'      => array( QuoteStatus::Closed, 'Closed' ),
        );
    }

    #[DataProvider( 'label_provider' )]
    public function test_label_returns_the_english_name( QuoteStatus $status, string $expected ): void {
        $this->assertSame( $expected, $status->label() );
    }

    public function test_every_status_has_a_label(): void {
        foreach ( QuoteStatus::cases() as $status ) {
            $this->assertNotSame( '', $status->label(), $status->name );
        }
    }
}
