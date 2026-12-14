<?php

declare(strict_types=1);

// features/text_files: which requests a blog answers as robots.txt or
// llms.txt, and what it answers (#23).

use function KPStarter\TextFiles\is_text_file_group;
use function KPStarter\TextFiles\llms_body;
use function KPStarter\TextFiles\requested_file;
use function KPStarter\TextFiles\robots_body;

$root = dirname(__DIR__);
require $root . '/features/text_files/TextFiles.php';

$assert = function (bool $condition, string $message) {
  if (!$condition) {
    throw new RuntimeException($message);
  }
};

// Only the file at the blog's own root, case-insensitively, query ignored.
$assert(requested_file('/robots.txt', '/') === 'robots.txt', 'the main site answers /robots.txt');
$assert(requested_file('/llms.txt?x=1', '/') === 'llms.txt', 'a query string is ignored');
$assert(requested_file('/ROBOTS.TXT', '/') === 'robots.txt', 'matching is case-insensitive');
$assert(requested_file('/hotel-saint-vincent/robots.txt', '/hotel-saint-vincent/') === 'robots.txt', 'a subdirectory blog answers at its own root');
$assert(requested_file('/hotel-saint-vincent/llms.txt', '/hotel-saint-vincent') === 'llms.txt', 'a blog path without a trailing slash still matches');
$assert(requested_file('/robots.txt', '/hotel-saint-vincent/') === null, 'a subdirectory blog leaves the network root alone');
$assert(requested_file('/hotel-saint-vincent/robots.txt', '/') === null, 'the main site leaves a deeper path alone');
$assert(requested_file('/robots.txt.bak', '/') === null, 'a longer filename is not a match');
$assert(requested_file('/humans.txt', '/') === null, 'other text files are not served');

// robots.txt: blocked off production; otherwise the option, or allow-all.
$assert(robots_body("User-agent: *\r\nAllow: /", false, '') === "User-agent: *\nDisallow: /\n", 'off production robots.txt blocks everything');
$assert(robots_body("User-agent: *\r\nAllow: /\r\n\r\n", true, '') === "User-agent: *\nAllow: /\n", 'the option is served with Unix line endings and one trailing newline');
$assert(
  robots_body("  \n", true, 'https://example.com/sitemap_index.xml') === "User-agent: *\nDisallow:\n\nSitemap: https://example.com/sitemap_index.xml\n",
  'an empty option allows everything and names the sitemap',
);
$assert(robots_body(null, true, '') === "User-agent: *\nDisallow:\n", 'with no sitemap URL the fallback has no Sitemap line');

// llms.txt: the option, or a 404 when empty.
$assert(llms_body("# Hotel\r\n\r\n> Summary") === "# Hotel\n\n> Summary\n", 'llms.txt serves the option');
$assert(llms_body(" \n ") === null, 'an empty llms.txt is a 404');
$assert(llms_body(null) === null, 'a missing llms.txt is a 404');

// The text-file groups leave /global-options, with or without a language prefix.
$assert(is_text_file_group('globalOptionsCmsRobotsTxt'), 'the Robots Txt group is dropped');
$assert(is_text_file_group('en_globalOptionsCmsLlmsTxt'), 'a language-prefixed Llms Txt group is dropped');
$assert(!is_text_file_group('en_globalOptionsCmsHeadScripts'), 'other groups stay');
$assert(!is_text_file_group('globalOptionsComponentReserveBar'), 'component groups stay');

// The Llms Txt field mirrors Robots Txt, so its option name is the one FILES reads.
$fields = json_decode(file_get_contents($root . '/cms/shared/features/llms_txt/fields.json'), true, 512, JSON_THROW_ON_ERROR);
$field  = $fields['globalOptions'][0];
$assert($field['name'] === 'llms_txt' && $field['type'] === 'textarea', 'Llms Txt should be the llms_txt textarea');
$assert(($field['new_lines'] ?? null) === '', 'Llms Txt should not format new lines');

echo "text-files: OK\n";
