<?php

declare(strict_types=1);

// features/nuxt_press/urls.php: _url follows a page's permalink when the
// Reading settings move it onto or off the site root, not only on save (#29).

// Minimal WordPress: two pages, the Reading options, post meta and hooks.
$options = [ 'show_on_front' => 'page', 'page_on_front' => 2, 'page_for_posts' => 0 ];
$posts   = [
  2  => (object) [ 'ID' => 2, 'post_type' => 'page', 'post_name' => 'home' ],
  22 => (object) [ 'ID' => 22, 'post_type' => 'page', 'post_name' => 'splash' ],
];
$meta  = [];
$hooks = [];

function add_action($hook, $callback, $priority = 10, $args = 1) {
  global $hooks;
  $hooks[$hook][] = [ $callback, $args ];
}
function do_action_with($hook, ...$values) {
  global $hooks;
  foreach ($hooks[$hook] ?? [] as [ $callback, $args ]) {
    call_user_func_array($callback, array_slice($values, 0, $args));
  }
}
function get_option($name) {
  global $options;
  return $options[$name] ?? false;
}
// Mirrors update_option(): the option changes, then update_option_{$name} runs.
function update_option_and_hooks($name, $value) {
  global $options;
  $old            = $options[$name] ?? false;
  $options[$name] = $value;
  do_action_with("update_option_$name", $old, $value, $name);
}
function get_post($id) {
  global $posts;
  return $posts[(int) $id] ?? null;
}
// A static front page's permalink is the root; every other page has its slug.
function get_the_permalink($id) {
  global $options, $posts;
  if ('page' === $options['show_on_front'] && (int) $options['page_on_front'] === (int) $id) {
    return 'https://www.example.com/';
  }
  return 'https://www.example.com/' . $posts[$id]->post_name . '/';
}
function update_post_meta($id, $key, $value) {
  global $meta;
  $meta[$id][$key] = $value;
}

require dirname(__DIR__) . '/features/nuxt_press/urls.php';

use function NuxtPress\front_page_post_ids;

$assert = function (bool $condition, string $message) {
  if (!$condition) {
    throw new RuntimeException($message);
  }
};
// Reads the current meta (an arrow function would capture a copy).
$url = function ($id) {
  global $meta;
  return $meta[$id]['_url'] ?? null;
};

$assert(front_page_post_ids('2', 22, '0', false, 2) === [ 2, 22 ], 'option values become page IDs once each, without 0');

// Saving still writes _url; revisions are skipped.
do_action_with('wp_insert_post', 2, $posts[2], true);
$assert($url(2) === 'https://www.example.com/', 'saving the front page stores the root');
do_action_with('wp_insert_post', 99, (object) [ 'ID' => 99, 'post_type' => 'revision' ], false);
$assert(!isset($meta[99]), 'a revision gets no _url');

// One Montague Place: Splash once held the root, and kept it after the front
// page moved, so two pages claimed /.
$meta[22]['_url'] = 'https://www.example.com/';

// Making Splash the front page updates both pages without saving either.
update_option_and_hooks('page_on_front', 22);
$assert($url(22) === 'https://www.example.com/', 'the new front page holds the root');
$assert($url(2) === 'https://www.example.com/home/', 'the old front page moves to its slug');

// Back to latest posts: the front page leaves the root.
update_option_and_hooks('show_on_front', 'posts');
$assert($url(22) === 'https://www.example.com/splash/', 'switching to latest posts moves the front page to its slug');

// A posts page is updated the same way, and "none" (0) is skipped.
update_option_and_hooks('page_for_posts', 2);
$assert($url(2) === 'https://www.example.com/home/', 'setting a posts page refreshes it');
update_option_and_hooks('page_for_posts', 0);
$assert($url(2) === 'https://www.example.com/home/', 'clearing the posts page refreshes the old one');

echo "front-page-urls: ok\n";
