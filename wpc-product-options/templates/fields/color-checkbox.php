<?php
/**
 * @var $field
 * @var $key
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for pre-selecting product options.
$default_value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? array_map( 'sanitize_text_field', explode( ',', sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ) : [];

if ( empty( $field['options'] ) || ! is_array( $field['options'] ) ) {
    return;
}

foreach ( $field['options'] as $option_key => $option ) {
    if ( isset( $option['value'] ) && $option['value'] !== '' && ! empty( $option['color'] ) ) {
        $option_label = isset( $option['name'] ) && $option['name'] !== '' ? $option['name'] : $option['value'];
        ?>
        <input class="wpcpo-option-field field-checkbox" type="checkbox"
               name="<?php echo esc_attr( $option_key . '[value]' ); ?>" id="<?php echo esc_attr( $option_key ); ?>"
               data-label="<?php echo esc_attr( $option_label ); ?>"
               data-title="<?php echo esc_attr( $field['title'] ); ?>" data-enable-price="1"
               data-price-type="<?php echo esc_attr( $option['price_type'] ); ?>"
               data-price="<?php echo esc_attr( $option['price'] ); ?>"
               data-price-custom="<?php echo esc_attr( $option['custom_price'] ); ?>"
               value="<?php echo esc_attr( $option['value'] ); ?>"
               data-color="<?php echo esc_attr( $option['color'] ); ?>" <?php echo esc_attr( ( $field['default_value'] && ( $field['value'] === $option['value'] ) ) || in_array( $option['value'], $default_value ) ? 'checked' : '' ); ?>>
        <label for="<?php echo esc_attr( $option_key ); ?>">
            <?php
            do_action( 'wpcpo_color_checkbox_option_before', $option, $field );

            echo '<span class="label-color" style="background-color: ' . esc_attr( sanitize_hex_color( $option['color'] ) ) . '"></span>';

            if ( isset( $option['name'] ) && $option['name'] !== '' ) {
                echo '<span class="label-name">' . esc_html( $option['name'] ) . '</span>';
            }

            echo wp_kses_post( Wpcpo_Frontend::get_label_price( $option, 'option' ) );

            do_action( 'wpcpo_color_checkbox_option_after', $option, $field );
            ?>
        </label>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[label]' ); ?>"
               value="<?php echo esc_attr( $option_label ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[price_type]' ); ?>"
               value="<?php echo esc_attr( $option['price_type'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[price]' ); ?>"
               value="<?php echo esc_attr( $option['price'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[custom_price]' ); ?>"
               value="<?php echo esc_attr( $option['custom_price'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[title]' ); ?>"
               value="<?php echo esc_attr( $field['title'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[type]' ); ?>" value="color-checkbox"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[color]' ); ?>"
               value="<?php echo esc_attr( $option['color'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[field]' ); ?>"
               value="<?php echo esc_attr( $key ); ?>"/><!-- // store main key to combine -->
    <?php }
}
