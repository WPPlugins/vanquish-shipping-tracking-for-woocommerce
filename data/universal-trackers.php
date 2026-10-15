<?php
/**
 * Universal tracking pages the tracking link can point to (Settings > Tracking link).
 *
 * Free pages of other companies that find the carrier from the tracking number
 * alone. The plugin only builds a link to them: the customer opens it in their
 * browser, and nothing is sent by the site itself.
 *
 * Kept as data so that a service changing its address is a one-line fix here.
 * The first service is the one used until the merchant picks another: Track123,
 * for its plain page. 17TRACK knows more carriers (3,533 against 2,432 in the
 * lists the two publish, read on 2026-10-13) and more languages, at the price
 * of a page crowded with banners and invitations; the difference is in small
 * national posts and regional couriers, not in the carriers most shops use.
 *
 * Each service has:
 *   - name:      how it is shown to the merchant;
 *   - url:       the address, with {lang} and {tn} (the tracking number);
 *   - languages: the codes the service accepts in place of {lang}, as it writes
 *                them. Anything else opens the page in English;
 *   - aliases:   WordPress / WPML / Polylang codes that the service names
 *                differently, lowercase with a dash (zh-tw, not zh_TW).
 *
 * Checked on 2026-10-13:
 *   - 17TRACK answers each code below and sends the ones it does not know
 *     (hr, lv, et, vi, id, ar, he) to /en;
 *   - Track123 answers anything, so its list is the one of the alternate
 *     language links of its own tracking page.
 *
 * @package Vanquish\ShippingTracking
 */

defined( 'ABSPATH' ) || exit;

return array(
	'track123' => array(
		'name'      => 'Track123',
		'url'       => 'https://www.track123.com/{lang}/track?trackNos={tn}',
		'languages' => array( 'en', 'ar', 'cn', 'zhTW', 'cs', 'da', 'de', 'es', 'fi', 'fr', 'it', 'ja', 'ko', 'nb', 'nl', 'no', 'pl', 'pt', 'ru', 'sv', 'th', 'tr' ),
		'aliases'   => array(
			'zh'      => 'cn',
			'zh-cn'   => 'cn',
			'zh-hans' => 'cn',
			'zh-sg'   => 'cn',
			'zh-hant' => 'zhTW',
			'zh-tw'   => 'zhTW',
			'zh-hk'   => 'zhTW',
			'zh-mo'   => 'zhTW',
			'nn'      => 'nb',
		),
	),
	'17track'  => array(
		'name'      => '17TRACK',
		'url'       => 'https://t.17track.net/{lang}#nums={tn}',
		'languages' => array( 'en', 'it', 'de', 'fr', 'es', 'pt', 'nl', 'pl', 'ru', 'ja', 'ko', 'zh-cn', 'zh-hk', 'tr', 'sv', 'da', 'fi', 'no', 'cs', 'sk', 'hu', 'ro', 'el', 'bg', 'uk', 'sl', 'lt', 'th', 'sq', 'sr', 'mk', 'kk', 'az' ),
		'aliases'   => array(
			'zh'      => 'zh-cn',
			'zh-hans' => 'zh-cn',
			'zh-sg'   => 'zh-cn',
			'zh-hant' => 'zh-hk',
			'zh-tw'   => 'zh-hk',
			'zh-mo'   => 'zh-hk',
			'nb'      => 'no',
			'nn'      => 'no',
		),
	),
);
