<?php

/**
 * config/customizations.php: SITE_URLS (admin host => frontend) falls back to
 * WP_DOMAIN => FRONTEND_DOMAIN unless generated-site-urls.php defines it (#25).
 *
 * The deploy creates generated-site-urls.php empty on every server so Docker
 * can mount it, and on a single site nothing fills it. Before #25 the file's
 * existence alone skipped the fallback, so SITE_URLS was never defined and
 * every admin URL reached the frontend unchanged (canonicals, sitemaps).
 *
 * CI runs without `composer install`, so Bedrock's Config and the env()
 * helper are stubbed here with the same define/get semantics as
 * roots/wp-config 1.0.0: define() only records the value until apply(), and
 * get() throws for a key that was never defined.
 */

declare(strict_types=1);

namespace Roots\WPConfig\Exceptions {
    class UndefinedConfigKeyException extends \RuntimeException {}
}

namespace Roots\WPConfig {
    use Roots\WPConfig\Exceptions\UndefinedConfigKeyException;

    class Config {
        public static array $configMap = [];

        public static function define($key, $value): void {
            defined($key) or self::$configMap[$key] = $value;
        }

        public static function get($key) {
            if (!array_key_exists($key, self::$configMap)) {
                throw new UndefinedConfigKeyException("'$key' has not been defined.");
            }
            return self::$configMap[$key];
        }
    }
}

namespace Env {
    class Env {
        public static int $options = 0;
    }

    function env(string $key) {
        $value = getenv($key);
        return $value === false ? null : $value;
    }
}

namespace {
    use Roots\WPConfig\Config;

    $failures = [];

    function kp_test(string $name, callable $assertion): void {
        global $failures;

        try {
            $assertion();
            echo "  ok   {$name}\n";
        } catch (Throwable $error) {
            $failures[] = $name;
            echo "  FAIL {$name}: {$error->getMessage()}\n";
        }
    }

    function kp_assert(bool $condition, string $message): void {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    // Loads customizations.php for a project whose generated-site-urls.php
    // holds $generated (null: no file at all) and returns SITE_URLS.
    function kp_site_urls(?string $generated): array {
        $root = sys_get_temp_dir() . '/kp-site-urls-' . bin2hex(random_bytes(6));
        mkdir($root . '/wordpress/config', 0777, true);
        if ($generated !== null) {
            file_put_contents($root . '/wordpress/config/generated-site-urls.php', $generated);
        }

        putenv('PROJECT_ROOT=' . $root);
        putenv('WP_DOMAIN=admin.example.com');
        putenv('FRONTEND_DOMAIN=www.example.com');
        Config::$configMap = [];

        require __DIR__ . '/../config/customizations.php';

        return Config::get('SITE_URLS');
    }

    $fallback = ['admin.example.com' => 'www.example.com'];

    kp_test('no generated file: falls back to WP_DOMAIN => FRONTEND_DOMAIN', function () use ($fallback) {
        kp_assert(kp_site_urls(null) === $fallback, 'SITE_URLS should be the fallback mapping');
    });

    kp_test('empty generated file (single site after a deploy): falls back', function () use ($fallback) {
        kp_assert(kp_site_urls('') === $fallback, 'SITE_URLS should be the fallback mapping');
    });

    kp_test('generated file that defines nothing: falls back', function () use ($fallback) {
        kp_assert(kp_site_urls("<?php\n") === $fallback, 'SITE_URLS should be the fallback mapping');
    });

    kp_test('generated mapping (multisite): kept, not overwritten by the fallback', function () {
        $generated = <<<'PHP'
        <?php

        use Roots\WPConfig\Config;

        Config::define(
          'SITE_URLS',
          array(
            'admin.example.com/second' => 'second.example.com',
            'admin.example.com' => 'www.example.com',
          )
        );
        PHP;

        kp_assert(
            kp_site_urls($generated) === [
                'admin.example.com/second' => 'second.example.com',
                'admin.example.com' => 'www.example.com',
            ],
            'SITE_URLS should be the generated mapping',
        );
    });

    if ($failures) {
        echo count($failures) . " site-urls test(s) failed\n";
        exit(1);
    }

    echo "site-urls tests passed\n";
}
