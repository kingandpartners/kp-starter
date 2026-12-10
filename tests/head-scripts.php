<?php

declare(strict_types=1);

// cms/shared/features/head_scripts: the Global Options → Head Scripts fields
// that nuxt-platform reads from /global-options. Their names are the payload's
// keys, so they must stay as they are (#21).

$root = dirname(__DIR__);

$assert = function (bool $condition, string $message) {
  if (!$condition) {
    throw new RuntimeException($message);
  }
};

$config = json_decode(
  file_get_contents($root . '/cms/shared/features/head_scripts/fields.json'),
  true,
  512,
  JSON_THROW_ON_ERROR,
);
$fields = array_column($config['globalOptions'], null, 'name');

$assert(
  array_keys($fields) === ['gtm_id', 'gtm_server_url', 'gtm_custom_snippet', 'gtag_id', 'external_scripts'],
  'Head Scripts should define gtm_id, gtm_server_url, gtm_custom_snippet, gtag_id and external_scripts, in that order',
);

foreach ($fields as $name => $field) {
  $assert(!empty($field['label']) && !empty($field['type']), "{$name} needs a label and a type");
}

$assert($fields['gtm_id']['type'] === 'text', 'gtm_id should stay a text field');
$assert($fields['gtag_id']['type'] === 'text', 'gtag_id should stay a text field');
$assert(
  $fields['external_scripts']['sub_fields'][0]['name'] === 'script_source',
  'external_scripts should keep its script_source sub-field',
);

// A text field, since ACF's url field rejects a same-origin path like /metrics.
$assert($fields['gtm_server_url']['type'] === 'text', 'gtm_server_url should be a text field');

// Pasted install code must come back as typed: no <br> tags added by ACF.
$assert($fields['gtm_custom_snippet']['type'] === 'textarea', 'gtm_custom_snippet should be a textarea');
$assert(($fields['gtm_custom_snippet']['new_lines'] ?? null) === '', 'gtm_custom_snippet should not format new lines');

foreach (['gtm_server_url', 'gtm_custom_snippet'] as $name) {
  $assert(!empty($fields[$name]['instructions']), "{$name} should explain itself to editors");
}

echo "head-scripts: OK\n";
