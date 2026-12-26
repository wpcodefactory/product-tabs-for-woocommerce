<?php
/**
 * Product Tabs for WooCommerce - Settings
 *
 * @version 1.7.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Product_Tabs\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Settings_Product_Tabs' ) ) :

	/**
	 * Alg_WC_Settings_Product_Tabs class.
	 *
	 * @version 1.7.0
	 * @since   1.0.0
	 */
	class Alg_WC_Settings_Product_Tabs extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 *
		 * @todo (desc) Better descriptions for all settings section (check plugin homepage).
		 */
		public function __construct() {
			$this->id    = 'alg_product_tabs';
			$this->label = __( 'Product Tabs', 'product-tabs-for-woocommerce' );
			parent::__construct();

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-general.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-standard.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-global.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-local.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-settings-variations.php';

			// Style.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );

			// Header.
			add_action( 'all_admin_notices', array( $this, 'output_header' ), 0 );

			// Output.
			add_action( 'woocommerce_admin_field_alg_wc_pt_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pt_card_end', array( $this, 'output_card_end' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pt_pro_card', array( $this, 'output_pro_card' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pt_editor', array( $this, 'output_editor' ) );
			add_action( 'woocommerce_admin_field_alg_wc_pt_type', array( $this, 'output_type' ) );
			add_filter( 'woocommerce_admin_settings_sanitize_option', array( $this, 'sanitize_type' ), 10, 3 );

			/**
			 * Runs after the settings sections are loaded.
			 *
			 * @since 2.0.0
			 */
			do_action( 'alg_wc_product_tabs_settings_loaded' );
		}

		/**
		 * Is it the plugin's settings tab?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return bool
		 */
		public function is_plugin_tab() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended
			return (
				isset( $_GET['page'], $_GET['tab'] ) &&
				'wc-settings' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) &&
				$this->id === sanitize_text_field( wp_unslash( $_GET['tab'] ) )
			);
			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Enqueue admin scripts.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $hook The current admin page hook.
		 */
		public function enqueue_admin_scripts( $hook ) {
			if ( 'woocommerce_page_wc-settings' !== $hook || ! $this->is_plugin_tab() ) {
				return;
			}

			// Styles.
			wp_enqueue_style(
				'alg-wc-product-tabs-admin',
				alg_wc_product_tabs()->plugin_url() . '/assets/css/alg-wc-product-tabs-admin.css',
				array(),
				alg_wc_product_tabs()->version . '.' . filemtime( alg_wc_product_tabs()->plugin_path() . '/assets/css/alg-wc-product-tabs-admin.css' ) // Caches must not serve an older file.
			);

			// Tab fields.
			Alg_WC_Product_Tabs_FAQ::enqueue_editor();

			// Scripts.
			wp_register_script(
				'alg-wc-product-tabs-admin',
				false,
				array( 'jquery' ),
				alg_wc_product_tabs()->version,
				true
			);

			wp_enqueue_script( 'alg-wc-product-tabs-admin' );

			wp_add_inline_script(
				'alg-wc-product-tabs-admin',
				"jQuery( document ).ready( function () {
					jQuery( '.alg-wc-pt-header nav' ).each( function () {
						var current = this.querySelector( '.current' );
						if ( current && this.scrollWidth > this.clientWidth ) {
							var a = this.getBoundingClientRect(), b = current.getBoundingClientRect();
							this.scrollLeft += b.left + b.width / 2 - a.left - a.width / 2;
						}
					} );
				} );
				jQuery( document ).on( 'tinymce-editor-init', function ( event, editor ) {
					editor.on( 'change input', function () {
						jQuery( '#' + editor.id ).trigger( 'change' );
					} );
				} );"
			);
		}

		/**
		 * Output the bar at the top of the settings: logo, name, version, links and sections.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function output_header() {
			if ( ! $this->is_plugin_tab() ) {
				return;
			}
			global $current_section;

			$this->remove_library_title();

			$sections = $this->get_sections();
			$has_tabs = ( count( $sections ) > 1 );
			?>
			<?php // The second class is for the scroll script of the WPFactory admin menu library. ?>
			<div class="alg-wc-pt-header wpfam-woocommerce-layout__header<?php echo ( $has_tabs ? ' has-tabs' : '' ); ?>">
				<div class="alg-wc-pt-header__top">
					<img src="<?php echo esc_url( alg_wc_product_tabs()->plugin_url() . '/assets/images/icon.svg' ); ?>" alt="" width="40" height="40">
					<div class="alg-wc-pt-header__name">
						<h1><?php esc_html_e( 'Additional Custom Product Tabs for WooCommerce', 'product-tabs-for-woocommerce' ); ?></h1>
						<span>
							<?php
							/* Translators: %s: Version number. */
							echo esc_html( sprintf( __( 'Version %s', 'product-tabs-for-woocommerce' ), alg_wc_product_tabs()->version ) );
							?>
						</span>
					</div>
					<div class="alg-wc-pt-header__links">
						<?php
						if ( Alg_WC_Product_Tabs_AI::lib() && Alg_WC_Product_Tabs_AI::lib()->is_connected() && current_user_can( 'manage_options' ) ) {
							echo wp_kses_post( Alg_WC_Product_Tabs_AI::lib()->pill( Alg_WC_Product_Tabs_AI::PRODUCT ) );
						}
						?>
						<a href="https://wpfactory.com/docs/additional-custom-tabs-for-products/" target="_blank"><?php esc_html_e( 'Documentation', 'product-tabs-for-woocommerce' ); ?></a>
						<a href="https://wpfactory.com/contact-us/" target="_blank"><?php esc_html_e( 'Support', 'product-tabs-for-woocommerce' ); ?></a>
					</div>
				</div>
				<?php if ( $has_tabs ) : ?>
					<nav class="alg-wc-pt-header__tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'product-tabs-for-woocommerce' ); ?>">
						<?php foreach ( $sections as $id => $label ) : ?>
							<a href="<?php echo esc_url( $this->get_section_url( $id ) ); ?>"<?php echo ( (string) $id === (string) $current_section ? ' class="current" aria-current="page"' : '' ); ?>><?php echo esc_html( $label ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Get URL of a settings section.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $id Section ID.
		 *
		 * @return string
		 */
		public function get_section_url( $id ) {
			return admin_url( 'admin.php?page=wc-settings&tab=' . $this->id . '&section=' . sanitize_title( $id ) );
		}

		/**
		 * Remove the logo and title that the WPFactory admin menu library prints. For the plugin's settings tab only.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function remove_library_title() {
			global $wp_filter;
			if ( empty( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					$function = $callback['function'];
					if (
						is_array( $function ) &&
						is_a( $function[0], 'WPFactory\\WPFactory_Admin_Menu\\WC_Settings_Menu_Item_Swapper' ) &&
						'add_page_title' === $function[1]
					) {
						remove_action( 'all_admin_notices', $function, $priority );
					}
				}
			}
		}

		/**
		 * Output sections.
		 *
		 * The sections are tabs in the header.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @see Alg_WC_Settings_Product_Tabs::output_header()
		 */
		public function output_sections() {}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function output() {
			global $current_section;

			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if (
					'textarea' === $field['type'] && ! empty( $field['alg_wc_pt_editor'] ) &&
					'yes' === get_option( 'alg_custom_product_tabs_global_wp_editor_enabled', alg_wc_product_tabs()->core->get_new_store_default() )
				) {
					// It is only shown as an editor. It is saved as a textarea.
					$field['type'] = 'alg_wc_pt_editor';
				}
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_pt_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'alg_wc_pt_card_end' );
				}
			}

			// Pro version.
			$pro_box = apply_filters( 'alg_wc_product_tabs_settings', $this->get_pro_box_html() );
			if ( '' !== $pro_box ) {
				$fields = $this->add_pro_cards( $fields, (string) $current_section );
			}

			echo '<div class="alg-wc-pt' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">';
			echo wp_kses_post( $pro_box );
			echo '<div class="alg-wc-pt-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function output_card_start() {
			echo '<div class="alg-wc-pt-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get URL of the Pro version.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return string
		 */
		public function get_pro_url() {
			return 'https://wpfactory.com/item/product-tabs-for-woocommerce-plugin/';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'AI drafts of a tab for all products of a category', 'product-tabs-for-woocommerce' ),
				__( 'Question sets for categories, tags or brands', 'product-tabs-for-woocommerce' ),
				__( 'Show or hide a tab by product tag or brand', 'product-tabs-for-woocommerce' ),
				__( 'Tabs for chosen user roles or guests only', 'product-tabs-for-woocommerce' ),
				__( 'Start and end dates for a tab', 'product-tabs-for-woocommerce' ),
				__( 'Remove the standard tabs from chosen products or categories', 'product-tabs-for-woocommerce' ),
			);
			return '<div class="alg-wc-pt-card alg-wc-pt-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'product-tabs-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="' . esc_url( $this->get_pro_url() ) . '">' . esc_html__( 'Get the Pro version', 'product-tabs-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Output a card that is only in the Pro version.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_pro_card( $field ) {
			?>
			<div class="alg-wc-pt-card is-pro">
				<div class="alg-wc-pt-pro-head">
					<div>
						<h2><?php echo esc_html( $field['title'] ); ?> <span class="alg-wc-pt-pro-badge"><?php esc_html_e( 'Pro', 'product-tabs-for-woocommerce' ); ?></span></h2>
						<?php if ( '' !== $field['desc'] ) : ?>
							<p><?php echo esc_html( $field['desc'] ); ?></p>
						<?php endif; ?>
					</div>
					<a class="button" target="_blank" href="<?php echo esc_url( $this->get_pro_url() ); ?>"><?php esc_html_e( 'Unlock with Pro', 'product-tabs-for-woocommerce' ); ?></a>
				</div>
				<?php if ( ! empty( $field['rows'] ) ) : ?>
					<table class="form-table">
						<?php foreach ( $field['rows'] as $title => $desc ) : ?>
							<tr>
								<th scope="row" class="titledesc"><?php echo esc_html( $title ); ?></th>
								<td class="forminp forminp-checkbox"><label><input type="checkbox" disabled> <?php echo esc_html( $desc ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php endif; ?>
			</div>
			<?php
		}

		/**
		 * Add cards that show what is in the Pro version. They have no fields to save.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array  $fields  Fields.
		 * @param string $section Section ID.
		 *
		 * @return array
		 */
		public function add_pro_cards( $fields, $section ) {
			$cards = array(
				'global'   => array(
					'before' => 'alg_custom_product_tabs_global_advanced_options',
					'card'   => array(
						'type'  => 'alg_wc_pt_pro_card',
						'title' => __( 'More rules for each tab', 'product-tabs-for-woocommerce' ),
						'desc'  => __( 'For example, a "Wholesale prices" tab only for wholesale customers, or a "Christmas delivery" tab only in December.', 'product-tabs-for-woocommerce' ),
						'rows'  => array(
							__( 'Question sets', 'product-tabs-for-woocommerce' ) => __( 'Write questions and answers once, and use them for categories, tags or brands.', 'product-tabs-for-woocommerce' ),
							__( 'Tags', 'product-tabs-for-woocommerce' ) => __( 'Show or hide the tab for products with a tag.', 'product-tabs-for-woocommerce' ),
							__( 'Brands', 'product-tabs-for-woocommerce' ) => __( 'Show or hide the tab for products of a brand.', 'product-tabs-for-woocommerce' ),
							__( 'User roles', 'product-tabs-for-woocommerce' ) => __( 'Show the tab only to some user roles, or only to guests.', 'product-tabs-for-woocommerce' ),
							__( 'Dates', 'product-tabs-for-woocommerce' ) => __( 'Show the tab from a start date until an end date.', 'product-tabs-for-woocommerce' ),
						),
					),
				),
				'standard' => array(
					'before' => 'alg_wc_product_tabs_shortcodes_notes',
					'card'   => array(
						'type'  => 'alg_wc_pt_pro_card',
						'title' => __( 'Remove a standard tab from some products only', 'product-tabs-for-woocommerce' ),
						'desc'  => __( 'Choose products or categories for each of the three tabs above.', 'product-tabs-for-woocommerce' ),
						'rows'  => array(),
					),
				),
			);
			if ( ! isset( $cards[ $section ] ) ) {
				return $fields;
			}

			$result = array();
			foreach ( $fields as $field ) {
				if ( 'title' === $field['type'] && $cards[ $section ]['before'] === $field['id'] ) {
					$card_start = array_pop( $result );
					$result[]   = $cards[ $section ]['card'];
					$result[]   = $card_start;
				}
				$result[] = $field;
			}
			return $result;
		}

		/**
		 * Output the type of a tab, with the AI button.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_type( $field ) {
			$value = get_option( $field['id'], $field['default'] );
			?>
			<tr>
				<th scope="row" class="titledesc"><label for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['title'] ); ?></label></th>
				<td class="forminp forminp-type">
					<select id="<?php echo esc_attr( $field['id'] ); ?>" name="<?php echo esc_attr( $field['id'] ); ?>">
						<?php foreach ( $field['options'] as $id => $title ) : ?>
							<option value="<?php echo esc_attr( $id ); ?>"<?php selected( $value, $id ); ?>><?php echo esc_html( $title ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php echo Alg_WC_Product_Tabs_AI::get_button_html( str_replace( 'alg_custom_product_tabs_type_', '', $field['id'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function. ?>
				</td>
			</tr>
			<?php
		}

		/**
		 * Sanitize the type of a tab.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param mixed $value     Value.
		 * @param array $option    Option.
		 * @param mixed $raw_value Raw value.
		 *
		 * @return mixed
		 */
		public function sanitize_type( $value, $option, $raw_value ) {
			return ( isset( $option['type'] ) && 'alg_wc_pt_type' === $option['type'] ? ( 'faq' === $raw_value ? 'faq' : 'text' ) : $value );
		}

		/**
		 * Output a textarea as the WordPress editor.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array $field Field.
		 */
		public function output_editor( $field ) {
			$description = WC_Admin_Settings::get_field_description( $field );
			$value       = (string) $field['value'];
			if (
				false === stripos( $value, '<p' ) &&
				'yes' === get_option( 'alg_wc_product_tabs_wpautop', alg_wc_product_tabs()->core->get_new_store_default() )
			) {
				$value = wpautop( $value );
			}
			?>
			<tr>
				<th scope="row" class="titledesc">
					<label for="<?php echo esc_attr( $field['id'] ); ?>"><?php echo esc_html( $field['title'] ); ?> <?php echo wp_kses_post( $description['tooltip_html'] ); ?></label>
				</th>
				<td class="forminp forminp-textarea">
					<?php
					wp_editor(
						$value,
						$field['id'],
						array(
							'textarea_name' => $field['id'],
							'textarea_rows' => 10,
							'wpautop'       => false,
						)
					);
					echo wp_kses_post( $description['description'] );
					?>
				</td>
			</tr>
			<?php
		}

		/**
		 * Get settings.
		 *
		 * @version 1.5.0
		 * @since   1.0.0
		 */
		public function get_settings() {
			global $current_section;
			$settings = apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

			/**
			 * Filters the settings of a section.
			 *
			 * @since 2.0.0
			 *
			 * @param array  $settings Settings.
			 * @param string $section  Section ID. Empty for "General".
			 */
			$settings = apply_filters( 'alg_wc_product_tabs_section_settings', $settings, (string) $current_section );

			if ( isset( $settings[0]['alg_wc_pt_no_reset'] ) ) {
				return $settings;
			}

			return array_merge(
				$settings,
				array(
					array(
						'title' => __( 'Reset Settings', 'product-tabs-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'product-tabs-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'product-tabs-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'product-tabs-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.2.0
		 * @since   1.2.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				add_action( 'admin_notices', array( $this, 'admin_notice_settings_reset' ) );
			}
		}

		/**
		 * Admin notice for settings reset.
		 *
		 * @version 1.7.0
		 * @since   1.2.0
		 */
		public function admin_notice_settings_reset() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'product-tabs-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save settings.
		 *
		 * @version 1.2.0
		 * @since   1.2.0
		 */
		public function save() {
			parent::save();
			$this->maybe_reset_settings();
		}
	}

endif;

return new Alg_WC_Settings_Product_Tabs();
