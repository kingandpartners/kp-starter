<?php

declare(strict_types=1);

// features/admin_noindex: which request hosts are admin hosts from SITE_URLS,
// and so get X-Robots-Tag: noindex, nofollow (#27).

use function KPStarter\AdminNoindex\admin_hosts;
use function KPStarter\AdminNoindex\host_of;
use function KPStarter\AdminNoindex\is_admin_host;

$root = dirname(__DIR__);
require $root . '/features/admin_noindex/AdminNoindex.php';

$assert = function (bool $condition, string $message) {
  if (!$condition) {
    throw new RuntimeException($message);
  }
};

// Hosts are compared without case, port, scheme or path.
$assert(host_of('Admin.Example.com:8080/second') === 'admin.example.com', 'case, port and path are dropped');
$assert(host_of('https://admin.example.com/') === 'admin.example.com', 'a scheme is dropped');
$assert(host_of('') === '', 'an empty host stays empty');

// Single site: the kp-starter fallback, WP_DOMAIN => FRONTEND_DOMAIN.
$single = [ 'admin.example.com' => 'www.example.com' ];
$assert(is_admin_host('admin.example.com', $single), 'single site: the admin host is noindexed');
$assert(is_admin_host('ADMIN.example.com:443', $single), 'single site: case and port do not matter');
$assert(!is_admin_host('www.example.com', $single), 'single site: the frontend host is left alone');
$assert(!is_admin_host('', $single), 'a request without a host is left alone');

// Multisite, domain routing: one admin host with subsite paths, plus beta.
$multisite = [
  'admin.example.com/second'      => 'second.example.com',
  'admin.example.com'             => 'www.example.com',
  'beta-admin.example.com/second' => 'beta-second.example.com',
  'beta-admin.example.com'        => 'beta.example.com',
];
$assert(
  admin_hosts($multisite) === [ 'admin.example.com', 'beta-admin.example.com' ],
  'multisite: each admin host is listed once, without its subsite path',
);
$assert(is_admin_host('beta-admin.example.com', $multisite), 'multisite: the beta admin host is noindexed');
$assert(!is_admin_host('second.example.com', $multisite), 'multisite: a subsite frontend is left alone');

// A host that is also a frontend host serves the public site.
$shared = [ 'example.com/blog' => 'example.com' ];
$assert(!is_admin_host('example.com', $shared), 'a host on both sides of SITE_URLS is never noindexed');

// The default before #25 / without config maps a local host; nothing public.
$assert(!is_admin_host('www.example.com', [ 'nuxt-ssr.test' => 'localhost:8080' ]), 'unrelated hosts are left alone');

echo "admin-noindex tests passed\n";
