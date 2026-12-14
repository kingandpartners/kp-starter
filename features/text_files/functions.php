<?php
/**
 * Each blog answers its own /robots.txt and /llms.txt from Global Options
 * (Robots Txt, Llms Txt).
 *
 * On the Traefik stack a frontend domain goes straight to Nuxt, so the Apache
 * rewrite that served robots_txt's file never runs; nuxt-platform proxies the
 * frontend's /robots.txt and /llms.txt to the blog instead, as it does Yoast's
 * sitemaps. WordPress core only adds its own robots.txt rewrite to a site at
 * the root, so a subdirectory blog (/hotel-saint-vincent/) is answered here,
 * before WordPress parses the request.
 *
 * @package KP_Starter
 */

namespace KPStarter\TextFiles;

require_once __DIR__ . '/TextFiles.php';

// The blog's path on the WordPress host: `/` for the main site or a single
// site, `/hotel-saint-vincent/` for a subdirectory blog.
function blog_path(): string {
  if (is_multisite()) return get_blog_details()->path ?? '/';
  return parse_url((string) get_option('home'), PHP_URL_PATH) ?: '/';
}

function is_production(): bool {
  $environment = defined('WP_ENV') ? WP_ENV : getenv('WP_ENV');
  return ($environment ?: 'production') === 'production';
}

add_filter('do_parse_request', function ($parse) {
  $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
  if (!in_array($method, [ 'GET', 'HEAD' ], true)) return $parse;

  $file = requested_file($_SERVER['REQUEST_URI'] ?? '', blog_path());
  if (!$file) return $parse;

  $value = get_option(FILES[$file]);
  $body  = $file === 'robots.txt'
    ? robots_body(is_string($value) ? $value : '', is_production(), home_url('/sitemap_index.xml'))
    : llms_body(is_string($value) ? $value : '');

  status_header($body === null ? 404 : 200);
  header('Content-Type: text/plain; charset=utf-8');
  header('Cache-Control: public, max-age=' . ($body === null ? 300 : 3600));
  if ($method === 'GET') echo $body ?? "Not Found\n";
  exit;
}, 0);

add_filter('ep_global_options', function ($options) {
  return array_filter($options, fn($option) => !is_text_file_group($option['ID'] ?? ''));
});
