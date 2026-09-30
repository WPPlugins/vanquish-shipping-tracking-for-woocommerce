<?php
/**
 * REST API compatible with the official WooCommerce Shipment Tracking extension.
 *
 * @package Vanquish\ShippingTracking\Integrations
 */

namespace Vanquish\ShippingTracking\Integrations;

use Vanquish\ShippingTracking\Com\Carriers;
use Vanquish\ShippingTracking\Com\CustomCompanies;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * The shipment-tracking routes of the official WooCommerce Shipment Tracking
 * extension, answered by this plugin.
 *
 * Shipping services, label printers and ERPs are built to write tracking to
 * those routes — they exist on a store only when that extension (or Advanced
 * Shipment Tracking, which copies them) is installed. Offering the same routes,
 * with the same fields, lets those services work with this plugin as they are:
 * the merchant connects them as usual and the tracking shows up in the order,
 * the emails and the customer's order page.
 *
 *   GET    {ns}/orders/{order_id}/shipment-trackings
 *   POST   {ns}/orders/{order_id}/shipment-trackings        tracking_number (required),
 *          tracking_provider, custom_tracking_provider, custom_tracking_link,
 *          date_shipped, replace_tracking
 *   GET    {ns}/orders/{order_id}/shipment-trackings/{id}
 *   DELETE {ns}/orders/{order_id}/shipment-trackings/{id}
 *   GET    {ns}/orders/{order_id}/shipment-trackings/providers
 *   GET    {ns}/shipment-trackings/providers
 *
 * {ns} is every namespace the extension and AST answer on: wc/v1, wc/v2,
 * wc/v3 and wc-shipment-tracking/v3.
 *
 * The routes are registered only when neither of those plugins is active:
 * with one of them installed, the routes are theirs, and two plugins answering
 * the same route would leave each request to whichever registered last.
 *
 * The work is Intake's; this class only speaks the protocol.
 */
class RestController extends \WP_REST_Controller {

	/**
	 * Namespaces the routes answer on.
	 */
	const NAMESPACES = array( 'wc/v1', 'wc/v2', 'wc/v3', 'wc-shipment-tracking/v3' );

	/**
	 * Order route base.
	 */
	const ORDER_BASE = 'orders/(?P<order_id>[\d]+)/shipment-trackings';

	/**
	 * Register the routes, when this site should answer them (rest_api_init).
	 *
	 * Static, and hooked by class name, so this class — which extends a core
	 * class loaded only for REST requests — is not loaded on any other request.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::should_register() ) {
			( new self() )->register_routes();
		}
	}

	/**
	 * Whether the routes should be registered on this site.
	 *
	 * @return bool
	 */
	public static function should_register() {
		$other = class_exists( 'WC_Shipment_Tracking' )
			|| class_exists( 'WC_Advanced_Shipment_Tracking_Actions' )
			|| function_exists( 'ast_get_tracking_items' );

		/**
		 * Whether this plugin answers the shipment-tracking REST routes.
		 *
		 * @param bool $register True unless the official extension or AST is active.
		 */
		return (bool) apply_filters( 'vanstr_rest_register', ! $other );
	}

	/**
	 * Register the routes on every namespace.
	 *
	 * @return void
	 */
	public function register_routes() {
		foreach ( self::NAMESPACES as $namespace ) {
			register_rest_route(
				$namespace,
				'/' . self::ORDER_BASE,
				array(
					array(
						'methods'             => \WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_items' ),
						'permission_callback' => array( $this, 'get_items_permissions_check' ),
					),
					array(
						'methods'             => \WP_REST_Server::CREATABLE,
						'callback'            => array( $this, 'create_item' ),
						'permission_callback' => array( $this, 'create_item_permissions_check' ),
						'args'                => array(
							'tracking_number' => array(
								'required' => true,
							),
						),
					),
				)
			);

			register_rest_route(
				$namespace,
				'/' . self::ORDER_BASE . '/providers',
				array(
					array(
						'methods'             => \WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_providers' ),
						'permission_callback' => '__return_true',
					),
				)
			);

			register_rest_route(
				$namespace,
				'/' . self::ORDER_BASE . '/(?P<id>[a-fA-F0-9]{0,32})',
				array(
					array(
						'methods'             => \WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_item' ),
						'permission_callback' => array( $this, 'get_item_permissions_check' ),
					),
					array(
						'methods'             => \WP_REST_Server::DELETABLE,
						'callback'            => array( $this, 'delete_item' ),
						'permission_callback' => array( $this, 'delete_item_permissions_check' ),
					),
				)
			);

			register_rest_route(
				$namespace,
				'/shipment-trackings/providers',
				array(
					array(
						'methods'             => \WP_REST_Server::READABLE,
						'callback'            => array( $this, 'get_providers' ),
						'permission_callback' => '__return_true',
					),
				)
			);
		}
	}

