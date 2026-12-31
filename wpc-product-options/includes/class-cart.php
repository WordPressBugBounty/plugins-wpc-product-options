<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Wpcpo_Cart' ) ) {
	class Wpcpo_Cart {
		protected static $instance = null;

		public static function instance() {
			if ( is_null( self::$instance ) ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		public function __construct() {
			add_action( 'wp', [ $this, 'process_file_link' ] );

			// Load cart data per page load
			add_filter( 'woocommerce_get_cart_item_from_session', [ $this, 'get_cart_item_from_session' ], 20, 2 );

			// Validation
			add_filter( 'woocommerce_add_to_cart_validation', [ $this, 'add_to_cart_validation' ], 10, 2 );

			// Add item data to the cart
			add_filter( 'woocommerce_add_cart_item_data', [ $this, 'add_cart_item_data' ], 11, 4 );

			// Get item data to display
			add_filter( 'woocommerce_get_item_data', [ $this, 'get_item_data' ], 10, 2 );

			// Add meta to order
			add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'order_line_item' ], 10, 3 );
			add_action( 'woocommerce_order_item_meta_start', [ $this, 'order_item_meta' ], 10, 2 );

			// Admin order item meta
			add_action( 'woocommerce_before_order_itemmeta', [ $this, 'order_item_meta' ], 10, 2 );

			// Before calculate totals
			add_action( 'woocommerce_before_mini_cart_contents', [ $this, 'before_mini_cart_contents' ], 999999 );
			add_action( 'woocommerce_before_calculate_totals', [ $this, 'before_calculate_totals' ], 999999 );

			// Cart item price & subtotal
			add_filter( 'woocommerce_cart_item_price', [ $this, 'cart_item_price' ], 999999, 2 );
			add_filter( 'woocommerce_cart_item_subtotal', [ $this, 'cart_item_subtotal' ], 999999, 2 );

			// Cart item link
			add_filter( 'woocommerce_cart_item_permalink', [ $this, 'cart_item_permalink' ], 10, 2 );
		}

		function process_file_link() {
			$unsafe_inline_mimes = [
				'text/html',
				'application/xhtml+xml',
				'image/svg+xml',
				'text/xml',
				'application/xml',
				'text/javascript',
				'application/javascript',
			];

			// cart file download
			if ( isset( $_GET['wpcpo-key'], $_GET['wpcpo-cart-item'], $_GET['_wpnonce'] ) && ( false !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wpcpo_cart_file' ) ) ) {
				$file_key      = sanitize_text_field( wp_unslash( $_GET['wpcpo-key'] ) );
				$cart_item_key = sanitize_text_field( wp_unslash( $_GET['wpcpo-cart-item'] ) );

				if ( ! str_starts_with( $file_key, 'wpcpo-' ) ) {
					$file_key = 'wpcpo-' . $file_key;
				}

				if ( ! empty( WC()->cart ) && isset( WC()->cart->cart_contents[ $cart_item_key ]['wpcpo-options'][ $file_key ]['url'] ) ) {
					$file_name     = sanitize_file_name( basename( (string) WC()->cart->cart_contents[ $cart_item_key ]['wpcpo-options'][ $file_key ]['value'] ) );
					$tmp_file_name = WC()->cart->cart_contents[ $cart_item_key ]['wpcpo-options'][ $file_key ]['file'];

					// Security: validate the file path is within the uploads directory
					if ( ! $this->validate_file_path( $tmp_file_name ) ) {
						wp_die( esc_html__( 'Invalid file path.', 'wpc-product-options' ), 403 );
					}

					if ( ! file_exists( $tmp_file_name ) ) {
						wp_die( esc_html__( 'File not found.', 'wpc-product-options' ), 404 );
					}

					$mime_type = false;

					if ( function_exists( 'finfo_open' ) ) {
						$finfo     = finfo_open( FILEINFO_MIME_TYPE );
						$mime_type = finfo_file( $finfo, $tmp_file_name );
						finfo_close( $finfo );
					} elseif ( function_exists( 'mime_content_type' ) ) {
						$mime_type = mime_content_type( $tmp_file_name );
					}

					// clean all levels of output buffering
					// this is needed in case some 3rd-party plugin interferes with the output buffer
					while ( ob_get_level() ) {
						ob_end_clean();
					}

					header( 'Expires: 0' );
					header( 'Cache-Control: must-revalidate, post-check=0, pre-check=0' );
					header( 'Cache-Control: private', false );
					header( 'X-Content-Type-Options: nosniff' );

					$force_download = ( isset( $_GET['force_download'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['force_download'] ) ) ) || ( $mime_type && in_array( strtolower( $mime_type ), $unsafe_inline_mimes, true ) );

					if ( $force_download ) {
						header( 'Content-disposition: attachment; filename="' . $file_name . '"' );
					}

					if ( $mime_type ) {
						header( "Content-type: $mime_type" );
					}

					header( 'Content-Transfer-Encoding: binary' );
					header( 'Content-Length: ' . filesize( $tmp_file_name ) );
					readfile( $tmp_file_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile

					exit();
				}
			}

			// order file download
			if ( isset( $_GET['wpcpo-key'], $_GET['wpcpo-order-item'], $_GET['_wpnonce'] ) ) {
				$file_key      = sanitize_text_field( wp_unslash( $_GET['wpcpo-key'] ) );
				$order_item_id = absint( wp_unslash( $_GET['wpcpo-order-item'] ) );

				if ( ! $order_item_id ) {
					wp_die( esc_html__( 'Invalid order item.', 'wpc-product-options' ), 400 );
				}

				if ( ! str_starts_with( $file_key, 'wpcpo-' ) ) {
					$file_key = 'wpcpo-' . $file_key;
				}

				// Retrieve order associated with this order item
				$order_id = function_exists( 'wc_get_order_id_by_order_item_id' ) ? wc_get_order_id_by_order_item_id( $order_item_id ) : 0;
				$order    = $order_id ? wc_get_order( $order_id ) : false;

				if ( ! $order && class_exists( 'WC_Order_Factory' ) ) {
					$order_item = WC_Order_Factory::get_order_item( $order_item_id );
					if ( $order_item && is_callable( [ $order_item, 'get_order' ] ) ) {
						$order = $order_item->get_order();
					} elseif ( $order_item && is_callable( [ $order_item, 'get_order_id' ] ) ) {
						$order = wc_get_order( $order_item->get_order_id() );
					}
				}

				if ( ! $order ) {
					wp_die( esc_html__( 'Invalid order.', 'wpc-product-options' ), 404 );
				}

				$nonce               = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );
				$order_key           = sanitize_text_field( wp_unslash( $_GET['order_key'] ?? ( $_GET['wpcpo-order-key'] ?? '' ) ) );
				$has_valid_order_key = ! empty( $order_key ) && hash_equals( (string) $order->get_order_key(), $order_key );

				// Validate security token: require either a valid nonce or a valid order key
				if ( ! wp_verify_nonce( $nonce, 'wpcpo_order_file' ) && ! $has_valid_order_key ) {
					wp_die( esc_html__( 'Invalid security token.', 'wpc-product-options' ), 403 );
				}

				// Authorization / Ownership check
				$is_authorized = false;

				// 1. User has shop manager or admin capabilities
				if ( current_user_can( 'manage_woocommerce' ) || current_user_can( 'edit_shop_orders' ) ) {
					$is_authorized = true;
				}

				// 2. Current logged-in user is the customer who placed the order
				if ( ! $is_authorized && is_user_logged_in() ) {
					$current_user_id = get_current_user_id();
					$customer_id     = (int) $order->get_customer_id();

					if ( ( $customer_id > 0 && $customer_id === $current_user_id ) || current_user_can( 'view_order', $order->get_id() ) ) {
						$is_authorized = true;
					}
				}

				// 3. Guest or email access verified by secret order key
				if ( ! $is_authorized && $has_valid_order_key ) {
					$is_authorized = true;
				}

				if ( ! $is_authorized ) {
					wp_die( esc_html__( 'You do not have permission to download this file.', 'wpc-product-options' ), 403 );
				}

				if ( ( $options = wc_get_order_item_meta( $order_item_id, '_wpcpo_options_v2' ) ) && isset( $options[ $file_key ] ) ) {
					$file_name     = sanitize_file_name( basename( (string) $options[ $file_key ]['value'] ) );
					$tmp_file_name = $options[ $file_key ]['file'];

					// Security: validate the file path is within the uploads directory
					if ( ! $this->validate_file_path( $tmp_file_name ) ) {
						wp_die( esc_html__( 'Invalid file path.', 'wpc-product-options' ), 403 );
					}

					if ( ! file_exists( $tmp_file_name ) ) {
						wp_die( esc_html__( 'File not found.', 'wpc-product-options' ), 404 );
					}

					$mime_type = false;

					if ( function_exists( 'finfo_open' ) ) {
						$finfo     = finfo_open( FILEINFO_MIME_TYPE );
						$mime_type = finfo_file( $finfo, $tmp_file_name );
						finfo_close( $finfo );
					} elseif ( function_exists( 'mime_content_type' ) ) {
						$mime_type = mime_content_type( $tmp_file_name );
					}

					// clean all levels of output buffering
					// this is needed in case some 3rd-party plugin interferes with the output buffer
					while ( ob_get_level() ) {
						ob_end_clean();
					}

					header( 'Expires: 0' );
					header( 'Cache-Control: must-revalidate, post-check=0, pre-check=0' );
					header( 'Cache-Control: private', false );
					header( 'X-Content-Type-Options: nosniff' );

					$force_download = ( isset( $_GET['force_download'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['force_download'] ) ) ) || ( $mime_type && in_array( strtolower( $mime_type ), $unsafe_inline_mimes, true ) );

					if ( $force_download ) {
						header( 'Content-disposition: attachment; filename="' . $file_name . '"' );
					}

					if ( $mime_type ) {
						header( "Content-type: $mime_type" );
					}

					header( 'Content-Transfer-Encoding: binary' );
					header( 'Content-Length: ' . filesize( $tmp_file_name ) );
					readfile( $tmp_file_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile

					exit();
				}
			}
		}

		private function clean_custom_price( $custom_price ) {
			return preg_replace( '/[^0-9\+\-\*\/\(\)\.vdpqlws]/', '', $custom_price );
		}

		private function word_count( $string ) {
			$formatted_string = preg_replace( '/\s+/', ' ', trim( wp_strip_all_tags( $string ) ) );
			$words            = explode( ' ', $formatted_string );

			return apply_filters( 'wpcpo_word_count', count( $words ), $string );
		}

		private function get_custom_price( $custom_price, $quantity, $product_price, $value, $total = 0 ) {
			return 0;
		}

		private function get_custom_price_dimensions( $dimensions, $custom_price, $quantity, $product_price, $value, $total = 0 ) {
			return 0;
		}

		public function add_to_cart_validation( $passed, $product_id ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Request is handled upstream by WooCommerce add-to-cart flow.
			$post_data = wc_clean( wp_unslash( $_REQUEST ) );

			if ( isset( $post_data['order_again'] ) ) {
				return $passed;
			}

			$_product = wc_get_product( $product_id );

			// check required
			if ( ( $fields = Wpcpo_Frontend::get_required_fields( $_product ) ) && ! empty( $fields ) ) {
				$has_required_fields = true;

				foreach ( $fields as $key => $field ) {
					if ( ! empty( $field['options'] ) ) {
						$has_required_options = false;

						foreach ( $field['options'] as $option_key => $option ) {
							if ( isset( $post_data[ $option_key ]['value'] ) && $post_data[ $option_key ]['value'] != '' ) {
								$has_required_options = true;
								break;
							}
						}

						if ( isset( $post_data[ $key ]['value'] ) && $post_data[ $key ]['value'] != '' ) {
							$has_required_options = true;
						}

						if ( ! $has_required_options ) {
							$has_required_fields = false;
							break;
						}
					} else {
						if ( ! isset( $post_data[ $key ] ) || ! isset( $post_data[ $key ]['value'] ) || $post_data[ $key ]['value'] == '' ) {
							$has_required_fields = false;
							break;
						}
					}
				}

				if ( ! $has_required_fields ) {
					wc_add_notice( esc_html__( 'You cannot add this product to the cart.', 'wpc-product-options' ), 'error' );

					return false;
				}
			}

			// check file
			if ( ( $fields = Wpcpo_Frontend::get_file_fields( $_product ) ) && ! empty( $fields ) ) {
				foreach ( $post_data as $key => $data ) {
					if ( str_starts_with( $key, 'wpcpo-' ) && isset( $data['type'] ) && $data['type'] === 'file' && isset( $data['value'] ) && $data['value'] !== '' ) {
						// check file
						// phpcs:ignore WordPress.Security.NonceVerification.Missing -- File upload is validated inside WooCommerce add-to-cart flow.
						if ( isset( $_FILES[ $key ]['name'], $_FILES[ $key ]['size'], $fields[ $key ] ) && '' !== $_FILES[ $key ]['name'] ) {
							// phpcs:ignore WordPress.Security.NonceVerification.Missing -- File upload is validated inside WooCommerce add-to-cart flow.
							$file_name = sanitize_file_name( wp_unslash( $_FILES[ $key ]['name'] ) );
							// phpcs:ignore WordPress.Security.NonceVerification.Missing -- File upload is validated inside WooCommerce add-to-cart flow.
							$file_size = absint( $_FILES[ $key ]['size'] );
							$exts      = array_map( 'trim', explode( ',', Wpcpo_Backend::upload_filetypes( $fields[ $key ]['filetypes'] ) ) );
							$ext       = '.' . strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
							$size_min  = absint( $fields[ $key ]['size_min'] ?? 0 );
							$size_max  = absint( $fields[ $key ]['size_max'] ?? wp_max_upload_size() );

							if ( ! in_array( $ext, $exts, true ) ) {
								wc_add_notice( esc_html__( 'You cannot add this product to the cart.', 'wpc-product-options' ), 'error' );
								wc_add_notice( esc_html__( 'The uploaded file has an incorrect extension.', 'wpc-product-options' ), 'error' );

								return false;
							}

							if ( $size_min && ( $size_min > $file_size ) ) {
								wc_add_notice( esc_html__( 'You cannot add this product to the cart.', 'wpc-product-options' ), 'error' );
								wc_add_notice( sprintf( /* translators: file size */ esc_html__( 'The uploaded file must be larger than %s in size.', 'wpc-product-options' ), size_format( $size_min ) ), 'error' );

								return false;
							}

							if ( $size_max && ( $size_max < $file_size ) ) {
								wc_add_notice( esc_html__( 'You cannot add this product to the cart.', 'wpc-product-options' ), 'error' );
								wc_add_notice( sprintf( /* translators: file size */ esc_html__( 'The uploaded file exceeds %s in size.', 'wpc-product-options' ), size_format( $size_max ) ), 'error' );

								return false;
							}
						}
					}
				}
			}

			return $passed;
		}

		public function add_cart_item_data( $cart_item_data, $product_id, $variation_id = 0 ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Request is handled upstream by WooCommerce add-to-cart flow.
			if ( empty( $_REQUEST ) || empty( $product_id ) || ! empty( $cart_item_data['wpcpo-options'] ) ) {
				return $cart_item_data;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Request is handled upstream by WooCommerce add-to-cart flow.
			$post_data    = wc_clean( wp_unslash( $_REQUEST ) );
			$post_options = [];

			// Saved configuration is the only trusted source for option data and prices
			$fields = $this->get_trusted_fields( $product_id, absint( $variation_id ) );

			foreach ( $post_data as $key => $data ) {
				if ( str_starts_with( $key, 'wpcpo-' ) && is_array( $data ) && isset( $data['value'] ) && $data['value'] !== '' ) {
					$clean_key = sanitize_text_field( $key );

					if ( apply_filters( 'wpcpo_clear_request_data', true, $cart_item_data, $product_id ) ) {
						unset( $_REQUEST[ $key ] );
					}

					// Security: ignore any option that does not exist in the product configuration
					if ( ! isset( $fields[ $clean_key ] ) && ! $this->is_option_key( $clean_key, $fields ) ) {
						continue;
					}

					// file upload
					if ( isset( $data['type'] ) && $data['type'] === 'file' ) {
						// Security: only accept uploads for configured file upload fields
						if ( ( $fields[ $clean_key ]['type'] ?? '' ) !== 'file-upload' ) {
							continue;
						}

						// phpcs:ignore WordPress.Security.NonceVerification.Missing -- File upload is validated inside WooCommerce add-to-cart flow.
						if ( isset( $_FILES[ $key ]['name'], $_FILES[ $key ]['type'], $_FILES[ $key ]['tmp_name'], $_FILES[ $key ]['error'], $_FILES[ $key ]['size'] ) && '' !== $_FILES[ $key ]['name'] ) {
							$file_array = [
								'name'     => sanitize_file_name( wp_unslash( $_FILES[ $key ]['name'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated inside WooCommerce add-to-cart flow.
								'type'     => sanitize_mime_type( wp_unslash( $_FILES[ $key ]['type'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated inside WooCommerce add-to-cart flow.
								'tmp_name' => sanitize_text_field( $_FILES[ $key ]['tmp_name'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Server temporary path; unslashing breaks Windows paths.
								'error'    => absint( $_FILES[ $key ]['error'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated inside WooCommerce add-to-cart flow.
								'size'     => absint( $_FILES[ $key ]['size'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated inside WooCommerce add-to-cart flow.
							];

							$exts     = array_map( 'trim', explode( ',', Wpcpo_Backend::upload_filetypes( $fields[ $clean_key ]['filetypes'] ?? '' ) ) );
							$ext      = '.' . strtolower( pathinfo( $file_array['name'], PATHINFO_EXTENSION ) );
							$size_min = absint( $fields[ $clean_key ]['size_min'] ?? 0 );
							$size_max = absint( $fields[ $clean_key ]['size_max'] ?? wp_max_upload_size() );

							if ( ! in_array( $ext, $exts, true ) || ( $size_min && $size_min > $file_array['size'] ) || ( $size_max && $size_max < $file_array['size'] ) ) {
								continue;
							}

							$upload = $this->handle_upload( $file_array );

							if ( $upload && empty( $upload['error'] ) ) {
								$data = wc_clean( $data );

								// Security: these keys must only come from the upload result
								unset( $data['file_url'] );

								$data['value'] = basename( wc_clean( $upload['url'] ) );
								$data['file']  = wc_clean( $upload['file'] );
								$data['url']   = wc_clean( $upload['url'] );

								// Security: price data must come from the saved configuration
								$trusted = $this->get_trusted_option( $clean_key, $data, $fields );

								$post_options[ $clean_key ] = array_merge( $data, (array) $trusted );
							}
						}
					} else {
						// Security: sanitize option data - strip keys that should only come from file uploads
						unset( $data['file'], $data['url'], $data['file_url'] );
						$data = wc_clean( $data );

						// Security: price data must come from the saved configuration, never from the request
						$trusted = $this->get_trusted_option( $clean_key, $data, $fields );

						if ( $trusted === null ) {
							continue;
						}

						$post_options[ $clean_key ] = array_merge( $data, $trusted );
					}
				}
			}

			if ( ! empty( $post_options ) ) {
				$cart_item_data['wpcpo-options'] = $post_options;
			}

			if ( ! empty( $post_data['wpcpo_url'] ) && is_string( $post_data['wpcpo_url'] ) ) {
				$cart_item_data['wpcpo-url'] = sanitize_text_field( ltrim( $post_data['wpcpo_url'], '?&' ) );
			}

			return $cart_item_data;
		}

		/**
		 * Check whether a key is an option key of a saved field (checkbox-like fields).
		 *
		 * @param string $key    Submitted key.
		 * @param array  $fields Saved product fields.
		 *
		 * @return bool
		 */
		private function is_option_key( $key, $fields ) {
			foreach ( $fields as $field ) {
				if ( is_array( $field ) && ! empty( $field['options'] ) && is_array( $field['options'] ) && isset( $field['options'][ $key ] ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Get the saved option configuration of a product. This is the only trusted source of option prices.
		 *
		 * @param int $product_id   Parent product ID.
		 * @param int $variation_id Variation ID.
		 *
		 * @return array
		 */
		private function get_trusted_fields( $product_id, $variation_id = 0 ) {
			$fields = Wpcpo_Frontend::get_fields( $product_id );

			return is_array( $fields ) ? $fields : [];
		}

		/**
		 * Resolve the submitted option against the saved product configuration.
		 * Price related data is always taken from the saved configuration, never from the request.
		 *
		 * @param string $key    Submitted field/option key.
		 * @param array  $data   Submitted (cleaned) data.
		 * @param array  $fields Saved product fields.
		 *
		 * @return array|null Trusted data to merge over the submitted data, or null if the key is unknown.
		 */
		private function get_trusted_option( $key, $data, $fields ) {
			$trusted = [
				'price_type'   => '',
				'price'        => '',
				'custom_price' => '',
			];
			$source  = null;

			if ( isset( $fields[ $key ] ) && is_array( $fields[ $key ] ) ) {
				// Field submitted by its own key (text, select, radio, dimensions, ...)
				$field = $fields[ $key ];

				// File upload fields are stored with the "file" type
				$trusted['type']  = ( $field['type'] ?? '' ) === 'file-upload' ? 'file' : ( $field['type'] ?? '' );
				$trusted['title'] = $field['title'] ?? '';

				if ( ! empty( $field['options'] ) && is_array( $field['options'] ) ) {
					$value = isset( $data['value'] ) && is_scalar( $data['value'] ) ? (string) $data['value'] : '';

					foreach ( $field['options'] as $option ) {
						if ( isset( $option['value'] ) && (string) $option['value'] === $value ) {
							$source          = $option;
							$trusted['label'] = ( isset( $option['name'] ) && $option['name'] !== '' ) ? $option['name'] : $option['value'];

							foreach ( [ 'image', 'color' ] as $extra ) {
								if ( isset( $option[ $extra ] ) ) {
									$trusted[ $extra ] = $option[ $extra ];
								}
							}

							break;
						}
					}
				} elseif ( ! empty( $field['enable_price'] ) ) {
					$source = $field;
				}

				// Dimensions: keep submitted values inside the configured range (no negative values)
				if ( ( $field['type'] ?? '' ) === 'dimensions' && ! empty( $field['dimensions'] ) && is_array( $field['dimensions'] ) ) {
					$submitted = isset( $data['dimensions'] ) && is_array( $data['dimensions'] ) ? array_values( $data['dimensions'] ) : [];
					$clamped   = [];

					foreach ( array_values( $field['dimensions'] ) as $i => $dimension ) {
						$val = isset( $submitted[ $i ] ) && is_numeric( $submitted[ $i ] ) ? (float) $submitted[ $i ] : 0.0;
						$val = max( 0.0, $val );

						if ( isset( $dimension['min'] ) && is_numeric( $dimension['min'] ) ) {
							$val = max( (float) $dimension['min'], $val );
						}

						if ( isset( $dimension['max'] ) && is_numeric( $dimension['max'] ) && (float) $dimension['max'] > 0 ) {
							$val = min( (float) $dimension['max'], $val );
						}

						$clamped[] = $val;
					}

					$trusted['dimensions'] = $clamped;
				}
			} else {
				// Option submitted by its own key (checkbox, image-checkbox, color-checkbox)
				$found = false;

				foreach ( $fields as $field_key => $field ) {
					if ( ! is_array( $field ) || empty( $field['options'] ) || ! is_array( $field['options'] ) || ! isset( $field['options'][ $key ] ) ) {
						continue;
					}

					$option = $field['options'][ $key ];

					if ( ! is_array( $option ) || ! isset( $option['value'] ) || $option['value'] === '' ) {
						return null;
					}

					$found            = true;
					$source           = $option;
					$trusted['type']  = $field['type'] ?? '';
					$trusted['title'] = $field['title'] ?? '';
					$trusted['field'] = $field_key;
					$trusted['value'] = $option['value'];
					$trusted['label'] = ( isset( $option['name'] ) && $option['name'] !== '' ) ? $option['name'] : $option['value'];

					foreach ( [ 'image', 'color' ] as $extra ) {
						if ( isset( $option[ $extra ] ) ) {
							$trusted[ $extra ] = $option[ $extra ];
						}
					}

					break;
				}

				if ( ! $found ) {
					return null;
				}
			}

			if ( is_array( $source ) ) {
				$trusted['price_type']   = isset( $source['price_type'] ) && is_scalar( $source['price_type'] ) ? (string) $source['price_type'] : '';
				$trusted['price']        = isset( $source['price'] ) && is_scalar( $source['price'] ) ? (string) $source['price'] : '';
				$trusted['custom_price'] = isset( $source['custom_price'] ) && is_scalar( $source['custom_price'] ) ? (string) $source['custom_price'] : '';
			}

			return $trusted;
		}

		/**
		 * Re-apply the saved pricing configuration to the options stored in a cart item.
		 * Unknown options are kept (for display) but never priced.
		 *
		 * @param array $options      Cart item options.
		 * @param int   $product_id   Parent product ID.
		 * @param int   $variation_id Variation ID.
		 *
		 * @return array
		 */
		private function sanitize_cart_options( $options, $product_id, $variation_id = 0 ) {
			if ( ! is_array( $options ) ) {
				return [];
			}

			$fields = $this->get_trusted_fields( $product_id, $variation_id );

			foreach ( $options as $key => $data ) {
				if ( ! is_array( $data ) ) {
					unset( $options[ $key ] );
					continue;
				}

				$trusted = $this->get_trusted_option( (string) $key, $data, $fields );

				if ( $trusted === null ) {
					$options[ $key ]['price_type']   = '';
					$options[ $key ]['price']        = '';
					$options[ $key ]['custom_price'] = '';
				} else {
					$options[ $key ] = array_merge( $data, $trusted );
				}
			}

			return $options;
		}

		public function handle_upload( $file ) {
			include_once( ABSPATH . 'wp-admin/includes/file.php' );
			include_once( ABSPATH . 'wp-admin/includes/media.php' );

			add_filter( 'upload_dir', [ $this, 'upload_dir' ] );

			$upload = wp_handle_upload( $file, [
				'test_form'                => false,
				'unique_filename_callback' => [ $this, 'unique_filename' ]
			] );

			remove_filter( 'upload_dir', [ $this, 'upload_dir' ] );

			return $upload;
		}

		/**
		 * Validate that a file path is within the WordPress uploads directory.
		 * Prevents arbitrary file read attacks via path traversal.
		 *
		 * @param string $file_path The file path to validate.
		 *
		 * @return bool True if the path is valid and within uploads directory.
		 */
		private function validate_file_path( $file_path ) {
			if ( empty( $file_path ) || ! is_string( $file_path ) ) {
				return false;
			}

			// Resolve the real path to prevent directory traversal (../ etc.)
			$real_path = realpath( $file_path );

			if ( false === $real_path ) {
				return false;
			}

			// The file must be within the WordPress uploads directory
			$upload_dir = wp_upload_dir();
			$upload_base = realpath( $upload_dir['basedir'] );

			if ( false === $upload_base ) {
				return false;
			}

			// Ensure the resolved path starts with the upload base directory
			return str_starts_with( $real_path, $upload_base . DIRECTORY_SEPARATOR );
		}

		public function unique_filename( $dir, $name, $ext ) {
			return apply_filters( 'wpcpo_unique_filename', uniqid() . $ext, $dir, $name, $ext );
		}

		public function upload_dir( $path_data ) {
			global $woocommerce;

			$date_str = gmdate( 'Ymd' );
			$user_str = md5( $woocommerce->session->get_customer_id() );
			$folder   = trim( apply_filters( 'wpcpo_upload_folder', $date_str . '/' . $user_str ), '/' );

			if ( empty( $path_data['subdir'] ) ) {
				$path_data['path']   = $path_data['path'] . '/woocommerce_uploads/wpcpo_uploads/' . $folder;
				$path_data['url']    = $path_data['url'] . '/woocommerce_uploads/wpcpo_uploads/' . $folder;
				$path_data['subdir'] = '/woocommerce_uploads/wpcpo_uploads/' . $folder;
			} else {
				$subdir              = '/woocommerce_uploads/wpcpo_uploads/' . $folder;
				$path_data['path']   = str_replace( $path_data['subdir'], $subdir, $path_data['path'] );
				$path_data['url']    = str_replace( $path_data['subdir'], $subdir, $path_data['url'] );
				$path_data['subdir'] = str_replace( $path_data['subdir'], $subdir, $path_data['subdir'] );
			}

			return apply_filters( 'wpcpo_upload_dir', $path_data );
		}

		public function get_cart_item_from_session( $cart_item, $session_values ) {
			if ( ! empty( $session_values['wpcpo-options'] ) ) {
				$cart_item['wpcpo-options'] = $session_values['wpcpo-options'];
			}

			if ( ! empty( $session_values['wpcpo-url'] ) ) {
				$cart_item['wpcpo-url'] = $session_values['wpcpo-url'];
			}

			return $cart_item;
		}

		public function get_item_data( $item_data, $cart_item ) {
			if ( empty( $cart_item['wpcpo-options'] ) || ! is_array( $cart_item['wpcpo-options'] ) ) {
				return $item_data;
			}

			$combined = [];
			$options  = $cart_item['wpcpo-options'];

			foreach ( $options as $option_key => $option ) {
				if ( isset( $option['value'] ) && ( $option['value'] !== '' ) ) {
					if ( apply_filters( 'wpcpo_cart_item_data_combine', false ) && in_array( $option_key, $combined ) ) {
						continue;
					}

					$data_value   = [];
					$data_value[] = self::get_item_data_str( $option_key, $option, $cart_item );

					if ( apply_filters( 'wpcpo_cart_item_data_combine', false ) && ! empty( $option['field'] ) && empty( $option['combined'] ) ) {
						$combined[] = $option_key;

						// find another option has same field to combine
						foreach ( $options as $opt_key => $opt ) {
							if ( ! empty( $opt['field'] ) && $opt['field'] === $option['field'] && $opt_key !== $option_key && ! in_array( $opt_key, $combined ) ) {
								$combined[] = $opt_key;

								$data_value[] = self::get_item_data_str( $opt_key, $opt, $cart_item );
							}
						}
					}

					$separator = apply_filters( 'wpcpo_cart_item_data_separator', '; ', $option_key, $option, $cart_item );

					$data = [
						'name'  => $option['title'],
						'value' => '<span class="' . esc_attr( 'wpcpo-item-data-value wpcpo-item-data-' . ( $option['type'] ?? 'default' ) ) . '">' . implode( $separator, $data_value ) . '</span>',
					];

					$item_data[] = apply_filters( 'wpcpo_cart_item_data', $data, $option, $cart_item );
				}
			}

			return $item_data;
		}

		public function get_item_data_str( $option_key, $option, $cart_item ) {
			$data_value_str = esc_html( isset( $option['label'] ) && $option['label'] !== '' ? $option['label'] : $option['value'] );

			if ( ! empty( $option['type'] ) ) {
				if ( ( $option['type'] === 'color-picker' ) && apply_filters( 'wpcpo_cart_item_data_makeup', true, 'color-picker' ) ) {
					$data_value_str = '<span class="box-color-picker" style="background: ' . esc_attr( $option['value'] ) . '"></span> ' . esc_html( $option['value'] );
				}

				if ( ( $option['type'] === 'color-checkbox' ) && apply_filters( 'wpcpo_cart_item_data_makeup', true, 'color-checkbox' ) ) {
					$data_value_str = '<span class="box-color-picker" style="background: ' . esc_attr( $option['color'] ?? '' ) . '"></span> ' . esc_html( $option['label'] ?? '' );
				}

				if ( ( $option['type'] === 'image-radio' ) && ! empty( $option['image'] ) && apply_filters( 'wpcpo_cart_item_data_makeup', true, 'image-radio' ) ) {
					$data_value_str = '<span class="box-image-radio">' . wp_get_attachment_image( $option['image'] ) . '</span>';
				}

				if ( ( $option['type'] === 'image-checkbox' ) && ! empty( $option['image'] ) && apply_filters( 'wpcpo_cart_item_data_makeup', true, 'image-checkbox' ) ) {
					$data_value_str = '<span class="box-image-checkbox">' . wp_get_attachment_image( $option['image'] ) . '</span>';
				}

				if ( ( $option['type'] === 'file' ) && ( isset( $option['url'] ) || isset( $option['file_url'] ) ) && apply_filters( 'wpcpo_cart_item_data_makeup', true, 'file' ) ) {
					$data_value_str = '<span class="box-file"><a target="_blank" href="' . esc_url( $option['file_url'] ?? self::get_cart_file_link( $option_key, $cart_item['key'] ) ) . '">' . esc_html( $option['value'] ) . '</a></span>';
				}
			}

			if ( ! empty( $option['display_price'] ) ) {
				$data_value_str .= ' <span class="wpcpo-item-data-price">(' . wc_price( $option['display_price'] ) . ')</span>';
			}

			return $data_value_str;
		}

		public function order_line_item( $item, $cart_item_key, $values ) {
			if ( isset( $values['wpcpo-options'] ) ) {
				$item->update_meta_data( '_wpcpo_options_v2', $values['wpcpo-options'] );
			}
		}

		function order_item_meta( $item_id, $item ) {
			if ( $options = $item->get_meta( '_wpcpo_options_v2' ) ) {
				$combined = [];
				$meta     = '<ul class="wpcpo-order-item-options">';

				foreach ( $options as $option_key => $option ) {
					if ( apply_filters( 'wpcpo_order_item_data_combine', false ) && in_array( $option_key, $combined ) ) {
						continue;
					}

					$data_value   = [];
					$data_value[] = self::order_item_meta_str( $option_key, $option, $item );

					if ( apply_filters( 'wpcpo_order_item_data_combine', false ) && ! empty( $option['field'] ) && empty( $option['combined'] ) ) {
						$combined[] = $option_key;

						// find another option has same field to combine
						foreach ( $options as $opt_key => $opt ) {
							if ( ! empty( $opt['field'] ) && $opt['field'] === $option['field'] && $opt_key !== $option_key && ! in_array( $opt_key, $combined ) ) {
								$combined[] = $opt_key;

								$data_value[] = self::order_item_meta_str( $opt_key, $opt, $item );
							}
						}
					}

					$separator = apply_filters( 'wpcpo_order_item_data_separator', '; ', $option_key, $option, $item );
					$meta      .= '<li><strong>' . esc_html( $option['title'] ) . ':</strong> ' . implode( $separator, $data_value ) . '</li>';
				}

				$meta .= '</ul>';

				echo wp_kses_post( apply_filters( 'wpcpo_order_item_meta', $meta, $item ) );
			}
		}

		function order_item_meta_str( $option_key, $option, $item ) {
			if ( $option['type'] === 'file' ) {
				return '<a target="_blank" href="' . esc_url( self::get_order_file_link( $option_key, $item ) ) . '">' . esc_html( $option['value'] ) . '</a> (<a target="_blank" href="' . esc_url( self::get_order_file_link( $option_key, $item, true ) ) . '">' . esc_html__( 'download', 'wpc-product-options' ) . '</a>)';
			} else {
				return esc_html( isset( $option['label'] ) && $option['label'] !== '' ? $option['label'] : $option['value'] );
			}
		}

		public function before_mini_cart_contents() {
			WC()->cart->calculate_totals();
		}

		public function before_calculate_totals( $cart_object ) {
			if ( ! defined( 'DOING_AJAX' ) && is_admin() ) {
				// This is necessary for WC 3.0+
				return;
			}

			foreach ( $cart_object->cart_contents as $cart_item_key => $cart_item ) {
				if ( empty( $cart_item['wpcpo-options'] ) || apply_filters( 'wpcpo_ignore_recalculate_price', false, $cart_item_key, $cart_item ) ) {
					continue;
				}

				// Security: never trust prices stored in the cart item, re-apply the saved configuration
				$cart_item['wpcpo-options'] = $this->sanitize_cart_options( $cart_item['wpcpo-options'], $cart_item['product_id'] ?? $cart_item['data']->get_id(), $cart_item['variation_id'] ?? 0 );

				$product_id    = $cart_item['data']->get_id();
				$ori_product   = apply_filters( 'wpcpo_cart_item_product', wc_get_product( $product_id ), $cart_item );
				$is_on_sale    = apply_filters( 'wpcpo_cart_item_is_on_sale', $ori_product->is_on_sale(), $cart_item );
				$price         = (float) apply_filters( 'wpcpo_cart_item_price', $ori_product->get_price(), $cart_item );
				$regular_price = (float) apply_filters( 'wpcpo_cart_item_regular_price', $ori_product->get_regular_price(), $cart_item );
				$quantity      = (float) apply_filters( 'wpcpo_cart_item_qty', $cart_item['quantity'], $cart_item );

				// calculate options price
				$options_price = 0; // options price

				// $price is the base used to calculate options (percentage, custom formula),
				// $base_price is the price that the cart line itself will be set to
				$base_price = $price;

				if ( isset( $cart_item['woosb_price'] ) ) {
					// Bundle (auto price): woosb_price is the total of the bundled items after discount.
					// Bundled items are separate cart lines already priced by the bundle plugin,
					// so the parent line must only carry the options price on top of its own price (0).
					$price      = (float) $cart_item['woosb_price'];
					$base_price = 0.0;
				}

				if ( ! empty( $cart_item['wooco_ids'] ) && isset( $cart_item['wooco_price'] ) && ( $cart_item['wooco_price'] !== '' ) && method_exists( $cart_item['data'], 'get_pricing' ) && ( $cart_item['data']->get_pricing() !== 'only' ) ) {
					// Composite (include/exclude): wooco_price is the composite total (base price + components after discount).
					// Component products are separate cart lines already priced by the composite plugin,
					// so the parent line must only carry its own base price (none for 'exclude') plus the options price.
					$price = (float) $cart_item['wooco_price'];

					if ( $cart_item['data']->get_pricing() === 'exclude' ) {
						$base_price = 0.0;
					}
				}

				if ( isset( $cart_item['wpcpq_price'] ) ) {
					$price      = (float) $cart_item['wpcpq_price'];
					$base_price = $price;
				}

				$total = $price * $quantity; // calculate total for 's'

				foreach ( $cart_item['wpcpo-options'] as $key => $field ) {
					$price_type = ! empty( $field['price_type'] ) ? $field['price_type'] : '';
					$price_val  = ! empty( $field['price'] ) ? $field['price'] : 0;

					switch ( $price_type ) {
						case 'flat':
							if ( str_contains( $price_val, '%' ) ) {
								$calc_price = $price * (float) $price_val / 100;
							} else {
								$calc_price = (float) $price_val;
							}

							$options_price += $calc_price / $quantity;
							$total         += $calc_price;

							$cart_item['wpcpo-options'][ $key ]['display_price'] = $calc_price;

							break;
						case 'custom':
							if ( $field['type'] === 'dimensions' ) {
								$calc_price = $this->get_custom_price_dimensions( $field['dimensions'] ?? [], $field['custom_price'], $quantity, $price, $field['value'], $total );
							} else {
								$calc_price = $this->get_custom_price( $field['custom_price'], $quantity, $price, $field['value'], $total );
							}

							$options_price += $calc_price / $quantity;
							$total         += $calc_price;

							$cart_item['wpcpo-options'][ $key ]['display_price'] = $calc_price;

							break;
						default:
							// qty
							if ( str_contains( $price_val, '%' ) ) {
								$calc_price = $price * (float) $price_val / 100;
							} else {
								$calc_price = (float) $price_val;
							}

							$options_price += $calc_price;
							$total         += $calc_price * $quantity;

							$cart_item['wpcpo-options'][ $key ]['display_price'] = $calc_price * $quantity;

							break;
					}
				}

				$cart_item['wpcpo_price'] = $options_price; // store options price only

				if ( $options_price != 0 ) {
					// Prices can never be negative
					$cart_item['data']->set_regular_price( max( 0, $regular_price + $options_price ) );
					$cart_item['data']->set_price( max( 0, $base_price + $options_price ) );

					if ( $is_on_sale ) {
						$sale_price = (float) apply_filters( 'wpcpo_cart_item_sale_price', $ori_product->get_sale_price(), $cart_item );
						$cart_item['data']->set_sale_price( max( 0, $sale_price + $options_price ) );
					}

					// WPC Composite Products pins the cart price of the composite line (e.g. 0 for the "exclude" pricing)
					// through a late 'get_price' filter, which would revert the options price set above. Re-pin the new price.
					if ( ! empty( $cart_item['wooco_ids'] ) && class_exists( 'WPCleverWooco' ) && method_exists( 'WPCleverWooco', 'set_cart_price' ) && method_exists( $cart_item['data'], 'get_pricing' ) && ( $cart_item['data']->get_pricing() !== 'only' ) ) {
						WPCleverWooco::instance()->set_cart_price( $cart_item['data'], max( 0, $base_price + $options_price ) );
					}
				}

				// save $cart_item
				WC()->cart->cart_contents[ $cart_item_key ] = $cart_item;
			}
		}

		public function cart_item_price( $price, $cart_item ) {
			if ( empty( $cart_item['wpcpo-options'] ) ) {
				return $price;
			}

			if ( ! empty( $cart_item['wpcpo_price'] ) && ( ! empty( $cart_item['wooco_price'] ) || ! empty( $cart_item['woosb_price'] ) ) ) {
				$calc_price = (float) $cart_item['wpcpo_price'];

				if ( ! empty( $cart_item['wooco_price'] ) ) {
					$calc_price += (float) $cart_item['wooco_price'];
				}

				if ( ! empty( $cart_item['woosb_price'] ) ) {
					// woosb_price is already after the bundle discount (percentage and fixed amount)
					$calc_price += (float) $cart_item['woosb_price'];
				}

				$price = wc_price( $calc_price );
			}

			return apply_filters( 'wpcpo_cart_item_price_html', $price, $cart_item );
		}

		public function cart_item_subtotal( $subtotal, $cart_item = null ) {
			if ( empty( $cart_item['wpcpo-options'] ) ) {
				return $subtotal;
			}

			if ( ! empty( $cart_item['wpcpo_price'] ) && ( ! empty( $cart_item['wooco_price'] ) || ! empty( $cart_item['woosb_price'] ) ) ) {
				$price = (float) $cart_item['wpcpo_price'];

				if ( ! empty( $cart_item['wooco_price'] ) ) {
					$price += (float) $cart_item['wooco_price'];
				}

				if ( ! empty( $cart_item['woosb_price'] ) ) {
					// woosb_price is already after the bundle discount (percentage and fixed amount)
					$price += (float) $cart_item['woosb_price'];
				}

				$subtotal = wc_price( $price * (float) $cart_item['quantity'] );

				if ( wc_tax_enabled() && WC()->cart->display_prices_including_tax() && ! wc_prices_include_tax() ) {
					$subtotal .= ' <small class="tax_label">' . WC()->countries->inc_tax_or_vat() . '</small>';
				}
			}

			return apply_filters( 'wpcpo_cart_item_subtotal_html', $subtotal, $cart_item );
		}

		public function cart_item_permalink( $permalink, $cart_item ) {
			if ( ! apply_filters( 'wpcpo_change_url', false ) || empty( $cart_item['wpcpo-url'] ) ) {
				return $permalink;
			}

			$query_args = [];
			wp_parse_str( ltrim( (string) $cart_item['wpcpo-url'], '?&' ), $query_args );

			if ( ! empty( $query_args ) && is_array( $query_args ) ) {
				$clean_args = [];

				foreach ( $query_args as $q_key => $q_val ) {
					$q_key = sanitize_key( $q_key );

					if ( str_starts_with( $q_key, 'wpcpo-' ) && is_scalar( $q_val ) ) {
						$clean_args[ $q_key ] = rawurlencode( sanitize_text_field( (string) $q_val ) );
					}
				}

				if ( ! empty( $clean_args ) ) {
					$permalink = add_query_arg( $clean_args, $permalink );
				}
			}

			return $permalink;
		}

		public function get_cart_file_link( $file_key, $cart_item_key ) {
			$args = [
				'_wpnonce'        => wp_create_nonce( 'wpcpo_cart_file' ),
				'wpcpo-key'       => str_replace( 'wpcpo-', '', $file_key ),
				'wpcpo-cart-item' => $cart_item_key,
			];

			return add_query_arg( $args, home_url() );
		}

		public function get_order_file_link( $file_key, $order_item, $download = false ) {
			$args = [
				'_wpnonce'         => wp_create_nonce( 'wpcpo_order_file' ),
				'wpcpo-key'        => str_replace( 'wpcpo-', '', $file_key ),
				'wpcpo-order-item' => $order_item->get_id(),
			];

			$order = is_callable( [ $order_item, 'get_order' ] ) ? $order_item->get_order() : false;

			if ( ! $order && is_callable( [ $order_item, 'get_order_id' ] ) ) {
				$order = wc_get_order( $order_item->get_order_id() );
			}

			if ( $order && is_callable( [ $order, 'get_order_key' ] ) ) {
				$args['order_key'] = $order->get_order_key();
			}

			if ( $download ) {
				$args['force_download'] = 1;
			}

			return add_query_arg( $args, home_url() );
		}
	}
}

return Wpcpo_Cart::instance();
