<?php
/**
 * Small stand-ins for the WordPress functions that the tested classes call.
 *
 * Each stub does only what the tests need. They are not WordPress: a passing
 * test proves the plugin's own logic, not how WordPress behaves.
 */

/**
 * Returns the text untranslated, as WordPress does when no translation is loaded.
 *
 * @param string $text   The text to translate.
 * @param string $domain The text domain.
 * @return string The same text.
 */
function __( string $text, string $domain = 'default' ): string {
    return $text;
}
