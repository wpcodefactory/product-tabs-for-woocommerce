/**
 * Product Tabs for WooCommerce: tab type, questions and "Write with AI". For the settings and the product box.
 *
 * @version 2.0.0
 * @since   2.0.0
 */
( function ( $ ) {
	var data = window.alg_wc_pt_editor,
		prefix = 'alg_custom_product_tabs_',
		spark = '<svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2l1.9 5.6 5.6 1.9-5.6 1.9L12 17l-1.9-5.6-5.6-1.9 5.6-1.9L12 2zm7 12l.9 2.6 2.6.9-2.6.9L19 21l-.9-2.6-2.6-.9 2.6-.9L19 14z"/></svg>',
		next = 1000;

	function field( name, key ) {
		return $( document.getElementById( prefix + name + '_' + key ) );
	}

	function editor( key ) {
		var e = window.tinymce && window.tinymce.get( prefix + 'content_' + key );
		return e && ! e.isHidden() ? e : null;
	}

	function getText( key ) {
		var e = editor( key );
		return e ? e.getContent() : field( 'content', key ).val() || '';
	}

	function setText( key, text ) {
		var e = editor( key );
		if ( e ) {
			e.setContent( text );
		}
		field( 'content', key ).val( text ).trigger( 'change' );
	}

	// Rows.
	function addRow( $field, row ) {
		var html = data.row.replace( /__name__/g, $field.data( 'name' ) ).replace( /__n__/g, next++ ),
			$row = $( html ).appendTo( $field.find( '.alg-wc-pt-faq-rows' ) );
		if ( row ) {
			$row.find( 'input' ).val( row.q );
			$row.find( 'textarea' ).val( row.a );
		}
		$row.find( 'input' ).trigger( 'change' );
		return $row;
	}

	$( document ).on( 'click', '.alg-wc-pt-faq-add', function () {
		addRow( $( this ).closest( '.alg-wc-pt-faq-field' ) ).find( 'input' ).trigger( 'focus' );
	} );
	$( document ).on( 'click', '.alg-wc-pt-faq-remove', function () {
		var $row = $( this ).closest( '.alg-wc-pt-faq-row' ),
			$add = $row.closest( '.alg-wc-pt-faq-field' ).find( '.alg-wc-pt-faq-add' );
		$row.find( 'input' ).trigger( 'change' );
		$row.remove();
		$add.trigger( 'focus' );
	} );
	$( document ).on( 'click', '.alg-wc-pt-faq-up', function () {
		var $row = $( this ).closest( '.alg-wc-pt-faq-row' );
		$row.insertBefore( $row.prev() ).find( 'input' ).trigger( 'change' ).trigger( 'focus' );
	} );

	// Type: show the field that belongs to it.
	function showType( select ) {
		var key = select.id.replace( prefix + 'type_', '' ),
			isFaq = 'faq' === select.value;
		field( 'content', key ).closest( 'tr' ).toggle( ! isFaq );
		field( 'faq', key ).closest( 'tr' ).toggle( isFaq );
		$( document.getElementById( 'alg_custom_product_tabs_global_faq_sets_' + key.replace( 'global_', '' ) ) ).closest( 'tr' ).toggle( isFaq );
	}

	// Parts to fill in.
	function hasFill( select ) {
		var key = select.id.replace( prefix + 'type_', '' ),
			text = 'faq' === select.value ? field( 'faq', key ).find( 'input, textarea' ).map( function () {
				return this.value;
			} ).get().join( ' ' ) : getText( key );
		return /\[fill in:/i.test( text );
	}

	function status( $status, text, isError ) {
		$status.toggleClass( 'is-error', !! isError ).text( text );
	}

	$( function () {
		var $types = $( 'select[id^="' + prefix + 'type_"]' );

		$types.each( function () {
			showType( this );
			if ( hasFill( this ) ) {
				$( '<p class="alg-wc-pt-fill"></p>' ).text( data.fill ).appendTo( $( this ).closest( 'td' ) );
			}
		} ).on( 'change', function () {
			showType( this );
		} );

		$( '.alg-wc-pt-ai-button' ).prepend( spark );

		// WooCommerce and WordPress submit the form after this.
		$types.closest( 'form' ).on( 'submit', function ( event ) {
			if ( $types.filter( function () {
				return hasFill( this );
			} ).length && ! window.confirm( data.save ) ) {
				event.preventDefault();
				event.stopImmediatePropagation();
				$( this ).find( '.spinner' ).removeClass( 'is-active' );
				$( this ).find( ':submit' ).removeClass( 'disabled' );
				$( 'button.woocommerce-save-button' ).removeClass( 'is-busy' );
			}
		} );
	} );

	// AI.
	$( document ).on( 'click', 'button.alg-wc-pt-ai-button', function () {
		var $panel = $( this ).next( '.alg-wc-pt-ai-panel' ),
			isHidden = $panel.prop( 'hidden' );
		$panel.prop( 'hidden', ! isHidden );
		$( this ).attr( 'aria-expanded', isHidden );
		if ( isHidden ) {
			$panel.find( 'select' ).trigger( 'focus' );
		}
	} );

	$( document ).on( 'click', '.alg-wc-pt-ai-write', function () {
		var $button = $( this ),
			$panel = $button.closest( '.alg-wc-pt-ai-panel' ),
			$status = $panel.next( '.alg-wc-pt-ai-status' ),
			key = $panel.data( 'key' ),
			type = field( 'type', key ).val();

		if ( 'faq' !== type && '' !== $.trim( getText( key ) ) && ! window.confirm( data.replace ) ) {
			return;
		}
		$button.prop( 'disabled', true );
		status( $status, data.writing );
		$.post( window.ajaxurl, {
			action: 'alg_wc_pt_ai_write',
			nonce: data.nonce,
			type: type,
			topic: $panel.find( '.alg-wc-pt-ai-topic' ).val(),
			notes: $panel.find( '.alg-wc-pt-ai-notes' ).val(),
			title: field( 'title', key ).val(),
			product_id: 0 === key.indexOf( 'local_' ) ? $( '#post_ID' ).val() : 0
		} ).done( function ( r ) {
			if ( ! r || ! r.success ) {
				status( $status, r && r.data && r.data.message ? r.data.message : data.error, true );
				return;
			}
			if ( 'faq' === type ) {
				$.each( r.data.rows, function () {
					addRow( field( 'faq', key ), this );
				} );
			} else {
				setText( key, r.data.text );
			}
			status( $status, data.check + ( hasFill( field( 'type', key )[ 0 ] ) ? ' ' + data.fill : '' ) );
			$panel.prop( 'hidden', true );
		} ).fail( function ( x ) {
			status( $status, x.responseJSON && x.responseJSON.data && x.responseJSON.data.message ? x.responseJSON.data.message : data.error, true );
		} ).always( function () {
			$button.prop( 'disabled', false );
		} );
	} );
}( jQuery ) );
