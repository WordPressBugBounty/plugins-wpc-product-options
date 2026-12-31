<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Wpcpo_Backend' ) ) {
    class Wpcpo_Backend {
        private $field = [];
        private $field_id = '';
        protected static $instance = null;
        protected static $settings = [];
        protected static $localization = [];

        public static function instance() {
            if ( is_null( self::$instance ) ) {
                self::$instance = new self();
            }

            return self::$instance;
        }

        public function __construct() {
            self::$settings     = (array) get_option( 'wpcpo_settings', [] );
            self::$localization = (array) get_option( 'wpcpo_localization', [] );

            add_action( 'init', [ $this, 'init' ] );
            add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
            add_action( 'admin_init', [ $this, 'register_settings' ] );
            add_filter( 'pre_update_option', [ $this, 'last_saved' ], 10, 2 );
            add_action( 'admin_menu', [ $this, 'admin_menu' ] );
            add_filter( 'plugin_action_links', [ $this, 'action_links' ], 10, 2 );
            add_filter( 'plugin_row_meta', [ $this, 'row_meta' ], 10, 2 );

            add_action( 'add_meta_boxes', [ $this, 'add_meta_box' ] );
            add_action( 'save_post_wpc_product_option', [ $this, 'save_product_options' ] );
            add_filter( 'manage_edit-wpc_product_option_columns', [ $this, 'custom_column' ] );
            add_action( 'manage_wpc_product_option_posts_custom_column', [ $this, 'custom_column_value' ], 10, 2 );

            // AJAX
            add_action( 'wp_ajax_wpcpo_search_term', [ $this, 'ajax_search_term' ] );
            add_action( 'wp_ajax_wpcpo_add_field', [ $this, 'ajax_add_field' ] );
            add_action( 'wp_ajax_wpcpo_add_option', [ $this, 'ajax_add_option' ] );
            add_action( 'wp_ajax_wpcpo_add_dimension', [ $this, 'ajax_add_dimension' ] );
            add_action( 'wp_ajax_wpcpo_add_condition', [ $this, 'ajax_add_condition' ] );

            // Single product
            add_filter( 'woocommerce_product_data_tabs', [ $this, 'product_data_tabs' ] );
            add_action( 'woocommerce_product_data_panels', [ $this, 'product_data_panels' ] );
            add_action( 'woocommerce_process_product_meta', [ $this, 'save_product_options' ] );

            // WPC Smart Messages
            add_filter( 'wpcsm_locations', [ $this, 'wpcsm_locations' ] );
        }

        public static function get_settings() {
            return apply_filters( 'wpcpo_get_settings', self::$settings );
        }

        public static function get_setting( $name, $default = false ) {
            if ( ! empty( self::$settings ) && isset( self::$settings[ $name ] ) ) {
                $setting = self::$settings[ $name ];
            } else {
                $setting = get_option( 'wpcpo_' . $name, $default );
            }

            return apply_filters( 'wpcpo_get_setting', $setting, $name, $default );
        }

        public static function localization( $key = '', $default = '' ) {
            $str = '';

            if ( ! empty( $key ) && ! empty( self::$localization[ $key ] ) ) {
                $str = self::$localization[ $key ];
            } elseif ( ! empty( $default ) ) {
                $str = $default;
            }

            return apply_filters( 'wpcpo_localization_' . $key, $str );
        }

        public function init() {

            $this->register_postype();
        }

        public function custom_column( $columns ) {
            return [
                    'cb'      => $columns['cb'],
                    'title'   => esc_html__( 'Title', 'wpc-product-options' ),
                    'desc'    => esc_html__( 'Description', 'wpc-product-options' ),
                    'summary' => esc_html__( 'Summary', 'wpc-product-options' ),
                    'date'    => esc_html__( 'Date', 'wpc-product-options' )
            ];
        }

        public function custom_column_value( $column, $post_id ) {
            if ( $column == 'desc' ) {
                echo wp_kses_post( get_the_excerpt( $post_id ) );
            }

            if ( $column == 'summary' ) {
                $fields     = get_post_meta( $post_id, 'wpcpo-fields', true );
                $apply_for  = (string) get_post_meta( $post_id, 'wpcpo-apply-for', true );
                $apply      = (array) get_post_meta( $post_id, 'wpcpo-apply', true );
                $priority   = get_post_meta( $post_id, 'wpcpo-priority', true );
                $priority   = ( $priority !== '' && $priority !== false ) ? absint( $priority ) : 1;
                $apply_text = in_array( $apply_for, [
                        'all',
                        'none'
                ], true ) ? $apply_for : $apply_for . ' - ' . ( ! empty( $apply ) ? implode( ', ', array_map( 'strval', $apply ) ) : '' );

                echo '<div>' . esc_html__( 'Fields', 'wpc-product-options' ) . ': ' . esc_html( ! empty( $fields ) && is_array( $fields ) ? (string) count( $fields ) : '0' ) . '</div>';
                echo '<div>' . esc_html__( 'Apply', 'wpc-product-options' ) . ': ' . esc_html( $apply_text ) . '</div>';
                echo '<div>' . esc_html__( 'Priority', 'wpc-product-options' ) . ': ' . esc_html( $priority ) . '</div>';
            }
        }

        public function product_data_tabs( $tabs ) {
            $tabs['wpcpo'] = [
                    'label'  => esc_html__( 'Product Options', 'wpc-product-options' ),
                    'target' => 'wpcpo_settings'
            ];

            return $tabs;
        }

        public function product_data_panels() {
            include_once WPCPO_DIR . 'includes/templates/panel.php';
        }

        public function add_meta_box() {
            add_meta_box( 'wpcpo_configuration', esc_html__( 'Configuration', 'wpc-product-options' ), [
                    $this,
                    'configuration_meta'
            ], 'wpc_product_option', 'advanced', 'low' );

            add_meta_box( 'wpcpo_fields', esc_html__( 'Fields', 'wpc-product-options' ), [
                    $this,
                    'fields_meta'
            ], 'wpc_product_option', 'advanced', 'low' );
        }

        public function save_product_options( $post_id ) {
            if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
                return;
            }

            if ( ! isset( $_POST['wpcpo_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['wpcpo_meta_nonce'] ) ), 'wpcpo_save_meta' ) ) {
                return;
            }

            if ( ! current_user_can( 'edit_post', $post_id ) || ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) ) {
                return;
            }

            if ( isset( $_POST['wpcpo-fields'] ) && is_array( $_POST['wpcpo-fields'] ) ) {
                $raw_fields = map_deep( wp_unslash( $_POST['wpcpo-fields'] ), 'wp_kses_post' );
                update_post_meta( $post_id, 'wpcpo-fields', self::sanitize_array( $this->validate( $raw_fields ) ) );
            }

            if ( isset( $_POST['wpcpo-apply-for'] ) ) {
                update_post_meta( $post_id, 'wpcpo-apply-for', sanitize_text_field( wp_unslash( $_POST['wpcpo-apply-for'] ) ) );
            }

            if ( isset( $_POST['wpcpo-apply'] ) ) {
                $raw_apply = map_deep( wp_unslash( $_POST['wpcpo-apply'] ), 'sanitize_text_field' );
                update_post_meta( $post_id, 'wpcpo-apply', self::sanitize_array( $raw_apply ) );
            }

            if ( isset( $_POST['wpcpo-display'] ) ) {
                update_post_meta( $post_id, 'wpcpo-display', sanitize_text_field( wp_unslash( $_POST['wpcpo-display'] ) ) );
            }

            // Save priority (1-100, default 1)
            if ( isset( $_POST['wpcpo-priority'] ) ) {
                $priority = absint( wp_unslash( $_POST['wpcpo-priority'] ) );
                $priority = max( 1, min( 100, $priority ) );
                update_post_meta( $post_id, 'wpcpo-priority', $priority );
            }
        }

        public function sanitize_array( $arr ) {
            $clean = [];

            foreach ( (array) $arr as $k => $v ) {
                $clean_k = is_string( $k ) ? sanitize_text_field( $k ) : $k;

                if ( is_array( $v ) ) {
                    $clean[ $clean_k ] = self::sanitize_array( $v );
                } else {
                    $clean[ $clean_k ] = sanitize_post_field( 'post_content', $v, 0, 'db' );
                }
            }

            return $clean;
        }

        private function validate( $fields ) {
            if ( ! is_array( $fields ) ) {
                return [];
            }

            foreach ( $fields as $key => $field ) {
                if ( ! is_array( $field ) ) {
                    unset( $fields[ $key ] );
                    continue;
                }

                if ( isset( $field['type'] ) ) {
                    $field['type'] = sanitize_key( $field['type'] );
                }

                if ( isset( $field['custom_price'] ) ) {
                    $field['custom_price'] = preg_replace( '/[^0-9\+\-\*\/\(\)\.vdpqlws]/', '', $field['custom_price'] );
                } elseif ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
                    foreach ( $field['options'] as $k => $option ) {
                        if ( isset( $option['custom_price'] ) ) {
                            $option['custom_price'] = preg_replace( '/[^0-9\+\-\*\/\(\)\.vdpqlws]/', '', $option['custom_price'] );
                            $field['options'][ $k ] = $option;
                        }
                    }
                }

                $fields[ $key ] = $field;
            }

            return $fields;
        }

        public function configuration_meta() {
            include_once WPCPO_DIR . 'includes/templates/configuration.php';
        }

        public function fields_meta() {
            $fields = get_post_meta( get_the_ID(), 'wpcpo-fields', true );
            $fields = ( is_array( $fields ) ) ? $fields : [];
            include_once WPCPO_DIR . 'includes/templates/fields.php';
        }

        public function enqueue_scripts() {
            $screen = get_current_screen();

            if ( ! $screen || ( ( 'wpc_product_option' !== $screen->id ) && ( 'product' !== $screen->id ) ) ) {
                return;
            }

            wp_enqueue_media();
            wp_enqueue_style( 'wp-color-picker' );
            wp_enqueue_style( 'hint', WPCPO_URI . 'assets/css/hint.css', [], WPCPO_VERSION );

            // wpcdpk
            wp_enqueue_style( 'wpcdpk', WPCPO_URI . 'assets/libs/wpcdpk/css/datepicker.css', [], WPCPO_VERSION );
            wp_enqueue_script( 'wpcdpk', WPCPO_URI . 'assets/libs/wpcdpk/js/datepicker.js', [ 'jquery' ], WPCPO_VERSION, true );

            wp_enqueue_style( 'wpcpo-backend', WPCPO_URI . 'assets/css/backend.css', [ 'woocommerce_admin_styles' ], WPCPO_VERSION );
            wp_enqueue_script( 'wpcpo-backend', WPCPO_URI . 'assets/js/backend.js', [
                    'jquery',
                    'wc-enhanced-select',
                    'jquery-ui-sortable',
                    'wp-color-picker',
                    'selectWoo',
            ], WPCPO_VERSION, true );
            wp_localize_script( 'wpcpo-backend', 'wpcpo_vars', apply_filters( 'wpcpo_vars', [
                    'nonce' => wp_create_nonce( 'wpcpo-security' ),
            ] ) );
        }

        function register_settings() {
            // settings
            register_setting( 'wpcpo_settings', 'wpcpo_settings', [
                    'type'              => 'array',
                    'sanitize_callback' => [ $this, 'sanitize_array' ],
            ] );

            // localization
            register_setting( 'wpcpo_localization', 'wpcpo_localization', [
                    'type'              => 'array',
                    'sanitize_callback' => [ $this, 'sanitize_array' ],
            ] );
        }

        function last_saved( $value, $option ) {
            if ( $option == 'wpcpo_settings' || $option == 'wpcpo_localization' ) {
                $value['_last_saved']    = current_time( 'timestamp' );
                $value['_last_saved_by'] = get_current_user_id();
            }

            return $value;
        }

        function admin_menu() {
            add_submenu_page( 'wpclever', esc_html__( 'WPC Product Options', 'wpc-product-options' ), esc_html__( 'Product Options', 'wpc-product-options' ), 'manage_options', 'wpclever-wpcpo', [
                    $this,
                    'admin_menu_content'
            ] );
        }

        function admin_menu_content() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin tab navigation parameter.
            $active_tab = sanitize_key( wp_unslash( $_GET['tab'] ?? 'settings' ) );
            ?>
            <div class="wpclever_settings_page wrap">
                <div class="wpclever_settings_page_header">
                    <a class="wpclever_settings_page_header_logo" href="https://wpclever.net/"
                       target="_blank" title="Visit wpclever.net"></a>
                    <div class="wpclever_settings_page_header_text">
                        <div class="wpclever_settings_page_title"><?php echo esc_html__( 'WPC Product Options', 'wpc-product-options' ) . ' ' . esc_html( WPCPO_VERSION ) . ' ' . ( defined( 'WPCPO_PREMIUM' ) ? '<span class="premium" style="display: none">' . esc_html__( 'Premium', 'wpc-product-options' ) . '</span>' : '' ); ?></div>
                        <div class="wpclever_settings_page_desc about-text">
                            <p>
                                <?php printf( /* translators: stars */ esc_html__( 'Thank you for using our plugin! If you are satisfied, please reward it a full five-star %s rating.', 'wpc-product-options' ), '<span style="color:#ffb900">&#9733;&#9733;&#9733;&#9733;&#9733;</span>' ); ?>
                                <br/>
                                <a href="<?php echo esc_url( WPCPO_REVIEWS ); ?>"
                                   target="_blank"><?php esc_html_e( 'Reviews', 'wpc-product-options' ); ?></a> |
                                <a href="<?php echo esc_url( WPCPO_CHANGELOG ); ?>"
                                   target="_blank"><?php esc_html_e( 'Changelog', 'wpc-product-options' ); ?></a> |
                                <a href="<?php echo esc_url( WPCPO_DISCUSSION ); ?>"
                                   target="_blank"><?php esc_html_e( 'Discussion', 'wpc-product-options' ); ?></a>
                            </p>
                        </div>
                    </div>
                </div>
                <h2></h2>
                <?php if ( isset( $_GET['settings-updated'] ) && sanitize_text_field( wp_unslash( $_GET['settings-updated'] ?? '' ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
                    <div class="notice notice-success is-dismissible">
                        <p><?php esc_html_e( 'Settings updated.', 'wpc-product-options' ); ?></p>
                    </div>
                <?php } ?>
                <div class="wpclever_settings_page_nav">
                    <h2 class="nav-tab-wrapper">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-wpcpo&tab=settings' ) ); ?>"
                           class="<?php echo esc_attr( $active_tab === 'settings' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                            <?php esc_html_e( 'Settings', 'wpc-product-options' ); ?>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-wpcpo&tab=localization' ) ); ?>"
                           class="<?php echo esc_attr( $active_tab === 'localization' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                            <?php esc_html_e( 'Localization', 'wpc-product-options' ); ?>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=wpc_product_option' ) ); ?>"
                           class="nav-tab">
                            <?php esc_html_e( 'Product Options', 'wpc-product-options' ); ?>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-wpcpo&tab=premium' ) ); ?>"
                           class="<?php echo esc_attr( $active_tab === 'premium' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>"
                           style="color: #c9356e">
                            <?php esc_html_e( 'Premium Version', 'wpc-product-options' ); ?>
                        </a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpclever-kit' ) ); ?>" class="nav-tab">
                            <?php esc_html_e( 'Essential Kit', 'wpc-product-options' ); ?>
                        </a>
                    </h2>
                </div>
                <div class="wpclever_settings_page_content">
                    <?php if ( $active_tab === 'settings' ) {
                        $position        = self::get_setting( 'position', 'above_atc' );
                        $tooltip_library = self::get_setting( 'tooltip_library', 'none' );
                        $summary_free    = self::get_setting( 'summary_free', 'no' );
                        $summary_clear   = self::get_setting( 'summary_clear', 'no' );
                        $change_url      = self::get_setting( 'change_url', 'no' );
                        ?>
                        <form method="post" action="options.php">
                            <table class="form-table wpcpo-table">
                                <tr class="heading">
                                    <th colspan="2">
                                        <?php esc_html_e( 'General', 'wpc-product-options' ); ?>
                                    </th>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Position', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <select name="wpcpo_settings[position]">
                                            <option value="above_atc" <?php selected( $position, 'above_atc' ); ?>><?php esc_html_e( 'Above the add to cart button', 'wpc-product-options' ); ?></option>
                                            <option value="below_atc" <?php selected( $position, 'below_atc' ); ?>><?php esc_html_e( 'Under the add to cart button', 'wpc-product-options' ); ?></option>
                                            <option value="none" <?php selected( $position, 'none' ); ?>><?php esc_html_e( 'None (Hide it)', 'wpc-product-options' ); ?></option>
                                        </select>
                                        <span class="description"><?php esc_html_e( 'Choose the position to show product options on a single product page. You can also place the shortcode [wpcpo] inside the add-to-cart form.', 'wpc-product-options' ); ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Tooltip library', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label> <select name="wpcpo_settings[tooltip_library]">
                                                <option value="hint" <?php selected( $tooltip_library, 'hint' ); ?>><?php esc_html_e( 'Hint.css', 'wpc-product-options' ); ?></option>
                                                <option value="tippy" <?php selected( $tooltip_library, 'tippy' ); ?>><?php esc_html_e( 'Tippy.js', 'wpc-product-options' ); ?></option>
                                                <option value="none" <?php selected( $tooltip_library, 'none' ); ?>><?php esc_html_e( 'None (Disable)', 'wpc-product-options' ); ?></option>
                                            </select> </label>
                                        <span class="description">Read more about <a
                                                    href="https://kushagra.dev/lab/hint/" target="_blank">Hint.css</a> and <a
                                                    href="https://atomiks.github.io/tippyjs/v6/getting-started/"
                                                    target="_blank">Tippy.js</a>. Use Tippy.js if you want to display the image in the tooltip.</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Summary of free options', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <select name="wpcpo_settings[summary_free]">
                                            <option value="no" <?php selected( $summary_free, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-product-options' ); ?></option>
                                            <option value="yes" <?php selected( $summary_free, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-product-options' ); ?></option>
                                        </select>
                                        <span class="description"><?php esc_html_e( 'Display free options on the summary.', 'wpc-product-options' ); ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( '"Clear all" button', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <select name="wpcpo_settings[summary_clear]">
                                            <option value="no" <?php selected( $summary_clear, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-product-options' ); ?></option>
                                            <option value="yes" <?php selected( $summary_clear, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-product-options' ); ?></option>
                                        </select>
                                        <span class="description"><?php esc_html_e( 'Display the "Clear all" button to clear all selected options.', 'wpc-product-options' ); ?></span>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Change URL (Beta)', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <select name="wpcpo_settings[change_url]">
                                            <option value="no" <?php selected( $change_url, 'no' ); ?>><?php esc_html_e( 'No', 'wpc-product-options' ); ?></option>
                                            <option value="yes" <?php selected( $change_url, 'yes' ); ?>><?php esc_html_e( 'Yes', 'wpc-product-options' ); ?></option>
                                        </select>
                                        <span class="description"><?php esc_html_e( 'Change the product URL based on selected options.', 'wpc-product-options' ); ?></span>
                                    </td>
                                </tr>
                                <tr class="submit">
                                    <th colspan="2">
                                        <div class="wpclever_submit">
                                            <?php
                                            settings_fields( 'wpcpo_settings' );
                                            submit_button( '', 'primary', 'submit', false );

                                            if ( function_exists( 'wpc_last_saved' ) ) {
                                                wpc_last_saved( self::get_settings() );
                                            }
                                            ?>
                                        </div>
                                    </th>
                                </tr>
                            </table>
                        </form>
                    <?php } elseif ( $active_tab === 'localization' ) { ?>
                        <form method="post" action="options.php">
                            <table class="form-table">
                                <tr class="heading">
                                    <th scope="row"><?php esc_html_e( 'Localization', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <?php esc_html_e( 'Leave blank to use the default text and its equivalent translation in multiple languages.', 'wpc-product-options' ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Subtotal', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="text" class="regular-text" name="wpcpo_localization[subtotal]"
                                                   value="<?php echo esc_attr( self::localization( 'subtotal' ) ); ?>"
                                                   placeholder="<?php esc_attr_e( 'Subtotal:', 'wpc-product-options' ); ?>"/>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Free', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="text" class="regular-text" name="wpcpo_localization[free]"
                                                   value="<?php echo esc_attr( self::localization( 'free' ) ); ?>"
                                                   placeholder="<?php esc_attr_e( 'Free', 'wpc-product-options' ); ?>"/>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Characters remaining', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="text" class="regular-text"
                                                   name="wpcpo_localization[characters_remaining]"
                                                   value="<?php echo esc_attr( self::localization( 'characters_remaining' ) ); ?>"
                                                   placeholder="<?php esc_attr_e( 'characters remaining', 'wpc-product-options' ); ?>"/>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Select an option...', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="text" class="regular-text"
                                                   name="wpcpo_localization[select_an_option]"
                                                   value="<?php echo esc_attr( self::localization( 'select_an_option' ) ); ?>"
                                                   placeholder="<?php esc_attr_e( 'Select an option...', 'wpc-product-options' ); ?>"/>
                                        </label>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e( 'Clear all', 'wpc-product-options' ); ?></th>
                                    <td>
                                        <label>
                                            <input type="text" class="regular-text" name="wpcpo_localization[clear]"
                                                   value="<?php echo esc_attr( self::localization( 'clear' ) ); ?>"
                                                   placeholder="<?php esc_attr_e( 'Clear all options', 'wpc-product-options' ); ?>"/>
                                        </label>
                                    </td>
                                </tr>
                                <tr class="submit">
                                    <th colspan="2">
                                        <div class="wpclever_submit">
                                            <?php
                                            settings_fields( 'wpcpo_localization' );
                                            submit_button( '', 'primary', 'submit', false );

                                            if ( function_exists( 'wpc_last_saved' ) ) {
                                                wpc_last_saved( get_option( 'wpcpo_localization', [] ) );
                                            }
                                            ?>
                                        </div>
                                    </th>
                                </tr>
                            </table>
                        </form>
                    <?php } elseif ( $active_tab === 'premium' ) { ?>
                        <div class="wpclever_settings_page_content_text">
                            <p>Get the Premium Version just $29!
                                <a href="https://wpclever.net/downloads/product-options/?utm_source=pro&utm_medium=wpcpo&utm_campaign=wporg"
                                   target="_blank">https://wpclever.net/downloads/product-options/</a>
                            </p>
                            <p><strong>Extra features for Premium Version:</strong></p>
                            <ul style="margin-bottom: 0">
                                <li>- Define your own price formula.</li>
                                <li>- Use conditional logic to show/hide an option.</li>
                                <li>- Get the lifetime update & premium support.</li>
                            </ul>
                        </div>
                    <?php } ?>
                </div><!-- /.wpclever_settings_page_content -->
                <div class="wpclever_settings_page_suggestion">
                    <div class="wpclever_settings_page_suggestion_label">
                        <span class="dashicons dashicons-yes-alt"></span> Suggestion
                    </div>
                    <div class="wpclever_settings_page_suggestion_content">
                        <div>
                            To display custom engaging real-time messages on any wished positions, please install
                            <a href="https://wordpress.org/plugins/wpc-smart-messages/" target="_blank">WPC Smart
                                Messages</a> plugin. It's free!
                        </div>
                        <div>
                            Wanna save your precious time working on variations? Try our brand-new free plugin
                            <a href="https://wordpress.org/plugins/wpc-variation-bulk-editor/" target="_blank">WPC
                                Variation Bulk Editor</a> and
                            <a href="https://wordpress.org/plugins/wpc-variation-duplicator/" target="_blank">WPC
                                Variation Duplicator</a>.
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }

        function action_links( $links, $file ) {
            static $plugin;

            if ( ! isset( $plugin ) ) {
                $plugin = plugin_basename( WPCPO_FILE );
            }

            if ( $plugin === $file ) {
                $settings             = '<a href="' . esc_url( admin_url( 'admin.php?page=wpclever-wpcpo&tab=settings' ) ) . '">' . esc_html__( 'Settings', 'wpc-product-options' ) . '</a>';
                $options              = '<a href="' . esc_url( admin_url( 'edit.php?post_type=wpc_product_option' ) ) . '">' . esc_html__( 'Product Options', 'wpc-product-options' ) . '</a>';
                $links['wpc-premium'] = '<a href="' . esc_url( admin_url( 'admin.php?page=wpclever-wpcpo&tab=premium' ) ) . '" style="color: #c9356e">' . esc_html__( 'Premium Version', 'wpc-product-options' ) . '</a>';
                array_unshift( $links, $settings, $options );
            }

            return (array) $links;
        }

        function row_meta( $links, $file ) {
            static $plugin;

            if ( ! isset( $plugin ) ) {
                $plugin = plugin_basename( WPCPO_FILE );
            }

            if ( $plugin === $file ) {
                $row_meta = [
                        'support' => '<a href="' . esc_url( WPCPO_DISCUSSION ) . '" target="_blank">' . esc_html__( 'Community support', 'wpc-product-options' ) . '</a>',
                ];

                return array_merge( $links, $row_meta );
            }

            return (array) $links;
        }

        function ajax_search_term() {
            check_ajax_referer( 'wpcpo-security', 'nonce' );

            if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
                wp_send_json_error( esc_html__( 'Permissions check failed!', 'wpc-product-options' ), 403 );
            }

            $return = [];

            $args = [
                    'taxonomy'   => sanitize_text_field( wp_unslash( $_REQUEST['taxonomy'] ?? '' ) ),
                    'orderby'    => 'id',
                    'order'      => 'ASC',
                    'hide_empty' => false,
                    'fields'     => 'all',
                    'name__like' => sanitize_text_field( wp_unslash( $_REQUEST['q'] ?? '' ) ),
            ];

            // Only allow taxonomies attached to products
            if ( empty( $args['taxonomy'] ) || ! is_object_in_taxonomy( 'product', $args['taxonomy'] ) ) {
                wp_send_json( [] );
            }

            $terms = get_terms( $args );

            if ( is_array( $terms ) && count( $terms ) ) {
                foreach ( $terms as $term ) {
                    $return[] = [ $term->slug, $term->name ];
                }
            }

            wp_send_json( $return );
        }

        private function get_field( $type, $key = '', $data = [], $active = false ) {
            $type          = sanitize_key( $type );
            $this->field   = $data;
            $text_fields   = [ 'number', 'text', 'password', 'hidden', 'textarea', 'email' ];
            $select_fields = [
                    'radio',
                    'image-radio',
                    'color-radio',
                    'checkbox',
                    'image-checkbox',
                    'color-checkbox',
                    'select'
            ];

            if ( in_array( $type, $text_fields, true ) ) {
                $file_type = WPCPO_DIR . 'includes/templates/fields/text.php';
            } elseif ( in_array( $type, $select_fields, true ) ) {
                $file_type = WPCPO_DIR . 'includes/templates/fields/select.php';
            } else {
                $file_type = WPCPO_DIR . 'includes/templates/fields/' . $type . '.php';
            }

            $file_display   = WPCPO_DIR . 'includes/templates/display.php';
            $file_field     = WPCPO_DIR . 'includes/templates/field.php';
            $this->field_id = $field_id = ! empty( $key ) ? sanitize_key( $key ) : self::generate_key();

            if ( ! empty( $type ) && file_exists( $file_type ) ) {
                include $file_field;
            }
        }

        private function get_options( $type = null ) {
            $options = $this->get_field_value( 'options', [] );
            include WPCPO_DIR . 'includes/templates/fields/options.php';
        }

        private function get_option( $option = [], $type = null ) {
            $option_id = self::generate_key();
            include WPCPO_DIR . 'includes/templates/fields/option.php';
        }

        private function get_dimension( $dimension = [] ) {
            $dimension_id = self::generate_key();
            include WPCPO_DIR . 'includes/templates/fields/dimension.php';
        }

        private function get_conditions() {
            $conditions = $this->get_field_value( 'logic_conditions', [] );
            include WPCPO_DIR . 'includes/templates/fields/conditions.php';
        }

        private function get_condition( $condition = [] ) {
            $condition_id = self::generate_key();
            include WPCPO_DIR . 'includes/templates/fields/condition.php';
        }

        private function get_field_value( $key, $default = '' ) {
            if ( isset( $this->field[ $key ] ) ) {
                return $this->field[ $key ];
            }

            return $default;
        }

        private function get_option_value( $option, $key, $default = '' ) {
            if ( isset( $option[ $key ] ) ) {
                return $option[ $key ];
            }

            return $default;
        }

        public function ajax_add_field() {
            check_ajax_referer( 'wpcpo-security', 'nonce' );

            if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
                wp_die( -1, 403 );
            }

            $type = sanitize_key( wp_unslash( $_POST['type'] ?? 'text' ) );
            $this->get_field( $type, '', [], true );
            wp_die();
        }

        public function ajax_add_option() {
            check_ajax_referer( 'wpcpo-security', 'nonce' );

            if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
                wp_die( -1, 403 );
            }

            $this->field_id = sanitize_key( wp_unslash( $_POST['field_id'] ?? '' ) );
            $type           = sanitize_key( wp_unslash( $_POST['type'] ?? '' ) );
            $this->get_option( [], $type );
            wp_die();
        }

        public function ajax_add_dimension() {
            check_ajax_referer( 'wpcpo-security', 'nonce' );

            if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
                wp_die( -1, 403 );
            }

            $this->field_id = sanitize_key( wp_unslash( $_POST['field_id'] ?? '' ) );
            $this->get_dimension( [] );
            wp_die();
        }

        public function ajax_add_condition() {
            check_ajax_referer( 'wpcpo-security', 'nonce' );

            if ( ! current_user_can( 'edit_products' ) && ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
                wp_die( -1, 403 );
            }

            $this->field_id = sanitize_key( wp_unslash( $_POST['field_id'] ?? '' ) );
            $this->get_condition( [] );
            wp_die();
        }

        public function register_postype() {
            $labels = [
                    'name'          => _x( 'Product Options', 'Post Type General Name', 'wpc-product-options' ),
                    'singular_name' => _x( 'Product Option', 'Post Type Singular Name', 'wpc-product-options' ),
                    'add_new_item'  => esc_html__( 'Add New Product Option', 'wpc-product-options' ),
                    'add_new'       => esc_html__( 'Add New', 'wpc-product-options' ),
                    'edit_item'     => esc_html__( 'Edit Product Option', 'wpc-product-options' ),
                    'update_item'   => esc_html__( 'Update Product Option', 'wpc-product-options' ),
                    'search_items'  => esc_html__( 'Search Product Option', 'wpc-product-options' ),
            ];

            $args = [
                    'label'               => esc_html__( 'Product Option', 'wpc-product-options' ),
                    'labels'              => $labels,
                    'supports'            => [ 'title', 'excerpt' ],
                    'hierarchical'        => false,
                    'public'              => false,
                    'show_ui'             => true,
                    'show_in_menu'        => true,
                    'show_in_nav_menus'   => true,
                    'show_in_admin_bar'   => true,
                    'menu_position'       => 28,
                    'menu_icon'           => 'dashicons-feedback',
                    'can_export'          => true,
                    'has_archive'         => false,
                    'exclude_from_search' => true,
                    'publicly_queryable'  => false,
                    // Only users who can manage WooCommerce products (shop managers, administrators) can manage option sets
                    'capability_type'     => 'product',
                    'map_meta_cap'        => true,
                    'show_in_rest'        => false,
            ];

            register_post_type( 'wpc_product_option', $args );
        }

        public static function generate_key() {
            $key         = '';
            $key_str     = apply_filters( 'wpcpo_key_characters', 'abcdefghijklmnopqrstuvwxyz0123456789' );
            $key_str_len = strlen( $key_str );

            for ( $i = 0; $i < apply_filters( 'wpcpo_key_length', 4 ); $i ++ ) {
                $key .= $key_str[ random_int( 0, $key_str_len - 1 ) ];
            }

            if ( is_numeric( $key ) ) {
                $key = self::generate_key();
            }

            return apply_filters( 'wpcpo_generate_key', 'wpcpo-' . $key );
        }

        public static function upload_filetypes( $types = null ) {
            $filetypes = '';

            if ( ! empty( $types ) ) {
                if ( is_array( $types ) ) {
                    $filetypes = implode( ', ', array_map( 'Wpcpo_Backend::filetype_exts', $types ) );
                } elseif ( is_string( $types ) ) {
                    $types_arr = array_unique( explode( ',', $types ) );
                    $filetypes = implode( ', ', array_map( 'Wpcpo_Backend::filetype_exts', $types_arr ) );
                }
            } else {
                $misc_exts        = [
                    // Images.
                        'jpg',
                        'jpeg',
                        'png',
                        'gif',
                        'webp',
                    // Video.
                        'mov',
                        'avi',
                        'mpg',
                        '3gp',
                        '3g2',
                    // "audio".
                        'midi',
                        'mid',
                    // Miscellaneous.
                        'pdf',
                        'doc',
                        'ppt',
                        'odt',
                        'pptx',
                        'docx',
                        'pps',
                        'ppsx',
                        'xls',
                        'xlsx',
                        'key',
                ];
                $audio_exts       = wp_get_audio_extensions();
                $video_exts       = wp_get_video_extensions();
                $upload_filetypes = array_unique( array_merge( $misc_exts, $audio_exts, $video_exts ) );
                $filetypes        = implode( ', ', array_map( 'Wpcpo_Backend::filetype_exts', $upload_filetypes ) );
            }

            return apply_filters( 'wpcpo_upload_filetypes', $filetypes );
        }

        public static function filetype_exts( $filetype ) {
            return '.' . trim( strtolower( str_replace( '.', '', str_replace( ',', '', $filetype ) ) ) );
        }

        function wpcsm_locations( $locations ) {
            $locations['WPC Product Options'] = [
                    'wpcpo_wrap_before'    => esc_html__( 'Before wrapper', 'wpc-product-options' ),
                    'wpcpo_wrap_after'     => esc_html__( 'After wrapper', 'wpc-product-options' ),
                    'wpcpo_options_before' => esc_html__( 'Before options', 'wpc-product-options' ),
                    'wpcpo_options_after'  => esc_html__( 'After options', 'wpc-product-options' ),
            ];

            return $locations;
        }

        public static function write_log( $log ) {
            if ( true === WP_DEBUG ) {
                if ( is_array( $log ) || is_object( $log ) ) {
                    error_log( print_r( $log, true ) );
                } else {
                    error_log( $log );
                }
            }
        }
    }
}

return Wpcpo_Backend::instance();
