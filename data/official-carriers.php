<?php
/**
 * The carriers of the official WooCommerce Shipment Tracking extension (2.7.8).
 *
 * Used to read its tracking: the orders it stored, which the migration converts,
 * and the carrier names the services built for its API send us. Each entry has
 * the extension's own tracking link, in our custom-company placeholder format
 * (%s = tracking number, %post_code, %country_code), and the matching slug of
 * our catalogue, reviewed by hand ('' when there is none).
 *
 * Keys are the extension's display names. It stores a carrier either by that
 * name or by its sanitize_title(), so lookups compare a normalised form of both.
 *
 * @package Vanquish\ShippingTracking
 */

defined( 'ABSPATH' ) || exit;

return array(
	'Aramex' => array( 'slug' => 'aramex', 'url' => 'https://www.aramex.com/track/track-results-new?ShipmentNumber=%s' ),
	'Australia Post' => array( 'slug' => 'australia-post', 'url' => 'https://auspost.com.au/mypost/track/#/details/%s' ),
	'Fastway Couriers' => array( 'slug' => 'fastway-au', 'url' => 'https://www.fastway.com.au/tools/track/?l=%s' ),
	'Aramex Australia' => array( 'slug' => 'fastway-au', 'url' => 'https://www.aramex.com.au/tools/track?l=%s' ),
	'post.at' => array( 'slug' => 'austria-post', 'url' => 'https://www.post.at/sv/sendungsdetails?snr=%s' ),
	'dhl.at' => array( 'slug' => 'dhl', 'url' => 'https://www.dhl.at/content/at/de/express/sendungsverfolgung.html?brand=DHL&AWB=%s' ),
	'DPD.at' => array( 'slug' => 'mydpd', 'url' => 'https://tracking.dpd.de/parcelstatus?locale=de_AT&query=%s' ),
	'Correios' => array( 'slug' => 'brazil-correios', 'url' => 'http://websro.correios.com.br/sro_bin/txect01$.QueryList?P_LINGUA=001&P_TIPO=001&P_COD_UNI=%s' ),
	'bpost' => array( 'slug' => 'belgium-post', 'url' => 'https://track.bpost.be/btr/web/#/search?itemCode=%s&postalCode=%post_code' ),
	'Canada Post' => array( 'slug' => 'canada-post', 'url' => 'https://www.canadapost-postescanada.ca/track-reperage/en#/resultList?searchFor=%s' ),
	'Purolator' => array( 'slug' => 'purolator', 'url' => 'https://www.purolator.com/purolator/ship-track/tracking-summary.page?pin=%s' ),
	'PPL.cz' => array( 'slug' => 'ppl-cz', 'url' => 'https://www.ppl.cz/main2.aspx?cls=Package&idSearch=%s' ),
	'Česká pošta' => array( 'slug' => 'czech-post', 'url' => 'https://www.postaonline.cz/trackandtrace/-/zasilka/cislo?parcelNumbers=%s' ),
	'DHL.cz' => array( 'slug' => 'dhl', 'url' => 'https://www.dhl.cz/cs/express/sledovani_zasilek.html?AWB=%s' ),
	'DPD.cz' => array( 'slug' => 'dpd-cz', 'url' => 'https://tracking.dpd.de/parcelstatus?locale=cs_CZ&query=%s' ),
	'Itella' => array( 'slug' => 'finland-posti', 'url' => 'https://www.posti.fi/itemtracking/posti/search_by_shipment_id?lang=en&ShipmentId=%s' ),
	'Colissimo' => array( 'slug' => 'colissimo', 'url' => 'https://www.laposte.fr/outils/suivre-vos-envois?code=%s' ),
	'DHL Intraship (DE)' => array( 'slug' => 'dhl-germany', 'url' => 'https://www.dhl.de/de/privatkunden/pakete-empfangen/verfolgen.html?lang=de&idc=%s&rfn=&extendedSearch=true' ),
	'Hermes' => array( 'slug' => 'hermes-de', 'url' => 'https://www.myhermes.de/empfangen/sendungsverfolgung/sendungsinformation/#%s' ),
	'Deutsche Post DHL' => array( 'slug' => 'dhl-germany', 'url' => 'https://www.dhl.de/de/privatkunden/pakete-empfangen/verfolgen.html?lang=de&idc=%s' ),
	'UPS Germany' => array( 'slug' => 'ups', 'url' => 'https://wwwapps.ups.com/WebTracking?sort_by=status&tracknums_displayed=1&TypeOfInquiryNumber=T&loc=de_DE&InquiryNumber1=%s' ),
	'DPD.de' => array( 'slug' => 'dpd-de', 'url' => 'https://tracking.dpd.de/parcelstatus?query=%s&locale=en_DE' ),
	'DPD.ie' => array( 'slug' => 'dpd-ireland', 'url' => 'https://dpd.ie/tracking?deviceType=5&consignmentNumber=%s' ),
	'An Post' => array( 'slug' => 'an-post', 'url' => 'https://track.anpost.ie/TrackingResults.aspx?rtt=1&items=%s' ),
	'BRT (Bartolini)' => array( 'slug' => 'bartolini', 'url' => 'https://vas.brt.it/vas/sped_det_show.hsm?Nspediz=%s' ),
	'DHL Express' => array( 'slug' => 'dhl', 'url' => 'https://www.dhl.it/it/express/ricerca.html?AWB=%s&brand=DHL' ),
	'DTDC' => array( 'slug' => 'dtdc', 'url' => 'https://www.dtdc.in/tracking/tracking_results.asp?Ttype=awb_no&strCnno=%s&TrkType2=awb_no' ),
	'PostNL' => array( 'slug' => 'postnl-3s', 'url' => 'https://postnl.nl/tracktrace/?B=%s&P=%post_code&D=%country_code&T=C' ),
	'DPD.NL' => array( 'slug' => 'dpd-nl', 'url' => 'https://tracking.dpd.de/status/en_US/parcel/%s' ),
	'UPS Netherlands' => array( 'slug' => 'ups', 'url' => 'https://wwwapps.ups.com/WebTracking?sort_by=status&tracknums_displayed=1&TypeOfInquiryNumber=T&loc=nl_NL&InquiryNumber1=%s' ),
	'Courier Post' => array( 'slug' => 'courierpost', 'url' => 'https://trackandtrace.courierpost.co.nz/Search/%s' ),
	'NZ Post' => array( 'slug' => 'new-zealand-post', 'url' => 'https://www.nzpost.co.nz/tools/tracking?trackid=%s' ),
	'Aramex New Zealand' => array( 'slug' => 'aramex-nz', 'url' => 'https://www.aramex.co.nz/tools/track?l=%s' ),
	'PBT Couriers' => array( 'slug' => 'pbt', 'url' => 'http://www.pbt.com/nick/results.cfm?ticketNo=%s' ),
	'InPost' => array( 'slug' => 'inpost-paczkomaty', 'url' => 'https://inpost.pl/sledzenie-przesylek?number=%s' ),
	'DPD.PL' => array( 'slug' => 'dpd-poland', 'url' => 'https://tracktrace.dpd.com.pl/parcelDetails?p1=%s' ),
	'Poczta Polska' => array( 'slug' => 'poczta-polska', 'url' => 'https://emonitoring.poczta-polska.pl/?numer=%s' ),
	'Fan Courier' => array( 'slug' => 'fan-courier', 'url' => 'https://www.fancourier.ro/awb-tracking/?tracking=%s' ),
	'DPD Romania' => array( 'slug' => '', 'url' => 'https://tracking.dpd.de/parcelstatus?query=%s&locale=ro_RO' ),
	'Urgent Cargus' => array( 'slug' => 'cargus', 'url' => 'https://app.urgentcargus.ro/Private/Tracking.aspx?CodBara=%s' ),
	'SAPO' => array( 'slug' => 'south-africa-post', 'url' => 'http://sms.postoffice.co.za/TrackingParcels/Parcel.aspx?id=%s' ),
	'Fastway' => array( 'slug' => 'fastway-za', 'url' => 'https://fastway.co.za/our-services/track-your-parcel?l=%s' ),
	'EPX' => array( 'slug' => '', 'url' => 'https://epx.pperfect.com/?w=%s' ),
	'PostNord Sverige AB' => array( 'slug' => 'sweden-posten', 'url' => 'https://portal.postnord.com/tracking/details/%s' ),
	'DHL.se' => array( 'slug' => 'dhl', 'url' => 'https://www.dhl.com/se-sv/home/tracking.html?submit=1&tracking-id=%s' ),
	'Bring.se' => array( 'slug' => 'bring', 'url' => 'https://tracking.bring.se/tracking/%s' ),
	'UPS.se' => array( 'slug' => 'ups', 'url' => 'https://www.ups.com/track?loc=sv_SE&tracknum=%s&requester=WT/' ),
	'DB Schenker' => array( 'slug' => 'dbschenker', 'url' => 'http://privpakportal.schenker.nu/TrackAndTrace/packagesearch.aspx?packageId=%s' ),
	'DHL' => array( 'slug' => 'dhl', 'url' => 'https://www.dhl.com/content/g0/en/express/tracking.shtml?brand=DHL&AWB=%s' ),
	'DPD.co.uk' => array( 'slug' => 'dpd-uk', 'url' => 'https://www.dpd.co.uk/apps/tracking/?reference=%s#results' ),
	'DPD Local' => array( 'slug' => 'dpd-uk', 'url' => 'https://apis.track.dpdlocal.co.uk/v1/track?postcode=%post_code&parcel=%s' ),
	'EVRi' => array( 'slug' => 'hermes-uk', 'url' => 'https://www.evri.com/track/parcel/%s' ),
	'EVRi (international)' => array( 'slug' => 'hermes-uk', 'url' => 'https://international.evri.com/tracking/%s' ),
	'ParcelForce' => array( 'slug' => 'parcel-force', 'url' => 'https://www7.parcelforce.com/track-trace?trackNumber=%s' ),
	'Royal Mail' => array( 'slug' => 'royal-mail', 'url' => 'https://www.royalmail.com/track-your-item?trackNumber=%s' ),
	'TNT Express (consignment)' => array( 'slug' => 'tnt-uk', 'url' => 'https://www.tnt.com/express/en_gb/site/shipping-tools/tracking.html?searchType=con&cons=%s' ),
	'TNT Express (reference)' => array( 'slug' => 'tnt-uk', 'url' => 'https://www.tnt.com/express/en_gb/site/shipping-tools/tracking.html?searchType=ref&cons=%s' ),
	'DHL Parcel UK' => array( 'slug' => 'dhl-uk', 'url' => 'https://track.dhlparcel.co.uk/?con=%s' ),
	'DHL US' => array( 'slug' => 'dhl', 'url' => 'https://www.logistics.dhl/us-en/home/tracking/tracking-ecommerce.html?tracking-id=%s' ),
	'DHL eCommerce' => array( 'slug' => 'dhlglobalmail', 'url' => 'https://webtrack.dhlecs.com/orders?trackingNumber=%s' ),
	'Fedex' => array( 'slug' => 'fedex', 'url' => 'https://www.fedex.com/apps/fedextrack/?action=track&action=track&tracknumbers=%s' ),
	'FedEx Sameday' => array( 'slug' => 'fedex', 'url' => 'https://www.fedexsameday.com/fdx_dotracking_ua.aspx?tracknum=%s' ),
	'GlobalPost' => array( 'slug' => 'goglobalpost', 'url' => 'https://www.goglobalpost.com/track-detail/?t=%s' ),
	'OnTrac' => array( 'slug' => 'ontrac', 'url' => 'https://www.ontrac.com/tracking/?number=%s' ),
	'UPS' => array( 'slug' => 'ups', 'url' => 'https://www.ups.com/track?loc=en_US&tracknum=%s' ),
	'USPS' => array( 'slug' => 'usps', 'url' => 'https://tools.usps.com/tracking/%s' ),
);
