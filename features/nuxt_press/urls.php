<?php

namespace NuxtPress;

// get-by-url finds a post by its _url meta, so _url has to follow the post's
// permalink. It's written when a post is saved, and again here when the
// Reading settings move a page onto or off the site root without saving it.

function set_url_post_meta( $id, $obj, $update ) {
  // do not set url for revisions as they are not looked up by url and this
  // also causes the non-revision version of the page to be set incorrectly
  if ('revision' === $obj->post_type) return;
  $permalink = get_the_permalink($obj->ID);
  update_post_meta($obj->ID, '_url', $permalink);
}

// The page IDs among the given option values, once each, without 0 ("none").
function front_page_post_ids(...$values) {
  return array_values(array_unique(array_filter(array_map('intval', $values))));
}

function refresh_url_post_meta(array $ids) {
  foreach ($ids as $id) {
    $post = get_post($id);
    if ($post) set_url_post_meta($id, $post, true);
  }
}

// Changing the front page or posts page changes the permalink of both the old
// page and the new one, and saves neither. Left alone, the old front page keeps
// the root's _url, and get-by-url can return it for / (#29).
function refresh_url_post_meta_on_page_change($old_value, $value) {
  refresh_url_post_meta(front_page_post_ids($old_value, $value));
}

// Switching between "Your latest posts" and "A static page" moves the chosen
// front page onto or off the root too.
function refresh_url_post_meta_on_show_on_front_change() {
  refresh_url_post_meta(front_page_post_ids(get_option('page_on_front'), get_option('page_for_posts')));
}

add_action('wp_insert_post', 'NuxtPress\set_url_post_meta', 10, 3);
add_action('update_option_page_on_front', 'NuxtPress\refresh_url_post_meta_on_page_change', 10, 2);
add_action('update_option_page_for_posts', 'NuxtPress\refresh_url_post_meta_on_page_change', 10, 2);
add_action('update_option_show_on_front', 'NuxtPress\refresh_url_post_meta_on_show_on_front_change', 10, 0);
