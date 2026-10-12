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
 * Shows the tracking of each order in the orders list: one box per order, two
 * lines per shipment (status and carrier, clickable tracking number and
 * dispatch date), and an order-wide line on top when it adds something.
 *
 * It reads the shipments through Com\ShippingProgress, so an order split across
 * several carriers shows one entry per parcel, and premium monitoring shows the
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
	 * The column styles. Enqueued here rather than relying on another class doing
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
	 * One box per order: an order-wide line when it says something the parcels
	 * below do not, then two lines per shipment (status and carrier, tracking
	 * number and dispatch date).
	 *
	 * Kept narrow on purpose: the orders table does not scroll sideways, so a
	 * wide column squeezes every other one. The number is cut with an ellipsis
	 * and shown in full on hover.
	 *
	 * @param \WC_Order|false $order Order.
	 * @return void
	 */
	private function render( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$progress = ( new ShippingProgress() )->for_order( $order );

		if ( 0 === $progress['total'] ) {
			printf(
				'<span class="vanstr-trk-empty">%1$s &middot; <a href="%2$s">%3$s</a></span>',
				esc_html__( 'No tracking yet', 'vanquish-shipping-tracking-for-woocommerce' ),
				esc_url( $order->get_edit_order_url() ),
				esc_html__( 'Add tracking', 'vanquish-shipping-tracking-for-woocommerce' )
			);
			return;
		}

		echo '<div class="vanstr-trk">';

		$this->render_summary( $progress );

		foreach ( $progress['shipments'] as $shipment ) {
			$carrier = isset( $shipment['carrier_name'] ) ? (string) $shipment['carrier_name'] : '';
			$number  = isset( $shipment['number'] ) ? (string) $shipment['number'] : '';
			$url     = isset( $shipment['url'] ) ? (string) $shipment['url'] : '';
			$date    = isset( $shipment['dispatch_date'] ) ? (string) $shipment['dispatch_date'] : '';

			printf( '<div class="vanstr-trk__parcel vanstr-trk__parcel--%s">', esc_attr( ShippingProgress::tone( $shipment['status'] ) ) );

			echo '<div class="vanstr-trk__line"><span class="vanstr-trk__dot"></span>';
			echo '<span class="vanstr-trk__status">' . esc_html( ShippingProgress::label( $shipment['status'] ) ) . '</span>';

			if ( '' !== $carrier ) {
				echo '<span class="vanstr-trk__carrier">&middot; ' . esc_html( $carrier ) . '</span>';
			}

			echo '</div>';

			if ( '' !== $number || '' !== $date ) {
				echo '<div class="vanstr-trk__line vanstr-trk__line--detail">';

				if ( '' !== $number && '' !== $url ) {
					printf(
						'<a class="vanstr-trk__number" href="%1$s" target="_blank" rel="noopener noreferrer" title="%2$s">%3$s</a>',
						esc_url( $url ),
						esc_attr( $number ),
						esc_html( $number )
					);
				} elseif ( '' !== $number ) {
					printf( '<span class="vanstr-trk__number" title="%1$s">%2$s</span>', esc_attr( $number ), esc_html( $number ) );
				}

				if ( '' !== $date ) {
					printf(
						'<span class="vanstr-trk__date" title="%1$s">%2$s</span>',
						/* translators: %s: dispatch date. */
						esc_attr( sprintf( __( 'Dispatched on %s', 'vanquish-shipping-tracking-for-woocommerce' ), ( new Messages() )->format_date( $date ) ) ),
						esc_html( self::short_date( $date ) )
					);
				}

				echo '</div>';
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * The order-wide line on top of the box.
	 *
	 * Only when it says something the parcels below do not: some are not shipped
	 * yet, products were left out of every shipment, or some have arrived and
	 * others have not. Two parcels that are both "Shipped" need no line.
	 *
	 * @param array $progress ShippingProgress::for_order() result.
	 * @return void
	 */
	private function render_summary( array $progress ) {
		$summary   = $progress['summary'];
		$total     = (int) $progress['total'];
		$shipped   = (int) $progress['shipped'];
		$delivered = (int) $progress['delivered'];
		$rows      = count( $progress['shipments'] );

		if ( ShippingProgress::PARTIALLY_SHIPPED === $summary && $shipped === $total ) {
			$text = __( 'Some products are in no shipment', 'vanquish-shipping-tracking-for-woocommerce' );
		} elseif ( ShippingProgress::PARTIALLY_SHIPPED === $summary ) {
			/* translators: 1: parcels with a tracking number, 2: all parcels. */
			$text = sprintf( __( '%1$d of %2$d parcels shipped', 'vanquish-shipping-tracking-for-woocommerce' ), $shipped, $total );
		} elseif ( ShippingProgress::NOT_SHIPPED === $summary && ( $total > 1 || 0 === $rows ) ) {
			/* translators: %d: parcels prepared without a tracking number. */
			$text = sprintf( _n( '%d parcel to ship', '%d parcels to ship', $total, 'vanquish-shipping-tracking-for-woocommerce' ), $total );
		} elseif ( $delivered > 0 && $delivered < $total ) {
			/* translators: 1: parcels delivered, 2: all parcels. */
			$text = sprintf( __( '%1$d of %2$d parcels delivered', 'vanquish-shipping-tracking-for-woocommerce' ), $delivered, $total );
		} else {
			return;
		}

		// One segment per parcel, in the colour of its status; the parcels not
		// shipped yet come last, in grey.
		$segments = array();

		foreach ( $progress['shipments'] as $shipment ) {
			$segments[] = ShippingProgress::tone( $shipment['status'] );
		}

		$segments = array_slice( array_pad( $segments, $total, 'muted' ), 0, 12 );

		echo '<div class="vanstr-trk__summary"><span class="vanstr-trk__bar" aria-hidden="true">';

		foreach ( $segments as $tone ) {
			printf( '<i class="vanstr-trk__seg vanstr-trk__seg--%s"></i>', esc_attr( $tone ) );
		}

		echo '</span><span class="vanstr-trk__summary-text">' . esc_html( $text ) . '</span></div>';
	}

	/**
	 * The dispatch date, short enough to share a line with the number: "Sep 30",
	 * with the year only when it is not the current one.
	 *
	 * @param string $date Y-m-d.
	 * @return string
	 */
	private static function short_date( $date ) {
		$timestamp = strtotime( $date );

		if ( ! $timestamp ) {
			return $date;
		}

		if ( gmdate( 'Y', $timestamp ) === gmdate( 'Y' ) ) {
			/* translators: short date in the orders list, as a PHP date() format: month and day. */
			$format = __( 'M j', 'vanquish-shipping-tracking-for-woocommerce' );
		} else {
			/* translators: short date in the orders list, as a PHP date() format: month, day and year. */
			$format = __( 'M j, Y', 'vanquish-shipping-tracking-for-woocommerce' );
		}

		return wp_date( $format, $timestamp );
	}
}
