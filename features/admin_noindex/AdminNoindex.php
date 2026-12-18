<?php
/**
 * Which hosts are WordPress admin hosts, from SITE_URLS (#27).
 *
 * Kept free of WordPress calls so tests/admin-noindex.php can load it alone.
 *
 * @package KP_Starter
 */

namespace KPStarter\AdminNoindex;

const HEADER = 'X-Robots-Tag: noindex, nofollow';

// `Admin.Example.com:8080/second` -> `admin.example.com`.
function host_of(string $value): string {
  $host = strtolower(trim($value));
  $host = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $host);
  $host = explode('/', $host, 2)[0];
  return preg_replace('/:\d+$/', '', $host);
}

// SITE_URLS keys are admin hosts (with a subsite path on multisite), values
// are frontend hosts. A host on both sides serves the public site, so it's
// never treated as an admin host.
function admin_hosts(array $site_urls): array {
  $admin    = array_map(fn($key) => host_of((string) $key), array_keys($site_urls));
  $frontend = array_map(fn($value) => host_of((string) $value), array_values($site_urls));
  return array_values(array_unique(array_filter(array_diff($admin, $frontend))));
}

function is_admin_host(string $host, array $site_urls): bool {
  $host = host_of($host);
  return $host !== '' && in_array($host, admin_hosts($site_urls), true);
}
