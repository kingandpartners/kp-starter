<?php
/**
 * The plain-text files a blog answers at its root: robots.txt and llms.txt,
 * each edited under Global Options. Pure functions, so tests/text-files.php
 * can run them without WordPress; functions.php wires them to the request.
 *
 * @package KP_Starter
 */

namespace KPStarter\TextFiles;

// The files served, and the option each one reads.
const FILES = [
  'robots.txt' => 'options_globalOptionsCmsRobotsTxt_robots_txt',
  'llms.txt'   => 'options_globalOptionsCmsLlmsTxt_llms_txt',
];

// Their Global Options groups. The text is only ever served from here, so the
// groups are kept out of /global-options, which every page render ships to the
// browser.
const OPTION_GROUPS = [ 'globalOptionsCmsRobotsTxt', 'globalOptionsCmsLlmsTxt' ];

/**
 * Which file a request is for, or null. `$blog_path` is the blog's path on
 * the WordPress host (`/` or `/hotel-saint-vincent/`); only the file at that
 * root counts, matched case-insensitively and ignoring the query string.
 */
function requested_file(string $request_uri, string $blog_path): ?string {
  $path = strtolower((string) parse_url($request_uri, PHP_URL_PATH));
  $root = '/' . trim(strtolower($blog_path), '/');
  $root = $root === '/' ? '/' : "{$root}/";

  foreach (array_keys(FILES) as $file) {
    if ($path === $root . $file) return $file;
  }
  return null;
}

/**
 * Editor text as served: Unix line endings and one trailing newline. Blank
 * text is ''.
 */
function normalize(?string $text): string {
  $text = trim(str_replace([ "\r\n", "\r" ], "\n", (string) $text));
  return $text === '' ? '' : "{$text}\n";
}

/**
 * robots.txt. Off production it blocks everything, whatever the option says,
 * since beta is synced from production. On production it's the option's
 * text, or, when that's empty, an allow-all file naming the sitemap.
 */
function robots_body(?string $value, bool $production, string $sitemap_url): string {
  if (!$production) return "User-agent: *\nDisallow: /\n";

  $text = normalize($value);
  if ($text !== '') return $text;

  return "User-agent: *\nDisallow:\n" . ($sitemap_url ? "\nSitemap: {$sitemap_url}\n" : '');
}

/**
 * llms.txt: the option's text, or null (a 404) when it's empty.
 */
function llms_body(?string $value): ?string {
  $text = normalize($value);
  return $text === '' ? null : $text;
}

/**
 * Whether a /global-options entry is one of the text-file groups. Its ID can
 * carry a language prefix (`en_globalOptionsCmsRobotsTxt`).
 */
function is_text_file_group($id): bool {
  foreach (OPTION_GROUPS as $group) {
    if ($id === $group || str_ends_with((string) $id, "_{$group}")) return true;
  }
  return false;
}
