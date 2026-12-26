<?php
/**
 * Product Tabs for WooCommerce - Global Section Settings
 *
 * @version 1.8.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Product_Tabs\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Product_Tabs_Settings_Global' ) ) :

	/**
	 * Alg_WC_Product_Tabs_Settings_Global class.
	 *
	 * @version 1.8.0
	 * @since   1.0.0
	 */
	class Alg_WC_Product_Tabs_Settings_Global extends Alg_WC_Product_Tabs_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 1.2.0
		 * @since   1.0.0
		 */
		public function __construct() {
			$this->id   = 'global';
			$this->desc = __( 'Custom Tabs: All Products', 'product-tabs-for-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get names of the chosen products. All other products are found with the search in the field.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array $product_ids Product IDs.
		 *
		 * @return array
		 */
		public function get_chosen_products( $product_ids ) {
			$do_add_sku = ( 'yes' === get_option( 'alg_custom_product_tabs_global_add_sku_to_products_list', 'no' ) );
			$products   = array();
			foreach ( array_filter( array_map( 'intval', (array) $product_ids ) ) as $product_id ) {
				if ( 'product' !== get_post_type( $product_id ) || in_array( get_post_status( $product_id ), array( 'trash', 'auto-draft' ), true ) ) {
					continue;
				}
				$sku                     = ( $do_add_sku ? (string) get_post_meta( $product_id, '_sku', true ) : '' );
				$products[ $product_id ] = get_the_title( $product_id ) . ' (#' . $product_id . ')' . ( '' !== $sku ? ' (' . $sku . ')' : '' );
			}
			return $products;
		}

		/**
		 * Get a warning for a tab ID that another tab uses too. Only one of such tabs is shown.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param int $i     Tab number.
		 * @param int $total Total number of tabs.
		 *
		 * @return string
		 */
		public function get_id_warning( $i, $total ) {
			$get_id = function ( $n ) {
				$id = sanitize_title( get_option( 'alg_custom_product_tabs_id_global_' . $n, 'global_' . $n ) );
				return ( '' !== $id ? $id : 'global_' . $n );
			};
			$id     = $get_id( $i );
			if ( in_array( $id, array( 'description', 'additional_information', 'reviews' ), true ) ) {
				return __( 'This is the ID of a standard tab. Your tab replaces it.', 'product-tabs-for-woocommerce' );
			}
			for ( $n = 1; $n <= $total; $n++ ) {
				if ( $n !== $i && $id === $get_id( $n ) ) {
					return sprintf(
						/* Translators: %d: Tab number. */
						__( 'Tab #%d has the same ID. If both are for the same product, only the last one is shown.', 'product-tabs-for-woocommerce' ),
						$n
					);
				}
			}
			return '';
		}

		/**
		 * Get products show/hide settings.
		 *
		 * @version 2.0.0
		 * @since   1.1.3
		 *
		 * @param array  $values      The current settings values.
		 * @param string $option_type The type of option (e.g., 'text_skus', 'text_ids', 'multiselect').
		 *
		 * @return array The modified settings values.
		 */
		public function get_products_show_hide_settings( $values, $option_type ) {
			switch ( $option_type ) {
				case 'text_skus':
					$values['type'] = 'text';
					$values['id']  .= '_sku';
					$values['css']  = 'width:100%;';
					break;
				case 'text_ids':
					$values['type'] = 'text';
					$values['id']  .= '_id';
					$values['css']  = 'width:100%;';
					break;
				default: // 'multiselect'
					$values['type']              = 'multiselect';
					$values['class']             = 'wc-product-search';
					$values['options']           = $this->get_chosen_products( get_option( $values['id'], array() ) );
					$values['custom_attributes'] = array(
						'data-action'      => 'woocommerce_json_search_products',
						'data-placeholder' => __( 'Search for a product&hellip;', 'product-tabs-for-woocommerce' ),
					);
					break;
			}
			return $values;
		}

		/**
		 * Get product terms.
		 *
		 * @version 1.7.0
		 * @since   1.2.0
		 *
		 * @param string $taxonomy The taxonomy to retrieve terms for.
		 *
		 * @return array The product terms as an associative array of term IDs and names.
		 */
		public function get_product_terms( $taxonomy ) {
			$product_terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'orderby'    => 'name',
					'hide_empty' => false,
				)
			);
			if (
				! empty( $product_terms ) &&
				! is_wp_error( $product_terms )
			) {
				return wp_list_pluck( $product_terms, 'name', 'term_id' );
			}
			return array();
		}

		/**
		 * Get settings.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @todo (desc) Tab "ID": better description (i.e., "... visible on frontend (i.e., link)...", "... if empty...", "... will be sanitized..."); same for "local" tabs settings.
		 * @todo (dev) `alg_custom_product_tabs_title_global_hide_` and `alg_custom_product_tabs_title_global_show_` are mislabeled, should be `alg_custom_product_tabs_global_hide_` and `alg_custom_product_tabs_global_show_`.
		 * @todo (feature) Show/hide tab by *product tags*.
		 * @todo (dev) Tab "ID": forbid empty and unsanitized values; same for "local" tabs settings.
		 */
		public function get_settings() {
			// Prepare data.
			$products_option_type = get_option( 'alg_custom_product_tabs_global_show_hide_products_option_type', 'multiselect' );
			$product_cats         = $this->get_product_terms( 'product_cat' );

			// Main settings.
			$settings = array(
				array(
					'title' => __( 'Custom Product Tabs: All Products', 'product-tabs-for-woocommerce' ),
					'type'  => 'title',
					'desc'  => __( 'This section lets you add custom product tabs for all products globally. You can use shortcodes in tab\'s content.', 'product-tabs-for-woocommerce' ) . ' ' .
						__( 'A tab is shown when it has a title and content.', 'product-tabs-for-woocommerce' ),
					'id'    => 'alg_custom_product_tabs_options',
				),
				array(
					'title'   => __( 'Custom tabs', 'product-tabs-for-woocommerce' ) . ': ' . __( 'All products', 'product-tabs-for-woocommerce' ),
					'desc'    => '<strong>' . __( 'Enable section', 'product-tabs-for-woocommerce' ) . '</strong>',
					'id'      => 'alg_wc_product_tabs_global_tabs_enabled',
					'default' => 'yes',
					'type'    => 'checkbox',
				),
				array(
					'title'             => __( 'Custom product tabs number', 'product-tabs-for-woocommerce' ),
					'desc_tip'          => __( 'Click "Save changes" after you change this number.', 'product-tabs-for-woocommerce' ),
					'id'                => 'alg_custom_product_tabs_global_total_number',
					'default'           => 1,
					'type'              => 'number',
					'custom_attributes' => array( 'min' => '0' ),
				),
				array(
					'type' => 'sectionend',
					'id'   => 'alg_custom_product_tabs_options',
				),
			);

			// Tabs settings.
			$total_tabs = get_option( 'alg_custom_product_tabs_global_total_number', 1 );
			for ( $i = 1; $i <= $total_tabs; $i++ ) {
				$id_warning = $this->get_id_warning( $i, $total_tabs );
				$settings   = array_merge(
					$settings,
					array(
						array(
							'title' => __( 'Tab', 'product-tabs-for-woocommerce' ) . ' #' . $i,
							'type'  => 'title',
							'id'    => 'alg_custom_product_tabs_options_global_' . $i,
						),
						array(
							'title'    => __( 'Title', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'You can use shortcodes here.', 'product-tabs-for-woocommerce' ),
							'id'       => 'alg_custom_product_tabs_title_global_' . $i,
							'default'  => '',
							'type'     => 'text',
							'css'      => 'width:100%;',
						),
						array(
							'title'    => __( 'ID', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'Used in the link to the tab: #tab-ID. Each tab needs its own ID.', 'product-tabs-for-woocommerce' ),
							'desc'     => ( '' !== $id_warning ? '<p class="description alg-wc-pt-warning">' . $id_warning . '</p>' : '' ),
							'id'       => 'alg_custom_product_tabs_id_global_' . $i,
							'default'  => 'global_' . $i,
							'type'     => 'text',
						),
						array(
							'title'    => __( 'Position', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'Tabs with a lower number come first. Description is 10, Additional information is 20 and Reviews is 30, unless changed in "Standard Tabs".', 'product-tabs-for-woocommerce' ),
							'id'       => 'alg_custom_product_tabs_priority_global_' . $i,
							'default'  => ( 40 + $i - 1 ),
							'type'     => 'number',
						),
						array(
							'title'   => __( 'Type', 'product-tabs-for-woocommerce' ),
							'id'      => 'alg_custom_product_tabs_type_global_' . $i,
							'default' => 'text',
							'type'    => 'alg_wc_pt_type',
							'options' => Alg_WC_Product_Tabs_FAQ::get_types(),
						),
						array(
							'title'            => __( 'Content', 'product-tabs-for-woocommerce' ),
							'desc_tip'         => __( 'You can use shortcodes here.', 'product-tabs-for-woocommerce' ),
							'id'               => 'alg_custom_product_tabs_content_global_' . $i,
							'default'          => '',
							'type'             => 'textarea',
							'css'              => 'width:100%;height:200px;',
							'alg_wc_pt_editor' => true,
						),
						array(
							'title'    => __( 'Questions and answers', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'You can use shortcodes here.', 'product-tabs-for-woocommerce' ),
							'id'       => 'alg_custom_product_tabs_faq_global_' . $i,
							'default'  => array(),
							'type'     => 'alg_wc_pt_faq',
						),
						$this->get_products_show_hide_settings(
							array(
								'title'    => __( 'Products to hide this tab for', 'product-tabs-for-woocommerce' ),
								'desc_tip' => __( 'To hide this tab from some products, enter products here.', 'product-tabs-for-woocommerce' ) . ' ' .
									__( 'Leave empty to show to all products.', 'product-tabs-for-woocommerce' ),
								'id'       => 'alg_custom_product_tabs_title_global_hide_in_product_ids_' . $i,
								'default'  => '',
							),
							$products_option_type
						),
						array(
							'title'    => __( 'Categories to hide this tab for', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'To hide this tab from some categories, enter categories here.', 'product-tabs-for-woocommerce' ) . ' ' .
								__( 'Leave empty to show to all products.', 'product-tabs-for-woocommerce' ),
							'id'       => 'alg_custom_product_tabs_title_global_hide_in_cats_ids_' . $i,
							'default'  => '',
							'type'     => 'multiselect',
							'class'    => 'chosen_select',
							'options'  => $product_cats,
						),
						$this->get_products_show_hide_settings(
							array(
								'title'    => __( 'Products to show this tab for', 'product-tabs-for-woocommerce' ),
								'desc_tip' => __( 'To show this tab only for some products, enter products here.', 'product-tabs-for-woocommerce' ) . ' ' .
									__( 'Leave empty to show to all products.', 'product-tabs-for-woocommerce' ),
								'id'       => 'alg_custom_product_tabs_title_global_show_in_product_ids_' . $i,
								'default'  => '',
							),
							$products_option_type
						),
						array(
							'title'    => __( 'Categories to show this tab for', 'product-tabs-for-woocommerce' ),
							'desc_tip' => __( 'To show this tab only for some categories, enter categories here.', 'product-tabs-for-woocommerce' ) . ' ' .
								__( 'Leave empty to show to all products.', 'product-tabs-for-woocommerce' ),
							'id'       => 'alg_custom_product_tabs_title_global_show_in_cats_ids_' . $i,
							'default'  => '',
							'type'     => 'multiselect',
							'class'    => 'chosen_select',
							'options'  => $product_cats,
						),
						array(
							'type' => 'sectionend',
							'id'   => 'alg_custom_product_tabs_options_global_' . $i,
						),
					)
				);
			}

			// Advanced settings.
			$settings = array_merge(
				$settings,
				array(
					array(
						'title' => __( 'Advanced Options', 'product-tabs-for-woocommerce' ),
						'type'  => 'title',
						'id'    => 'alg_custom_product_tabs_global_advanced_options',
					),
					array(
						'title'   => __( 'Products Show/Hide options type', 'product-tabs-for-woocommerce' ),
						'id'      => 'alg_custom_product_tabs_global_show_hide_products_option_type',
						'default' => 'multiselect',
						'type'    => 'select',
						'options' => array(
							'multiselect' => __( 'Multiselect list', 'product-tabs-for-woocommerce' ),
							'text_ids'    => __( 'Comma separated text: IDs', 'product-tabs-for-woocommerce' ),
							'text_skus'   => __( 'Comma separated text: SKUs', 'product-tabs-for-woocommerce' ),
						),
					),
				)
			);
			if ( 'multiselect' === $products_option_type ) {
				$settings[] = array(
					'desc'     => __( 'Add SKU to products lists', 'product-tabs-for-woocommerce' ),
					'desc_tip' => __( 'Enable this, if you want SKUs to be added to the products lists in "Products to hide this tab" and "Products to show this tab" options.', 'product-tabs-for-woocommerce' ),
					'id'       => 'alg_custom_product_tabs_global_add_sku_to_products_list',
					'default'  => 'no',
					'type'     => 'checkbox',
				);
			}
			$settings[] = array(
				'title'    => __( 'When a tab has several "show" rules', 'product-tabs-for-woocommerce' ),
				'desc_tip' => __( 'For example, a tab with one product and one category to show it for. The "hide" rules always win.', 'product-tabs-for-woocommerce' ),
				'id'       => 'alg_custom_product_tabs_global_show_rules_match',
				'default'  => ( alg_wc_product_tabs()->core->is_new_store() ? 'any' : 'all' ),
				'type'     => 'select',
				'options'  => array(
					'all' => __( 'The product must match all of them', 'product-tabs-for-woocommerce' ),
					'any' => __( 'One match is enough', 'product-tabs-for-woocommerce' ),
				),
			);
			$settings[] = array(
				'title'   => __( 'Subcategories', 'product-tabs-for-woocommerce' ),
				'desc'    => __( 'Category rules also cover products in subcategories', 'product-tabs-for-woocommerce' ),
				'id'      => 'alg_custom_product_tabs_global_subcategories',
				'default' => alg_wc_product_tabs()->core->get_new_store_default(),
				'type'    => 'checkbox',
			);
			$settings[] = array(
				'title'    => __( 'Enable WP editor', 'product-tabs-for-woocommerce' ),
				'desc'     => __( 'Enable', 'product-tabs-for-woocommerce' ),
				'desc_tip' => __( 'Shows the WordPress editor for the content of the tabs, instead of a plain text box.', 'product-tabs-for-woocommerce' ),
				'id'       => 'alg_custom_product_tabs_global_wp_editor_enabled',
				'default'  => alg_wc_product_tabs()->core->get_new_store_default(),
				'type'     => 'checkbox',
			);
			$settings = array_merge(
				$settings,
				array(
					array(
						'type' => 'sectionend',
						'id'   => 'alg_custom_product_tabs_global_advanced_options',
					),
				)
			);

			return array_merge( $settings, $this->get_shortcodes_notes_section() );
		}
	}

endif;

return new Alg_WC_Product_Tabs_Settings_Global();
