<?php
/**
 * Direct tracking links applied over the bundled catalogue (data/couriers.csv).
 *
 * For these carriers the catalogue, regenerated from TrackingMore at every
 * release, only links to the carrier home page, where the customer has to type
 * the number in again. The official WooCommerce Shipment Tracking extension
 * (2.7.8) has links that open the parcel itself; each was checked on
 * 2026-09-30 to still answer and keep the number (the DPD ones go through a
 * data-protection page that already shows the parcel). Links that were dead or
 * dropped the number (PBT, Correios, Cargus, South African Post Office) are left
 * out: the catalogue link is no worse.
 *
 * Kept apart from couriers.csv so a catalogue refresh cannot undo them.
 * Placeholders are the catalogue ones: {tn} tracking number, {tpc} postcode.
 *
 * @package Vanquish\ShippingTracking
 */

defined( 'ABSPATH' ) || exit;

return array(
	'austria-post' => 'https://www.post.at/sv/sendungsdetails?snr={tn}', // post.at
	'mydpd' => 'https://tracking.dpd.de/parcelstatus?locale=de_AT&query={tn}', // DPD.at
	'belgium-post' => 'https://track.bpost.be/btr/web/#/search?itemCode={tn}&postalCode={tpc}', // bpost
	'ppl-cz' => 'https://www.ppl.cz/main2.aspx?cls=Package&idSearch={tn}', // PPL.cz
	'finland-posti' => 'https://www.posti.fi/itemtracking/posti/search_by_shipment_id?lang=en&ShipmentId={tn}', // Itella
	'dpd-de' => 'https://tracking.dpd.de/parcelstatus?query={tn}&locale=en_DE', // DPD.de
	'an-post' => 'https://track.anpost.ie/TrackingResults.aspx?rtt=1&items={tn}', // An Post
	'dpd-nl' => 'https://tracking.dpd.de/status/en_US/parcel/{tn}', // DPD.NL
	'new-zealand-post' => 'https://www.nzpost.co.nz/tools/tracking?trackid={tn}', // NZ Post
	'dpd-poland' => 'https://tracktrace.dpd.com.pl/parcelDetails?p1={tn}', // DPD.PL
	'fan-courier' => 'https://www.fancourier.ro/awb-tracking/?tracking={tn}', // Fan Courier
	'fastway-za' => 'https://fastway.co.za/our-services/track-your-parcel?l={tn}', // Fastway
	'parcel-force' => 'https://www7.parcelforce.com/track-trace?trackNumber={tn}', // ParcelForce
	'dhl-uk' => 'https://track.dhlparcel.co.uk/?con={tn}', // DHL Parcel UK
	'dhlglobalmail' => 'https://webtrack.dhlecs.com/orders?trackingNumber={tn}', // DHL eCommerce
);
