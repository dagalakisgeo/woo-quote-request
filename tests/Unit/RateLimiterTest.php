<?php
/**
 * Tests for RateLimiter.
 */

namespace Dagalakisgeo\WooQuoteRequest\Tests\Unit;

use Dagalakisgeo\WooQuoteRequest\RateLimiter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( RateLimiter::class )]
final class RateLimiterTest extends TestCase {

    /**
     * The limiter under test, new for each test.
     */
    private RateLimiter $limiter;

    protected function setUp(): void {
        dgwqr_test_reset();
        $this->limiter = new RateLimiter();
    }

    protected function tearDown(): void {
        unset( $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_X_FORWARDED_FOR'] );
    }

    public function test_a_new_address_may_save(): void {
        $this->assertSame( 0, $this->limiter->retry_after( '203.0.113.7' ) );
    }

    public function test_an_address_below_the_limit_may_save(): void {
        $this->record_times( '203.0.113.7', RateLimiter::LIMIT - 1 );

        $this->assertSame( 0, $this->limiter->retry_after( '203.0.113.7' ) );
    }

    public function test_an_address_at_the_limit_waits_at_most_one_window(): void {
        $this->record_times( '203.0.113.7', RateLimiter::LIMIT );

        $wait = $this->limiter->retry_after( '203.0.113.7' );

        $this->assertGreaterThan( 0, $wait );
        $this->assertLessThanOrEqual( RateLimiter::WINDOW, $wait );
    }

    public function test_each_address_has_its_own_count(): void {
        $this->record_times( '203.0.113.7', RateLimiter::LIMIT );

        $this->assertSame( 0, $this->limiter->retry_after( '198.51.100.4' ) );
    }

    public function test_later_quotes_do_not_extend_the_window(): void {
        $this->limiter->record( '203.0.113.7' );
        $first = $this->only_transient();

        $this->limiter->record( '203.0.113.7' );
        $second = $this->only_transient();

        $this->assertSame( 2, $second['value']['count'] );
        $this->assertSame( $first['value']['reset_at'], $second['value']['reset_at'] );
    }

    public function test_the_transient_expires_within_one_window(): void {
        $this->limiter->record( '203.0.113.7' );

        $stored = $this->only_transient();

        $this->assertGreaterThan( 0, $stored['expiration'] );
        $this->assertLessThanOrEqual( RateLimiter::WINDOW, $stored['expiration'] );
    }

    public function test_the_transient_name_does_not_contain_the_address(): void {
        $this->limiter->record( '203.0.113.7' );

        $name = array_key_first( $GLOBALS['dgwqr_test_transients'] );

        $this->assertStringStartsWith( 'dgwqr_rl_', $name );
        $this->assertStringNotContainsString( '203.0.113.7', $name );
    }

    /**
     * REMOTE_ADDR values and the address client_ip() should return for each.
     *
     * @return array<string, array{string, string}>
     */
    public static function remote_addr_provider(): array {
        return array(
            'IPv4'      => array( '203.0.113.7', '203.0.113.7' ),
            'IPv6'      => array( '2001:db8::1', '2001:db8::1' ),
            'not an IP' => array( 'localhost', '' ),
            'empty'     => array( '', '' ),
        );
    }

    #[DataProvider( 'remote_addr_provider' )]
    public function test_client_ip_returns_only_a_valid_remote_addr( string $remote_addr, string $expected ): void {
        $_SERVER['REMOTE_ADDR'] = $remote_addr;

        $this->assertSame( $expected, $this->limiter->client_ip() );
    }

    public function test_client_ip_is_empty_without_remote_addr(): void {
        $this->assertSame( '', $this->limiter->client_ip() );
    }

    public function test_client_ip_ignores_x_forwarded_for(): void {
        $_SERVER['REMOTE_ADDR']          = '203.0.113.7';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.4';

        $this->assertSame( '203.0.113.7', $this->limiter->client_ip() );
    }

    public function test_the_filter_can_supply_the_address(): void {
        $_SERVER['REMOTE_ADDR'] = '10.0.0.2';
        add_filter( 'dgwqr_client_ip', fn( string $ip ): string => '198.51.100.4' );

        $this->assertSame( '198.51.100.4', $this->limiter->client_ip() );
    }

    /**
     * Records the same address several times.
     *
     * @param string $ip    The address.
     * @param int    $times How many quotes to record.
     */
    private function record_times( string $ip, int $times ): void {
        for ( $i = 0; $i < $times; $i++ ) {
            $this->limiter->record( $ip );
        }
    }

    /**
     * Returns the one stored transient: its value and its expiration.
     *
     * @return array{value: array{count: int, reset_at: int}, expiration: int}
     */
    private function only_transient(): array {
        $this->assertCount( 1, $GLOBALS['dgwqr_test_transients'] );

        return array_values( $GLOBALS['dgwqr_test_transients'] )[0];
    }
}
