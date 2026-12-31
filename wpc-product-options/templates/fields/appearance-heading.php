<?php
/**
 * @var $field
 * @var $key
 */

defined( 'ABSPATH' ) || exit;

$allowed_levels = [ 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ];
$level          = isset( $field['level'] ) && in_array( strtolower( (string) $field['level'] ), $allowed_levels, true ) ? strtolower( (string) $field['level'] ) : 'h3';

echo '<' . tag_escape( $level ) . '>' . esc_html( $field['heading'] ?? '' ) . '</' . tag_escape( $level ) . '>';
