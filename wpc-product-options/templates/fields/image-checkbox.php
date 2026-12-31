<?php
/**
 * @var $field
 * @var $key
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $field['options'] ) || ! is_array( $field['options'] ) ) {
    return;
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for pre-selecting product options.
$default_value      = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? array_map( 'sanitize_text_field', explode( ',', sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) ) ) : [];
$tooltip_library    = Wpcpo_Backend::get_setting( 'tooltip_library', 'none' );
$tooltip_position   = Wpcpo_Backend::get_setting( 'tooltip_position', 'top' );
$tooltip_image_size = Wpcpo_Backend::get_setting( 'tooltip_image_size', 'woocommerce_thumbnail' );

switch ( $tooltip_library ) {
    case 'tippy':
        $tooltip_class = 'wpcpo-tippy-tooltip tippy--' . $tooltip_position;
        break;
    case 'hint':
        $tooltip_class = 'wpcpo-hint-tooltip hint--' . $tooltip_position;
        break;
    default:
        $tooltip_class = '';
}

foreach ( $field['options'] as $option_key => $option ) {
    if ( isset( $option['value'] ) && $option['value'] !== '' && ! empty( $option['image'] ) ) {
        $option_label = isset( $option['name'] ) && $option['name'] !== '' ? $option['name'] : $option['value'];

        switch ( $tooltip_library ) {
            case 'tippy':
                $tooltip_content = htmlentities( '<span class="wpcpo-tippy wpcpo-tippy-' . esc_attr( $option_key ) . '"><span class="wpcpo-tippy-inner"><span class="wpcpo-tippy-image">' . wp_get_attachment_image( $option['image'], $tooltip_image_size ) . '</span><span class="wpcpo-tippy-label">' . esc_html( $option_label ) . '</span></span></span>' );
                break;
            case 'hint':
                $tooltip_content = $option_label;
                break;
            default:
                $tooltip_content = '';
        }
        ?>
        <input class="wpcpo-option-field field-checkbox" type="checkbox"
               name="<?php echo esc_attr( $option_key . '[value]' ); ?>" id="<?php echo esc_attr( $option_key ); ?>"
               data-label="<?php echo esc_attr( $option_label ); ?>"
               data-title="<?php echo esc_attr( $field['title'] ); ?>" data-enable-price="1"
               data-price-type="<?php echo esc_attr( $option['price_type'] ); ?>"
               data-price="<?php echo esc_attr( $option['price'] ); ?>"
               data-price-custom="<?php echo esc_attr( $option['custom_price'] ); ?>"
               value="<?php echo esc_attr( $option['value'] ); ?>"
               data-image="<?php echo esc_attr( $option['image'] ); ?>" <?php echo esc_attr( ( $field['default_value'] && ( $field['value'] === $option['value'] ) ) || in_array( $option['value'], $default_value ) ? 'checked' : '' ); ?>>
        <?php
        switch ( $tooltip_library ) {
            case 'tippy':
                echo '<label for="' . esc_attr( $option_key ) . '" class="' . esc_attr( $tooltip_class ) . '" data-tippy-content="' . esc_attr( $tooltip_content ) . '">';
                break;
            case 'hint':
                echo '<label for="' . esc_attr( $option_key ) . '">';
                echo '<span class="label-inner ' . esc_attr( $tooltip_class ) . '" aria-label="' . esc_attr( $tooltip_content ) . '">';
                break;
            default:
                echo '<label for="' . esc_attr( $option_key ) . '">';
        }

        do_action( 'wpcpo_image_checkbox_option_before', $option, $field );

        echo wp_get_attachment_image( $option['image'] );

        if ( isset( $option['name'] ) && $option['name'] !== '' ) {
            echo '<span class="label-name">' . esc_html( $option['name'] ) . '</span>';
        }

        echo wp_kses_post( Wpcpo_Frontend::get_label_price( $option, 'option' ) );

        do_action( 'wpcpo_image_checkbox_option_after', $option, $field );

        switch ( $tooltip_library ) {
            case 'tippy':
                echo '</label>';
                break;
            case 'hint':
                echo '</span></label>';
                break;
            default:
                echo '</label>';
        }
        ?>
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
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[type]' ); ?>" value="image-checkbox"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[image]' ); ?>"
               value="<?php echo esc_attr( $option['image'] ); ?>"/>
        <input type="hidden" name="<?php echo esc_attr( $option_key . '[field]' ); ?>"
               value="<?php echo esc_attr( $key ); ?>"/><!-- // store main key to combine -->
    <?php }
}
