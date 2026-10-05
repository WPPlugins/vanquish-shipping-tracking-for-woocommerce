<?php
/**
 * The tracking column of the admin orders list.
 *
 * @package Vanquish\ShippingTracking\Admin
 */

namespace Vanquish\ShippingTracking\Admin;

use Vanquish\ShippingTracking\Com\Messages;
use Vanquish\ShippingTracking\Com\ShippingProgress;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Shows the tracking of each order in the orders list, as one card per shipment
 * (status, carrier, clickable tracking number, dispatch date), with an
 * order-wide line on top when there are several parcels.
 *
 * It reads the shipments through Com\ShippingProgress, so an order split across
 * several carriers shows one card per parcel, and premium monitoring shows the
 * carrier's status, without this class knowing anything about either.
 *
 * Both storage engines are covered: WooCommerce fires different hooks for the
 * classic (posts) list table and for the HPOS one.
 */
class OrderListColumn {

	/**
	 * Column id.
	 */
	const COLUMN = 'vanstr_tracking';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// HPOS orders list.
		add_filter( 'woocommerce_shop_order_list_table_columns', array( $this, 'add_column' ) );
		add_action( 'woocommerce_shop_order_list_table_custom_column', array( $this, 'render_hpos' ), 10, 2 );

		// Classic (posts) orders list.
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_classic' ), 10, 2 );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * The card styles. Enqueued here rather than relying on another class doing
	 * it, so the column always brings its own look.
	 *
	 * @return void
	 */
	public function enqueue() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || false === strpos( (string) $screen->id, 'order' ) ) {
			return;
		}

		wp_enqueue_style(
			'vanstr-admin',
			VANSTR_URL . 'assets/css/vanstr-admin.css',
			array(),
			VANSTR_VERSION
		);
	}

	/**
	 * Add the column, just before the order actions.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}

		$new = array();

		foreach ( $columns as $key => $label ) {
			if ( 'wc_actions' === $key ) {
				$new[ self::COLUMN ] = __( 'Tracking', 'vanquish-shipping-tracking-for-woocommerce' );
			}

			$new[ $key ] = $label;
		}

		// No actions column (unusual): just append.
		if ( ! isset( $new[ self::COLUMN ] ) ) {
			$new[ self::COLUMN ] = __( 'Tracking', 'vanquish-shipping-tracking-for-woocommerce' );
		}

		return $new;
	}

	/**
	 * Render the column on the HPOS list.
	 *
	 * @param string    $column Column id.
	 * @param \WC_Order $order  Order.
	 * @return void
	 */
	public function render_hpos( $column, $order ) {
		if ( self::COLUMN !== $column ) {
			return;
		}

		$this->render( $order );
	}

	/**
	 * Render the column on the classic list.
	 *
	 * @param string $column   Column id.
	 * @param int    $order_id Order id.
	 * @return void
	 */
	public function render_classic( $column, $order_id ) {
		if ( self::COLUMN !== $column ) {
			return;
		}

		$this->render( wc_get_order( $order_id ) );
	}

	/**
	 * One card per shipment.
	 *
	 * @param \WC_Order|false $order Order.
	 * @return void
	 */
	private function render( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$progress  = ( new ShippingProgress() )->for_order( $order );
		$shipments = $progress['shipments'];

		if ( 0 === $progress['total'] ) {
			echo '<span class="vanstr-track-cards__empty">&ndash;</span>';
			return;
		}

		$messages = new Messages();

		echo '<div class="vanstr-track-cards">';

		$this->render_summary( $progress );

		foreach ( $shipments as $shipment ) {
			$carrier = isset( $shipment['carrier_name'] ) ? (string) $shipment['carrier_name'] : '';
			$number  = isset( $shipment['number'] ) ? (string) $shipment['number'] : '';
			$url     = isset( $shipment['url'] ) ? (string) $shipment['url'] : '';
			$date    = isset( $shipment['dispatch_date'] ) ? (string) $shipment['dispatch_date'] : '';

			echo '<div class="vanstr-track-card">';

			self::render_status( $shipment['status'] );

			if ( '' !== $carrier ) {
				echo '<span class="vanstr-track-card__carrier">' . esc_html( $carrier ) . '</span>';
			}

			if ( '' !== $number ) {
				if ( '' !== $url ) {
					printf(
						'<a class="vanstr-track-card__number" href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
						esc_url( $url ),
						esc_html( $number )
					);
				} else {
					echo '<span class="vanstr-track-card__number">' . esc_html( $number ) . '</span>';
				}
			}

			if ( '' !== $date ) {
				printf(
					'<span class="vanstr-track-card__date">%s</span>',
					esc_html(
						sprintf(
							/* translators: %s: dispatch date. */
							__( 'On: %s', 'vanquish-shipping-tracking-for-woocommerce' ),
							$messages->format_date( $date )
						)
					)
				);
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * The order-wide line above the cards.
	 *
	 * Only where it adds something: with a single shipment its own badge already
	 * says it all, so the line appears with several parcels, with products left
	 * out of every shipment, or with parcels prepared but none shipped yet.
	 *
	 * @param array $progress ShippingProgress::for_order() result.
	 * @return void
	 */
	private function render_summary( array $progress ) {
		$summary = $progress['summary'];
		$total   = (int) $progress['total'];
		$shipped = (int) $progress['shipped'];

		if ( $total < 2 && ShippingProgress::PARTIALLY_SHIPPED !== $summary && ! empty( $progress['shipments'] ) ) {
			return;
		}

		if ( ShippingProgress::PARTIALLY_SHIPPED === $summary && $shipped === $total ) {
			$detail = __( 'Some products are in no shipment', 'vanquish-shipping-tracking-for-woocommerce' );
		} elseif ( ShippingProgress::PARTIALLY_SHIPPED === $summary ) {
			/* translators: 1: parcels with a tracking number, 2: all parcels. */
			$detail = sprintf( __( '%1$d of %2$d parcels shipped', 'vanquish-shipping-tracking-for-woocommerce' ), $shipped, $total );
		} elseif ( ShippingProgress::NOT_SHIPPED === $summary ) {
			/* translators: %d: parcels prepared without a tracking number. */
			$detail = sprintf( _n( '%d parcel to ship', '%d parcels to ship', $total, 'vanquish-shipping-tracking-for-woocommerce' ), $total );
		} else {
			/* translators: %d: number of parcels. */
			$detail = sprintf( _n( '%d parcel', '%d parcels', $total, 'vanquish-shipping-tracking-for-woocommerce' ), $total );
		}

		echo '<div class="vanstr-track-summary">';
		self::render_status( $summary );
		echo '<span class="vanstr-track-summary__detail">' . esc_html( $detail ) . '</span>';
		echo '</div>';
	}

	/**
	 * A status badge.
	 *
	 * @param string $status Status.
	 * @return void
	 */
	private static function render_status( $status ) {
		printf(
			'<span class="vanstr-status vanstr-status--%1$s">%2$s</span>',
			esc_attr( ShippingProgress::tone( $status ) ),
			esc_html( ShippingProgress::label( $status ) )
		);
	}
}