	// -----------------------------------------------------------------------
	// Permissions — the same checks as the official extension.
	// -----------------------------------------------------------------------

	/**
	 * Read the trackings of orders.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		return $this->can( 'read', 0, 'woocommerce_rest_cannot_view', __( 'Sorry, you cannot list resources.', 'vanquish-shipping-tracking-for-woocommerce' ) );
	}

	/**
	 * Add a tracking.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function create_item_permissions_check( $request ) {
		return $this->can( 'create', 0, 'woocommerce_rest_cannot_create', __( 'Sorry, you are not allowed to create resources.', 'vanquish-shipping-tracking-for-woocommerce' ) );
	}

	/**
	 * Read one tracking.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		return $this->can( 'read', (int) $request['order_id'], 'woocommerce_rest_cannot_view', __( 'Sorry, you cannot view this resource.', 'vanquish-shipping-tracking-for-woocommerce' ) );
	}

	/**
	 * Remove a tracking.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function delete_item_permissions_check( $request ) {
		return $this->can( 'delete', (int) $request['order_id'], 'woocommerce_rest_cannot_delete', __( 'Sorry, you are not allowed to delete this resource.', 'vanquish-shipping-tracking-for-woocommerce' ) );
	}

	/**
	 * WooCommerce's own REST permission check on orders.
	 *
	 * @param string $context  'read', 'create' or 'delete'.
	 * @param int    $order_id Order id (0 for the collection).
	 * @param string $code     Error code.
	 * @param string $message  Error message.
	 * @return true|\WP_Error
	 */
	private function can( $context, $order_id, $code, $message ) {
		$allowed = function_exists( 'wc_rest_check_post_permissions' )
			? wc_rest_check_post_permissions( 'shop_order', $context, $order_id )
			: current_user_can( 'edit_shop_orders' );

		if ( $allowed ) {
			return true;
		}

		return new \WP_Error( $code, $message, array( 'status' => rest_authorization_required_code() ) );
	}

	// -----------------------------------------------------------------------
	// Handlers
	// -----------------------------------------------------------------------

