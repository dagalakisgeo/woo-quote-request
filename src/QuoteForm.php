<?php
/**
 * Quote request form for Woo Quote Request.
 */

namespace Dagalakisgeo\WooQuoteRequest;

/**
 * Prints the quote form through the [dgwqr_quote_form] shortcode.
 */
final class QuoteForm {

    /**
     * The shortcode tag that prints the form.
     */
    public const SHORTCODE = 'dgwqr_quote_form';

    /**
     * Returns the form's HTML and loads the quote script.
     *
     * WordPress puts a shortcode's return value where the tag stood, so the HTML
     * is collected in an output buffer and returned, never echoed.
     *
     * @return string The form's HTML.
     */
    public function render(): string {
        Assets::enqueue();

        ob_start();
        ?>
        <div class="dgwqr-form-wrap">
            <div class="dgwqr-notice" id="dgwqr-notice" tabindex="-1"></div>

            <h2 id="dgwqr-basket-title" tabindex="-1" aria-describedby="dgwqr-items-error"><?php esc_html_e( 'Products in your quote', 'woo-quote-request' ); ?></h2>
            <div id="dgwqr-basket"></div>
            <p class="dgwqr-field-error" id="dgwqr-items-error"></p>
            <p class="screen-reader-text" id="dgwqr-basket-status" role="status"></p>

            <noscript><p><?php esc_html_e( 'This form needs JavaScript.', 'woo-quote-request' ); ?></p></noscript>

            <form class="dgwqr-form" id="dgwqr-form" method="post" novalidate>
                <p><?php esc_html_e( 'Fields marked * are required.', 'woo-quote-request' ); ?></p>

                <p class="dgwqr-field">
                    <label for="dgwqr-name"><?php esc_html_e( 'Name', 'woo-quote-request' ); ?> <span aria-hidden="true">*</span></label>
                    <input type="text" id="dgwqr-name" name="dgwqr_name" required maxlength="100" autocomplete="name" aria-describedby="dgwqr-name-error">
                    <span class="dgwqr-field-error" id="dgwqr-name-error"></span>
                </p>

                <p class="dgwqr-field">
                    <label for="dgwqr-email"><?php esc_html_e( 'Email', 'woo-quote-request' ); ?> <span aria-hidden="true">*</span></label>
                    <input type="email" id="dgwqr-email" name="dgwqr_email" required maxlength="100" autocomplete="email" aria-describedby="dgwqr-email-error">
                    <span class="dgwqr-field-error" id="dgwqr-email-error"></span>
                </p>

                <p class="dgwqr-field">
                    <label for="dgwqr-phone"><?php esc_html_e( 'Phone', 'woo-quote-request' ); ?></label>
                    <input type="tel" id="dgwqr-phone" name="dgwqr_phone" maxlength="40" autocomplete="tel" aria-describedby="dgwqr-phone-error">
                    <span class="dgwqr-field-error" id="dgwqr-phone-error"></span>
                </p>

                <p class="dgwqr-field">
                    <label for="dgwqr-message"><?php esc_html_e( 'Message', 'woo-quote-request' ); ?></label>
                    <textarea id="dgwqr-message" name="dgwqr_message" rows="5" maxlength="2000" aria-describedby="dgwqr-message-error"></textarea>
                    <span class="dgwqr-field-error" id="dgwqr-message-error"></span>
                </p>

                <div class="dgwqr-hp" aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden;">
                    <label for="dgwqr-website"><?php esc_html_e( 'Leave this field empty', 'woo-quote-request' ); ?></label>
                    <input type="text" id="dgwqr-website" name="website" tabindex="-1" autocomplete="off" value="">
                </div>

                <p><button type="submit" class="button" id="dgwqr-submit"><?php esc_html_e( 'Send quote request', 'woo-quote-request' ); ?></button></p>
            </form>
        </div>
        <?php
        return (string) ob_get_clean();
    }
}
