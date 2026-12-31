<?php
/**
 * @var $field
 * @var $key
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for pre-selecting product options.
$default_value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';

if ( empty( $field['options'] ) || ! is_array( $field['options'] ) ) {
    return;
}

foreach ( $field['options'] as $option_key => $option ) {
    if ( isset( $option['value'] ) && $option['value'] !== '' ) {
        $option_label = isset( $option['name'] ) && $option['name'] !== '' ? $option['name'] : $option['value'];
        ?>
        <label for="<?php echo esc_attr( $option_key ); ?>">
            <input class="wpcpo-option-field field-radio" type="radio"
                   name="<?php echo esc_attr( $key . '[value]' ); ?>" id="<?php echo esc_attr( $option_key ); ?>"
                   data-label="<?php echo esc_attr( $option_label ); ?>"
                   data-title="<?php echo esc_attr( $field['title'] ); ?>" data-enable-price="1"
                   data-price-type="<?php echo esc_attr( $option['price_type'] ); ?>"
                   data-price="<?php echo esc_attr( $option['price'] ); ?>"
                   data-price-custom="<?php echo esc_attr( $option['custom_price'] ); ?>"
                   value="<?php echo esc_attr( $option['value'] ); ?>" <?php echo esc_attr( ( $field['default_value'] && ( $field['value'] === $option['value'] ) ) || $default_value === $option['value'] ? 'checked' : '' ); ?>>
            <?php echo esc_html( $option_label ); ?>
            <span><?php echo wp_kses_post( Wpcpo_Frontend::get_label_price( $option, 'option' ) ); ?></span>
        </label>
    <?php }
}
?>
<input type="hidden" name="<?php echo esc_attr( $key . '[label]' ); ?>" value=""/>
<input type="hidden" name="<?php echo esc_attr( $key . '[price_type]' ); ?>" value=""/>
<input type="hidden" name="<?php echo esc_attr( $key . '[price]' ); ?>" value=""/>
<input type="hidden" name="<?php echo esc_attr( $key . '[custom_price]' ); ?>" value=""/>
<input type="hidden" name="<?php echo esc_attr( $key . '[type]' ); ?>" value="radio"/>
