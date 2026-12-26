<?php
/**
 * Product Tabs for WooCommerce - Core Class
 *
 * @version 1.8.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Product_Tabs
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Product_Tabs_Core' ) ) :

	/**
	 * Alg_WC_Product_Tabs_Core class.
	 *
	 * @version 1.8.0
	 * @since   1.0.0
	 */
	class Alg_WC_Product_Tabs_Core {

		/**
		 * Tab keys.
		 *
		 * @version 1.6.0
		 * @since   1.6.0
		 *
		 * @var array
		 */
		public $tab_keys;

		/**
		 * Variations that are already loaded, by product ID.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @var array
		 */
		private $variations = array();

		/**
		 * Shortcodes.
		 *
		 * @version 1.6.0
		 * @since   1.6.0
		 *
		 * @var Alg_WC_Product_Tabs_Shortcodes
		 */
		public $shortcodes;

		/**
		 * Constructor.
		 *
		 * @version 1.7.0
		 * @since   1.0.0
		 *
		 * @todo (feature) Content: `wp_oembed_get()`?
		 * @todo (feature) Content/title: Optional `do_shortcode`?
		 * @todo (feature) Customizable tab keys?
		 * @todo (dev) Save all options (global, meta) in *arrays*?
		 */
		public function __construct() {
			if ( 'yes' === get_option( 'alg_woocommerce_product_tabs_enabled', 'yes' ) ) {
				// Tab keys.
				$this->tab_keys = array();

				// Shortcodes.
				$this->shortcodes = require_once plugin_dir_path( __FILE__ ) . 'class-alg-wc-product-tabs-shortcodes.php';

				// Hooks.
				add_filter( 'woocommerce_product_tabs', array( $this, 'get_product_tabs' ), 98 );
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );

				// Per product.
				require_once plugin_dir_path( __FILE__ ) . 'settings/class-alg-wc-product-tabs-settings-per-product.php';
			}
			do_action( 'alg_wc_product_tabs_core_loaded', $this );
		}

		/**
		 * Get current product ID.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @todo (dev) `get_the_ID()`: Check if it's a product's ID (e.g., `get_post_type()`)?
		 * @todo (dev) Simplify this: Remove `version_compare()`?
		 * @todo (dev) Simplify this: Remove `get_parent_id()`?
		 */
		public function get_current_product_id() {
			global $product;
			if ( $product && is_a( $product, 'WC_Product' ) ) {
				return (
					version_compare( get_option( 'woocommerce_version', null ), '3.0.0', '<' ) ?
					$product->id :
					(
						$product->is_type( 'variation' ) ?
						$product->get_parent_id() :
						$product->get_id()
					)
				);
			} else {
				return get_the_ID();
			}
		}

		/**
		 * Get custom tab IDs.
		 *
		 * @version 1.4.0
		 * @since   1.3.0
		 */
		public function get_custom_tab_ids() {
			return array_merge(
				array_keys( $this->get_tabs_global() ),
				array_keys( $this->get_tabs_local() ),
				array_keys( $this->get_tabs_variations() )
			);
		}

		/**
		 * Enqueue scripts.
		 *
		 * @version 1.8.0
		 * @since   1.3.0
		 */
		public function enqueue_scripts() {
			if ( ! function_exists( 'is_product' ) || ! is_product() ) {
				return;
			}

			$custom_tab_ids = $this->get_custom_tab_ids();
			if ( ! $custom_tab_ids ) {
				return;
			}

			$min_suffix = ( defined( 'WP_DEBUG' ) && true === WP_DEBUG ? '' : '.min' );
			wp_enqueue_script(
				'alg-wc-product-tabs',
				alg_wc_product_tabs()->plugin_url() . '/assets/js/alg-wc-product-tabs' . $min_suffix . '.js',
				array( 'jquery' ),
				alg_wc_product_tabs()->version,
				true
			);

			wp_localize_script(
				'alg-wc-product-tabs',
				'alg_wc_custom_tabs',
				array( 'ids' => $custom_tab_ids )
			);
		}

		/**
		 * Get tabs standard.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @param array $tabs Tabs.
		 *
		 * @return array Modified tabs array.
		 */
		public function get_tabs_standard( $tabs ) {
			if ( 'yes' !== get_option( 'alg_wc_product_tabs_standard_tabs_enabled', 'yes' ) ) {
				return $tabs;
			}

			$product_id = $this->get_current_product_id();
			if ( ! $product_id ) {
				return $tabs;
			}

			$_tabs = array(
				'description'            => 10,
				'additional_information' => 20,
				'reviews'                => 30,
			);

			foreach ( $_tabs as $id => $priority ) {
				if ( isset( $tabs[ $id ] ) ) {
					$is_hidden = ( 'yes' === get_option( 'alg_product_info_product_tabs_' . $id . '_disable', 'no' ) );

					/**
					 * Filters whether a standard tab is removed from the product page.
					 *
					 * @since 2.0.0
					 *
					 * @param bool   $is_hidden  Whether the tab is removed.
					 * @param string $id         Tab ID: `description`, `additional_information` or `reviews`.
					 * @param int    $product_id Product ID.
					 */
					if ( apply_filters( 'alg_wc_product_tabs_standard_tab_hidden', $is_hidden, $id, $product_id ) ) {
						// Disable.
						unset( $tabs[ $id ] );
					} else {
						// Priority.
						$tabs[ $id ]['priority'] = get_option( 'alg_product_info_product_tabs_' . $id . '_priority', $priority );
						// Title.
						$title = $this->do_shortcode( get_option( 'alg_product_info_product_tabs_' . $id . '_title', '' ), $product_id );
						if ( '' !== $title ) {
							$tabs[ $id ]['title'] = $title;
						}
					}
				}
			}

			return $tabs;
		}

		/**
		 * Get tabs global.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @param array $tabs Tabs.
		 *
		 * @return array Modified tabs array.
		 *
		 * @todo (dev) Pass `$key` via `$tabs` array (similar to `alg_wc_product_tabs_product_id`) (same in `get_tabs_local()`)?
		 */
		public function get_tabs_global( $tabs = array() ) {
			if ( 'yes' !== get_option( 'alg_wc_product_tabs_global_tabs_enabled', 'yes' ) ) {
				return $tabs;
			}

			$product_id = $this->get_current_product_id();
			if ( ! $product_id ) {
				return $tabs;
			}

			$total_tabs = get_option( 'alg_custom_product_tabs_global_total_number', 1 );
			for ( $i = 1; $i <= $total_tabs; $i++ ) {
				$key   = 'global_' . $i;
				$id    = sanitize_title( get_option( 'alg_custom_product_tabs_id_global_' . $i, 'global_' . $i ) );
				$title = $this->do_shortcode( get_option( 'alg_custom_product_tabs_title_' . $key, '' ), $product_id );
				if ( '' === $id ) {
					$id = 'global_' . $i;
				}

				if ( '' !== $title && $this->has_content( $key, $product_id ) ) {
					if ( $this->is_global_tab_visible( $i, $product_id ) ) {
						// Adding the tab.
						$tabs[ $id ] = array(
							'title'    => $title,
							'priority' => get_option( 'alg_custom_product_tabs_priority_' . $key, 40 ),
							'callback' => array( $this, 'output_tab_global' ),
							'alg_wc_product_tabs_product_id' => $product_id,
						);

						$this->tab_keys[ $id ] = $key;
					}
				}
			}

			return $tabs;
		}

		/**
		 * Has the tab anything to show?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $key        Tab key, e.g., `global_1` or `local_1`.
		 * @param int    $product_id Product ID.
		 *
		 * @return bool
		 */
		public function has_content( $key, $product_id ) {
			if ( Alg_WC_Product_Tabs_FAQ::is_faq( $key, $product_id ) ) {
				return ( array() !== Alg_WC_Product_Tabs_FAQ::get_rows( $key, $product_id ) );
			}
			return '' !== (
				0 === strpos( $key, 'local_' ) ?
				get_post_meta( $product_id, '_alg_custom_product_tabs_content_' . $key, true ) :
				get_option( 'alg_custom_product_tabs_content_' . $key, '' )
			);
		}

		/**
		 * Get products show/hide option.
		 *
		 * @version 1.8.0
		 * @since   1.1.3
		 *
		 * @param string $option        The option name.
		 * @param mixed  $default_value The default value if the option is not set.
		 *
		 * @return mixed
		 */
		public function get_products_show_hide_option( $option, $default_value = false ) {
			$option_type = get_option( 'alg_custom_product_tabs_global_show_hide_products_option_type', 'multiselect' );
			switch ( $option_type ) {
				case 'text_skus':
					$option_value = get_option( $option . '_sku', $default_value );
					return (
						empty( $option_value ) ?
						array() :
						array_map(
							'wc_get_product_id_by_sku',
							array_map( 'trim', explode( ',', $option_value ) )
						)
					);
				case 'text_ids':
					// An empty field means no rule.
					return array_filter( array_map( 'trim', explode( ',', (string) get_option( $option . '_id', $default_value ) ) ), 'strlen' );
				default: // 'multiselect'
					return get_option( $option, $default_value );
			}
		}

		/**
		 * Is global tab visible.
		 *
		 * @version 1.8.0
		 * @since   1.3.0
		 *
		 * @param int $i          The tab index.
		 * @param int $product_id The product ID.
		 *
		 * @return bool Whether the global tab is visible.
		 */
		public function is_global_tab_visible( $i, $product_id ) {
			// Hide rules. One match is enough.
			$hide = array();

			$ids = $this->get_products_show_hide_option( 'alg_custom_product_tabs_title_global_hide_in_product_ids_' . $i );
			if ( ! empty( $ids ) ) {
				$hide['product'] = $this->is_product_in_list( $product_id, $ids );
			}

			$ids = get_option( 'alg_custom_product_tabs_title_global_hide_in_cats_ids_' . $i, '' );
			if ( ! empty( $ids ) ) {
				$hide['category'] = $this->is_product_in_terms( $product_id, $ids, 'product_cat' );
			}

			/**
			 * Filters the results of the rules that hide a tab. Only the rules that are set are in the list.
			 *
			 * @since 2.0.0
			 *
			 * @param bool[] $hide       Results: `true` if the product matches the rule.
			 * @param int    $i          Tab number.
			 * @param int    $product_id Product ID.
			 */
			$hide = apply_filters( 'alg_wc_product_tabs_global_hide_rules', $hide, $i, $product_id );
			if ( in_array( true, $hide, true ) ) {
				return false;
			}

			// Show rules. All of them must match, or any of them, depending on the option.
			$is_any = ( 'any' === get_option( 'alg_custom_product_tabs_global_show_rules_match', ( $this->is_new_store() ? 'any' : 'all' ) ) );
			$show   = array();

			$ids = $this->get_products_show_hide_option( 'alg_custom_product_tabs_title_global_show_in_product_ids_' . $i );
			if ( ! empty( $ids ) ) {
				$show['product'] = $this->is_product_in_list( $product_id, $ids );
			}

			$ids = get_option( 'alg_custom_product_tabs_title_global_show_in_cats_ids_' . $i, '' );
			if ( ! empty( $ids ) ) {
				$show['category'] = $this->is_product_in_terms( $product_id, $ids, 'product_cat' );
				if ( ! $is_any && ! $show['category'] && ! $this->has_product_terms( $product_id, 'product_cat' ) ) {
					// Products without a category were never limited by this rule.
					unset( $show['category'] );
				}
			}

			/**
			 * Filters the results of the rules that show a tab. Only the rules that are set are in the list.
			 *
			 * @since 2.0.0
			 *
			 * @param bool[] $show       Results: `true` if the product matches the rule.
			 * @param int    $i          Tab number.
			 * @param int    $product_id Product ID.
			 */
			$show = apply_filters( 'alg_wc_product_tabs_global_show_rules', $show, $i, $product_id );
			if ( ! empty( $show ) && ( $is_any ? ! in_array( true, $show, true ) : in_array( false, $show, true ) ) ) {
				return false;
			}

			/**
			 * Filters whether a tab for all products is visible. Runs after the rules above.
			 *
			 * @since 2.0.0
			 *
			 * @param bool $is_visible Whether the tab is visible.
			 * @param int  $i          Tab number.
			 * @param int  $product_id Product ID.
			 */
			return (bool) apply_filters( 'alg_wc_product_tabs_global_tab_visible', true, $i, $product_id );
		}

		/**
		 * Is the product in the list?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param int   $product_id Product ID.
		 * @param array $ids        Product IDs.
		 *
		 * @return bool
		 */
		public function is_product_in_list( $product_id, $ids ) {
			return in_array( (int) $product_id, array_map( 'intval', (array) $ids ), true );
		}

		/**
		 * Has the product any terms?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param int    $product_id Product ID.
		 * @param string $taxonomy   Taxonomy.
		 *
		 * @return bool
		 */
		public function has_product_terms( $product_id, $taxonomy ) {
			$terms = get_the_terms( $product_id, $taxonomy );
			return ( ! empty( $terms ) && ! is_wp_error( $terms ) );
		}

		/**
		 * Is the product in one of the terms?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param int    $product_id Product ID.
		 * @param array  $term_ids   Term IDs.
		 * @param string $taxonomy   Taxonomy.
		 *
		 * @return bool
		 */
		public function is_product_in_terms( $product_id, $term_ids, $taxonomy ) {
			if ( ! $this->has_product_terms( $product_id, $taxonomy ) ) {
				return false;
			}

			$product_terms = wp_list_pluck( get_the_terms( $product_id, $taxonomy ), 'term_id' );

			// Subcategories.
			if (
				is_taxonomy_hierarchical( $taxonomy ) &&
				'yes' === get_option( 'alg_custom_product_tabs_global_subcategories', $this->get_new_store_default() )
			) {
				foreach ( $product_terms as $term_id ) {
					$product_terms = array_merge( $product_terms, get_ancestors( $term_id, $taxonomy, 'taxonomy' ) );
				}
			}

			return ( array() !== array_intersect( array_map( 'intval', (array) $term_ids ), array_map( 'intval', $product_terms ) ) );
		}

		/**
		 * Output tab global.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @param string $key The tab key.
		 * @param array  $tab The product tab data.
		 *
		 * @return void
		 */
		public function output_tab_global( $key, $tab ) {
			$key = ( $this->tab_keys[ $key ] ?? $key );

			$product_id = (
				! empty( $tab['alg_wc_product_tabs_product_id'] ) ?
				$tab['alg_wc_product_tabs_product_id'] :
				false
			);

			if ( Alg_WC_Product_Tabs_FAQ::is_faq( $key, $product_id ) ) {
				Alg_WC_Product_Tabs_FAQ::output( $key, $product_id );
				return;
			}

			$this->output_content( get_option( 'alg_custom_product_tabs_content_' . $key, '' ), $product_id );
		}

		/**
		 * Get tabs local.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @param array $tabs The existing tabs.
		 *
		 * @return array The modified tabs.
		 */
		public function get_tabs_local( $tabs = array() ) {
			if ( 'yes' !== get_option( 'alg_custom_product_tabs_local_enabled', 'yes' ) ) {
				return $tabs;
			}

			$product_id = $this->get_current_product_id();
			if ( ! $product_id ) {
				return $tabs;
			}

			$total = $this->get_local_total_number( $product_id );

			for ( $i = 1; $i <= $total; $i++ ) {
				$key   = 'local_' . $i;
				$id    = sanitize_title( get_post_meta( $product_id, '_alg_custom_product_tabs_id_' . $key, true ) );
				$title = $this->do_shortcode( get_post_meta( $product_id, '_alg_custom_product_tabs_title_' . $key, true ), $product_id );
				if ( '' === $id ) {
					$id = 'local_' . $i;
				}

				if ( '' !== $title && $this->has_content( $key, $product_id ) ) {
					$priority = get_post_meta( $product_id, '_alg_custom_product_tabs_priority_' . $key, true );
					if ( ! $priority ) {
						$priority = ( 50 + $i - 1 );
					}

					// Adding the tab.
					$tabs[ $id ] = array(
						'title'                          => $title,
						'priority'                       => $priority,
						'callback'                       => array( $this, 'output_tab_local' ),
						'alg_wc_product_tabs_product_id' => $product_id,
					);

					$this->tab_keys[ $id ] = $key;
				}
			}
			return $tabs;
		}

		/**
		 * Get number of the product's own tabs. Zero is a valid number: no tabs.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param int $product_id Product ID.
		 *
		 * @return int
		 */
		public function get_local_total_number( $product_id ) {
			$total = get_post_meta( $product_id, '_alg_custom_product_tabs_local_total_number', true );
			return (int) ( is_numeric( $total ) ? $total : get_option( 'alg_custom_product_tabs_local_total_number_default', 1 ) );
		}

		/**
		 * Output tab local.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 *
		 * @param string $key The tab key.
		 * @param array  $tab The product tab data.
		 *
		 * @return void
		 */
		public function output_tab_local( $key, $tab ) {
			$key = ( $this->tab_keys[ $key ] ?? $key );

			$product_id = (
				! empty( $tab['alg_wc_product_tabs_product_id'] ) ?
				$tab['alg_wc_product_tabs_product_id'] :
				false
			);

			$product_id = ( $product_id ? $product_id : get_the_ID() );
			if ( Alg_WC_Product_Tabs_FAQ::is_faq( $key, $product_id ) ) {
				Alg_WC_Product_Tabs_FAQ::output( $key, $product_id );
				return;
			}

			$this->output_content(
				get_post_meta( $product_id, '_alg_custom_product_tabs_content_' . $key, true ),
				$product_id
			);
		}

		/**
		 * Get tabs variations.
		 *
		 * @version 1.8.0
		 * @since   1.4.0
		 *
		 * @param array $tabs The existing tabs.
		 *
		 * @return array The modified tabs.
		 */
		public function get_tabs_variations( $tabs = array() ) {
			if ( 'yes' !== get_option( 'alg_wc_product_tabs_variations_tabs_enabled', 'no' ) ) {
				return $tabs;
			}

			$product_id = $this->get_current_product_id();
			if ( ! $product_id ) {
				return $tabs;
			}

			$product = wc_get_product( $product_id );

			if ( $product && $product->is_type( 'variable' ) ) {
				if ( ! isset( $this->variations[ $product_id ] ) ) {
					$this->variations[ $product_id ] = $product->get_available_variations();
				}
				foreach ( $this->variations[ $product_id ] as $variation ) {
					if ( ! empty( $variation['variation_id'] ) ) {
						$title = get_option( 'alg_wc_product_tabs_variations_tabs_title', '[alg_wc_pt_product_function name="get_name"]' );

						$tabs[ 'variation-' . $variation['variation_id'] ] = array(
							'title'    => $this->do_shortcode( $title, $variation['variation_id'] ),
							'priority' => get_option( 'alg_wc_product_tabs_variations_tabs_priority', 100 ),
							'callback' => array( $this, 'output_tab_variation' ),
							'alg_wc_product_tabs_variation_id' => $variation['variation_id'],
						);
					}
				}
			}

			return $tabs;
		}

		/**
		 * Output tab variation.
		 *
		 * @version 1.8.0
		 * @since   1.4.0
		 *
		 * @param string $key         The tab key.
		 * @param array  $product_tab The product tab data.
		 *
		 * @return void
		 */
		public function output_tab_variation( $key, $product_tab ) {
			if ( ! empty( $product_tab['alg_wc_product_tabs_variation_id'] ) ) {
				$content = get_option(
					'alg_wc_product_tabs_variations_tabs_content',
					(
						'<h2>[alg_wc_pt_product_function name="get_name"]</h2>' . PHP_EOL .
						'<p>Price: [alg_wc_pt_product_function name="get_price_html"]</p>' . PHP_EOL .
						'<p>[alg_wc_pt_product_function name="get_description"]</p>' . PHP_EOL .
						'<p><a class="button" href="[alg_wc_pt_product_add_to_cart_url]">Add to cart</a></p>'
					)
				);

				$this->output_content( $content, $product_tab['alg_wc_product_tabs_variation_id'] );
			}
		}

		/**
		 * Output content of a tab.
		 *
		 * The saved text is cleaned first, and the shortcodes run after that (same as in WordPress pages).
		 * Forms and videos that come from shortcodes of other plugins must not be removed.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string    $content    The saved content.
		 * @param int|false $product_id The product ID.
		 */
		public function output_content( $content, $product_id ) {
			$content = wp_kses_post( $content );

			if ( $this->is_new_store() ) {
				// Paragraphs are added to the saved text only, not to the shortcodes output.
				$content = shortcode_unautop( $this->format_content( $content ) );
				$content = $this->do_shortcode( $content, $product_id );
			} else {
				$content = $this->do_shortcode( $content, $product_id );
				$content = $this->format_content( $content );
			}

			echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped with `wp_kses_post()` above, before running the shortcodes.
		}

		/**
		 * Was the plugin installed for the first time in v2.0.0 or later?
		 *
		 * Stores that used an older version keep their old behaviour, unless they change the options.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return bool
		 */
		public function is_new_store() {
			return ( '' !== (string) get_option( 'alg_wc_product_tabs_first_version', '' ) );
		}

		/**
		 * Get default value for the options that are enabled in new stores only.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return string `yes` or `no`.
		 */
		public function get_new_store_default() {
			return ( $this->is_new_store() ? 'yes' : 'no' );
		}

		/**
		 * Format content.
		 *
		 * @version 1.7.2
		 * @since   1.7.2
		 *
		 * @param string $content The content to format.
		 *
		 * @return string The formatted content.
		 */
		public function format_content( $content ) {
			return (
				'yes' === get_option( 'alg_wc_product_tabs_wpautop', $this->get_new_store_default() ) ?
				wpautop( $content ) :
				$content
			);
		}

		/**
		 * Do shortcode.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 *
		 * @param string    $content    The content.
		 * @param int|false $product_id The product ID.
		 *
		 * @return string The output after processing shortcodes.
		 */
		public function do_shortcode( $content, $product_id = false ) {
			$this->shortcodes->product_id = $product_id;

			$content = do_shortcode( $content );

			$this->shortcodes->product_id = false;

			return $content;
		}

		/**
		 * Customize the product tabs.
		 *
		 * @version 1.4.0
		 * @since   1.0.0
		 *
		 * @param array $tabs The product tabs.
		 *
		 * @return array The modified product tabs.
		 *
		 * @todo (dev) Rewrite this, i.e.: `add_filter( 'woocommerce_product_tabs', 'get_tabs_standard' )` etc.?
		 */
		public function get_product_tabs( $tabs ) {
			$tabs = $this->get_tabs_standard( $tabs );
			$tabs = $this->get_tabs_global( $tabs );
			$tabs = $this->get_tabs_local( $tabs );
			$tabs = $this->get_tabs_variations( $tabs );
			return $tabs;
		}
	}

endif;

return new Alg_WC_Product_Tabs_Core();
