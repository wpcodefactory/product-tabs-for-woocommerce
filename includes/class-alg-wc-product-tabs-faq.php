<?php
/**
 * Product Tabs for WooCommerce - FAQ Tabs
 *
 * A tab is a text (the default, as always) or a list of questions and answers.
 *
 * @version 2.0.0
 * @since   2.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Product_Tabs
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Alg_WC_Product_Tabs_FAQ' ) ) :

	/**
	 * Alg_WC_Product_Tabs_FAQ class.
	 *
	 * @version 2.0.0
	 * @since   2.0.0
	 */
	class Alg_WC_Product_Tabs_FAQ {

		/**
		 * Hooks.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public static function init() {
			add_action( 'woocommerce_admin_field_alg_wc_pt_faq', array( __CLASS__, 'output_settings_field' ) );
			add_filter( 'woocommerce_admin_settings_sanitize_option', array( __CLASS__, 'sanitize_settings_field' ), 10, 3 );
		}

		/**
		 * Get tab types.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @return array
		 */
		public static function get_types() {
			return array(
				'text' => __( 'Text', 'product-tabs-for-woocommerce' ),
				'faq'  => __( 'Questions and answers', 'product-tabs-for-woocommerce' ),
			);
		}

		/**
		 * Is it a tab with questions and answers?
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $key        Tab key, e.g., `global_1` or `local_1`.
		 * @param int    $product_id Product ID.
		 *
		 * @return bool
		 */
		public static function is_faq( $key, $product_id ) {
			return 'faq' === (
				0 === strpos( $key, 'local_' ) ?
				get_post_meta( $product_id, '_alg_custom_product_tabs_type_' . $key, true ) :
				get_option( 'alg_custom_product_tabs_type_' . $key, 'text' )
			);
		}

		/**
		 * Get questions and answers of a tab.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $key        Tab key.
		 * @param int    $product_id Product ID.
		 *
		 * @return array
		 */
		public static function get_rows( $key, $product_id ) {
			$rows = (
				0 === strpos( $key, 'local_' ) ?
				get_post_meta( $product_id, '_alg_custom_product_tabs_faq_' . $key, true ) :
				get_option( 'alg_custom_product_tabs_faq_' . $key, array() )
			);

			/**
			 * Filters the questions and answers of a tab.
			 *
			 * @since 2.0.0
			 *
			 * @param array  $rows       Rows: each has `q` and `a`.
			 * @param string $key        Tab key, e.g., `global_1` or `local_1`.
			 * @param int    $product_id Product ID.
			 */
			$rows = apply_filters( 'alg_wc_product_tabs_faq_rows', ( is_array( $rows ) ? $rows : array() ), $key, $product_id );

			return array_values(
				array_filter(
					$rows,
					function ( $row ) {
						return ( isset( $row['q'], $row['a'] ) && '' !== $row['q'] && '' !== $row['a'] );
					}
				)
			);
		}

		/**
		 * Sanitize rows.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param mixed $rows Rows, unslashed.
		 *
		 * @return array
		 */
		public static function sanitize_rows( $rows ) {
			$result = array();
			foreach ( ( is_array( $rows ) ? $rows : array() ) as $row ) {
				$q = ( isset( $row['q'] ) && is_string( $row['q'] ) ? trim( wp_strip_all_tags( $row['q'], true ) ) : '' );
				$a = ( isset( $row['a'] ) && is_string( $row['a'] ) ? trim( wp_kses_post( $row['a'] ) ) : '' );
				if ( '' !== $q || '' !== $a ) {
					$result[] = array(
						'q' => $q,
						'a' => $a,
					);
				}
			}
			return $result;
		}

		/**
		 * Output a tab. It works without scripts.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $key        Tab key.
		 * @param int    $product_id Product ID.
		 */
		public static function output( $key, $product_id ) {
			$path = '/assets/css/alg-wc-product-tabs-faq.css';
			wp_enqueue_style(
				'alg-wc-product-tabs-faq',
				alg_wc_product_tabs()->plugin_url() . $path,
				array(),
				alg_wc_product_tabs()->version . '.' . filemtime( alg_wc_product_tabs()->plugin_path() . $path )
			);

			$core = alg_wc_product_tabs()->core;
			echo '<div class="alg-wc-pt-faq">';
			foreach ( self::get_rows( $key, $product_id ) as $row ) {
				// The saved text is cleaned first, and the shortcodes run after that.
				$question = $core->do_shortcode( wp_kses_post( $row['q'] ), $product_id );
				$answer   = $core->do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $row['a'] ) ) ), $product_id );
				echo '<details class="alg-wc-pt-faq__item"><summary>' . $question . '</summary><div class="alg-wc-pt-faq__answer">' . $answer . '</div></details>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above, before running the shortcodes.
			}
			echo '</div>';
		}

		/**
		 * Get HTML of the questions and answers field.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string $name Field name.
		 * @param array  $rows Rows.
		 *
		 * @return string
		 */
		public static function get_field_html( $name, $rows ) {
			$html = '<div class="alg-wc-pt-faq-field" id="' . esc_attr( $name ) . '" data-name="' . esc_attr( $name ) . '"><div class="alg-wc-pt-faq-rows">';
			foreach ( array_values( is_array( $rows ) ? $rows : array() ) as $n => $row ) {
				$html .= self::get_row_html( $name, $n, $row );
			}
			return $html . '</div><button type="button" class="button alg-wc-pt-faq-add">' . esc_html__( 'Add a question', 'product-tabs-for-woocommerce' ) . '</button></div>';
		}

		/**
		 * Get HTML of one question and answer.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param string     $name Field name.
		 * @param int|string $n    Row number.
		 * @param array      $row  Row.
		 *
		 * @return string
		 */
		public static function get_row_html( $name, $n, $row = array() ) {
			$id = $name . '-' . $n;
			return '<div class="alg-wc-pt-faq-row">' .
				'<label for="' . esc_attr( $id ) . '-q">' . esc_html__( 'Question', 'product-tabs-for-woocommerce' ) . '</label>' .
				'<input type="text" id="' . esc_attr( $id ) . '-q" name="' . esc_attr( $name . '[' . $n . '][q]' ) . '" value="' . esc_attr( $row['q'] ?? '' ) . '" />' .
				'<label for="' . esc_attr( $id ) . '-a">' . esc_html__( 'Answer', 'product-tabs-for-woocommerce' ) . '</label>' .
				'<textarea rows="3" id="' . esc_attr( $id ) . '-a" name="' . esc_attr( $name . '[' . $n . '][a]' ) . '">' . esc_textarea( $row['a'] ?? '' ) . '</textarea>' .
				'<div class="alg-wc-pt-faq-actions">' .
					'<button type="button" class="button-link alg-wc-pt-faq-up">' . esc_html__( 'Move up', 'product-tabs-for-woocommerce' ) . '</button>' .
					'<button type="button" class="button-link button-link-delete alg-wc-pt-faq-remove">' . esc_html__( 'Remove', 'product-tabs-for-woocommerce' ) . '</button>' .
				'</div>' .
			'</div>';
		}

		/**
		 * Output the settings field.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 *
		 * @param array $field Field.
		 */
		public static function output_settings_field( $field ) {
			$description = WC_Admin_Settings::get_field_description( $field );
			?>
			<tr>
				<th scope="row" class="titledesc"><?php echo esc_html( $field['title'] ); ?> <?php echo wp_kses_post( $description['tooltip_html'] ); ?></th>
				<td class="forminp forminp-faq">
					<?php
					echo self::get_field_html( $field['id'], get_option( $field['id'], array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the function.
					echo wp_kses_post( $description['description'] );
					?>
				</td>
			</tr>
			<?php
		}

		/**
		 * Sanitize the settings field. WooCommerce would remove the HTML from the answers.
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
		public static function sanitize_settings_field( $value, $option, $raw_value ) {
			return ( isset( $option['type'] ) && 'alg_wc_pt_faq' === $option['type'] ? self::sanitize_rows( $raw_value ) : $value );
		}

		/**
		 * Enqueue the script and the style of the tab fields: type, questions, AI. For the settings and the product box.
		 *
		 * @version 2.0.0
		 * @since   2.0.0
		 */
		public static function enqueue_editor() {
			$url  = alg_wc_product_tabs()->plugin_url() . '/assets/';
			$path = alg_wc_product_tabs()->plugin_path() . '/assets/';
			$ver  = alg_wc_product_tabs()->version . '.';
			wp_enqueue_style( 'alg-wc-product-tabs-editor', $url . 'css/alg-wc-product-tabs-editor.css', array(), $ver . filemtime( $path . 'css/alg-wc-product-tabs-editor.css' ) );
			wp_enqueue_script( 'alg-wc-product-tabs-editor', $url . 'js/alg-wc-product-tabs-editor.js', array( 'jquery' ), $ver . filemtime( $path . 'js/alg-wc-product-tabs-editor.js' ), true );
			wp_localize_script(
				'alg-wc-product-tabs-editor',
				'alg_wc_pt_editor',
				array(
					'row'     => self::get_row_html( '__name__', '__n__' ),
					'nonce'   => wp_create_nonce( 'alg_wc_pt_ai' ),
					'replace' => __( 'Replace the text that is in this tab now?', 'product-tabs-for-woocommerce' ),
					'writing' => __( 'Writing...', 'product-tabs-for-woocommerce' ),
					'check'   => __( 'Read the text before you save it.', 'product-tabs-for-woocommerce' ),
					'fill'    => __( 'This text has parts to fill in: look for "[fill in: ...]". Shoppers would see them.', 'product-tabs-for-woocommerce' ),
					'save'    => __( 'A tab still has parts to fill in: "[fill in: ...]". Shoppers would see them. Save anyway?', 'product-tabs-for-woocommerce' ),
					'error'   => __( 'Something went wrong. Please try again.', 'product-tabs-for-woocommerce' ),
				)
			);
		}
	}

endif;