	/**
	 * GET the trackings of an order.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_items( $request ) {
		$order = $this->order( $request );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$data = array();

		foreach ( ( new Intake() )->items( $order ) as $item ) {
			$data[] = $this->prepare_item_for_response( $item + array( 'order_id' => $order->get_id() ), $request )->get_data();
		}

		return rest_ensure_response( $data );
	}

	/**
	 * POST a tracking to an order.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function create_item( $request ) {
		if ( ! empty( $request['tracking_id'] ) ) {
			return new \WP_Error( 'woocommerce_rest_order_shipment_tracking_exists', __( 'Cannot create existing order shipment tracking.', 'vanquish-shipping-tracking-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$order = $this->order( $request );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$intake = new Intake();

		// An AST extension of the protocol: replace what the order has.
		if ( ! empty( $request['replace_tracking'] ) ) {
			foreach ( $intake->items( $order ) as $item ) {
				$intake->remove( $order, $item['tracking_id'] );
			}
		}

		$carrier = (string) $request['custom_tracking_provider'];

		$result = $intake->add(
			$order,
			array(
				'number'  => (string) $request['tracking_number'],
				'carrier' => '' !== trim( $carrier ) ? $carrier : (string) $request['tracking_provider'],
				'link'    => (string) $request['custom_tracking_link'],
				'date'    => $request['date_shipped'],
			),
			'rest'
		);

		if ( 'invalid' === $result['status'] || null === $result['item'] ) {
			return new \WP_Error( 'woocommerce_rest_order_shipment_tracking_invalid', __( 'A tracking number is required.', 'vanquish-shipping-tracking-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$response = $this->prepare_item_for_response( $result['item'] + array( 'order_id' => $order->get_id() ), $request );
		$response->set_status( 201 );

		return $response;
	}

	/**
	 * GET one tracking.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_item( $request ) {
		$order = $this->order( $request );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$item = ( new Intake() )->find( $order, (string) $request['id'] );

		if ( null === $item ) {
			return $this->not_found();
		}

		return $this->prepare_item_for_response( $item + array( 'order_id' => $order->get_id() ), $request );
	}

	/**
	 * DELETE one tracking.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function delete_item( $request ) {
		$order = $this->order( $request );

		if ( is_wp_error( $order ) ) {
			return $order;
		}

		$intake = new Intake();
		$item   = $intake->find( $order, (string) $request['id'] );

		if ( null === $item ) {
			return $this->not_found();
		}

		// Answered with the tracking as it was, like the official extension.
		$response = $this->prepare_item_for_response( $item + array( 'order_id' => $order->get_id() ), $request );

		if ( ! $intake->remove( $order, $item['tracking_id'] ) ) {
			return new \WP_Error( 'woocommerce_rest_cannot_delete_order_shipment_tracking', __( 'The shipment tracking cannot be deleted.', 'vanquish-shipping-tracking-for-woocommerce' ), array( 'status' => 500 ) );
		}

		return $response;
	}

	/**
	 * GET the carriers, in the extension's shape: group => array( name => link ).
	 *
	 * The carriers the shop offers on its order screen (its custom companies,
	 * then its enabled carriers by country), with links written in the
	 * extension's placeholders (%1$s number, %2$s postcode, %3$s country).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_providers( $request ) {
		return rest_ensure_response( self::providers() );
	}

	/**
	 * The carrier list of get_providers().
	 *
	 * @return array
	 */
	public static function providers() {
		$groups = array();

		foreach ( ( new CustomCompanies() )->get_all() as $company ) {
			if ( empty( $company['name'] ) ) {
				continue;
			}

			$groups['Custom'][ (string) $company['name'] ] = strtr(
				isset( $company['url'] ) ? (string) $company['url'] : '',
				array(
					'%post_code'    => '%2$s',
					'%country_code' => '%3$s',
					'%s'            => '%1$s',
				)
			);
		}

		foreach ( ( new Carriers() )->get_enabled() as $carrier ) {
			$group = '' !== $carrier['country'] ? $carrier['country'] : 'Global';
			$link  = preg_replace( '/\*{3,}/', '%1$s', (string) $carrier['tracking_url'] );

			$groups[ $group ][ (string) $carrier['name'] ] = str_ireplace(
				array( '{tn}', '{tpc}', '{tdc_ios2}' ),
				array( '%1$s', '%2$s', '%3$s' ),
				$link
			);
		}

		return $groups;
	}

	/**
	 * A tracking in the extension's response shape.
	 *
	 * @param array            $item    A tracking from Intake::items(), plus order_id.
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function prepare_item_for_response( $item, $request ) {
		$data = array(
			'tracking_id'       => $item['tracking_id'],
			'tracking_provider' => '' !== $item['carrier_name'] ? $item['carrier_name'] : $item['carrier'],
			'tracking_link'     => $item['url'],
			'tracking_number'   => $item['number'],
			'date_shipped'      => $item['dispatch_date'],
		);

		$response = rest_ensure_response( $data );

		/**
		 * The same filter as the official extension, for code written against it.
		 *
		 * @param \WP_REST_Response $response The response.
		 * @param array             $item     The tracking, with order_id,
		 *                                    tracking_number and tracking_provider.
		 * @param \WP_REST_Request  $request  The request.
		 */
		return apply_filters(
			'woocommerce_rest_prepare_order_shipment_tracking',
			$response,
			$data + array( 'order_id' => $item['order_id'] ),
			$request
		);
	}

	/**
	 * The order of a request, or a 404.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WC_Order|\WP_Error
	 */
	private function order( $request ) {
		$order = wc_get_order( (int) $request['order_id'] );

		if ( ! $order instanceof \WC_Order ) {
			return new \WP_Error( 'woocommerce_rest_order_invalid_id', __( 'Invalid order ID.', 'vanquish-shipping-tracking-for-woocommerce' ), array( 'status' => 404 ) );
		}

		return $order;
	}

	/**
	 * The 404 for an unknown tracking id.
	 *
	 * @return \WP_Error
	 */
	private function not_found() {
		return new \WP_Error( 'woocommerce_rest_order_shipment_tracking_invalid_id', __( 'Invalid shipment tracking ID.', 'vanquish-shipping-tracking-for-woocommerce' ), array( 'status' => 404 ) );
	}
}
