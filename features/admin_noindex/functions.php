<?php
/**
 * Keeps the WordPress admin hosts out of search (#27).
 *
 * The admin host is public on every server, and on production nothing else
 * marks it noindex: DISALLOW_INDEXING is only set off production. Every
 * response WordPress renders for an admin host in SITE_URLS gets
 * `X-Robots-Tag: noindex, nofollow`.
 *
 * nuxt-platform fetches the public sitemaps, robots.txt and llms.txt from the
 * admin host too, but passes only cache-control, content-type and
 * last-modified on to the frontend domain, so the header never reaches it.
 * The REST API exits before send_headers.
 *
 * @package KP_Starter
 */

namespace KPStarter\AdminNoindex;

require_once __DIR__ . '/AdminNoindex.php';

add_action('send_headers', function () {
  if (!defined('SITE_URLS') || !is_array(SITE_URLS)) return;
  if (!is_admin_host((string) ($_SERVER['HTTP_HOST'] ?? ''), SITE_URLS)) return;
  header(HEADER);
});
