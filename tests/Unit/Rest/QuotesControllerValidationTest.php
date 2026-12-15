<?php
/**
 * Tests for the validators of POST /quotes in QuotesController.
 */

namespace Dagalakisgeo\WooQuoteRequest\Tests\Unit\Rest;

use Dagalakisgeo\WooQuoteRequest\QuoteMailer;
use Dagalakisgeo\WooQuoteRequest\QuoteRepository;
use Dagalakisgeo\WooQuoteRequest\RateLimiter;
use Dagalakisgeo\WooQuoteRequest\Rest\QuotesController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WC_Product;
use WP_Error;
use WP_REST_Request;

#[CoversClass( QuotesController::class )]
final class QuotesControllerValidationTest extends TestCase {

    /**
     * The controller under test.
     */
    private QuotesController $controller;

    /**
     * An empty request to pass to the validators.
     */
    private WP_REST_Request $request;

    protected function setUp(): void {
        dgwqr_test_reset();

        $this->controller = new QuotesController( new QuoteRepository(), new RateLimiter(), new QuoteMailer() );
        $this->request    = new WP_REST_Request();
    }

    public function test_a_real_name_passes(): void {
        $this->assertTrue( $this->controller->validate_name( 'Maria Papadopoulou', $this->request, 'name' ) );
    }

    /**
     * Names that are empty once sanitized.
     *
     * @return array<string, array{string}>
     */
    public static function blank_name_provider(): array {
        return array(
            'spaces only'      => array( '   ' ),
            'tags only'        => array( '<b></b>' ),
            'tab and new line' => array( "\t\n" ),
        );
    }

    #[DataProvider( 'blank_name_provider' )]
    public function test_a_name_that_is_blank_once_sanitized_fails( string $name ): void {
        $result = $this->controller->validate_name( $name, $this->request, 'name' );

        $this->assertInstanceOf( WP_Error::class, $result );
        $this->assertSame( 'dgwqr_name_required', $result->get_error_code() );
    }

    public function test_published_products_without_a_price_pass(): void {
        $GLOBALS['dgwqr_test_products'][12] = new WC_Product( 'publish', '' );
        $GLOBALS['dgwqr_test_products'][15] = new WC_Product( 'publish', '' );

        $items = array(
            array( 'product_id' => 12, 'quantity' => 1 ),
            array( 'product_id' => 15, 'quantity' => 3 ),
        );

        $this->assertTrue( $this->controller->validate_items( $items, $this->request, 'items' ) );
    }

    /**
     * Products that cannot be quoted. Null means the product does not exist.
     *
     * @return array<string, array{?WC_Product}>
     */
    public static function unquotable_product_provider(): array {
        return array(
            'missing product' => array( null ),
            'draft product'   => array( new WC_Product( 'draft', '' ) ),
            'has a price'     => array( new WC_Product( 'publish', '49.90' ) ),
        );
    }

    #[DataProvider( 'unquotable_product_provider' )]
    public function test_a_product_that_cannot_be_quoted_fails( ?WC_Product $product ): void {
        $GLOBALS['dgwqr_test_products'][12] = new WC_Product( 'publish', '' );

        if ( null !== $product ) {
            $GLOBALS['dgwqr_test_products'][20] = $product;
        }

        $items = array(
            array( 'product_id' => 12, 'quantity' => 1 ),
            array( 'product_id' => 20, 'quantity' => 1 ),
        );

        $result = $this->controller->validate_items( $items, $this->request, 'items' );

        $this->assertInstanceOf( WP_Error::class, $result );
        $this->assertSame( 'dgwqr_product_not_quotable', $result->get_error_code() );
        $this->assertSame( 'Product 20 cannot be quoted.', $result->get_error_message() );
    }

    public function test_an_empty_honeypot_passes(): void {
        $this->assertTrue( $this->controller->validate_honeypot( '', $this->request, 'website' ) );
    }

    public function test_a_filled_honeypot_fails(): void {
        $result = $this->controller->validate_honeypot( 'https://spam.example', $this->request, 'website' );

        $this->assertInstanceOf( WP_Error::class, $result );
        $this->assertSame( 'dgwqr_rejected', $result->get_error_code() );
    }

    public function test_each_validator_returns_a_schema_error_unchanged(): void {
        $schema_error = new WP_Error( 'rest_invalid_param', 'Invalid parameter.' );

        $GLOBALS['dgwqr_test_schema_error'] = $schema_error;

        $this->assertSame( $schema_error, $this->controller->validate_name( 'Maria', $this->request, 'name' ) );
        $this->assertSame( $schema_error, $this->controller->validate_items( array(), $this->request, 'items' ) );
        $this->assertSame( $schema_error, $this->controller->validate_honeypot( '', $this->request, 'website' ) );
    }
}
