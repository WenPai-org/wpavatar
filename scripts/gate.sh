#!/usr/bin/env bash
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

cmd="${1:-verify-all}"

run_lint() {
  find . \( -path ./vendor -o -path ./node_modules -o -path ./.git -o -path ./lib \) -prune -o -name '*.php' -print0 | xargs -0 -n1 -P 8 php -l >/dev/null
  if ! grep -Eq '^ \* Update URI:[[:space:]]*https://updates\.wenpai\.net/?$' wpavatar.php; then
    echo "ERROR: wpavatar.php must declare Update URI: https://updates.wenpai.net (#19744)" >&2
    exit 1
  fi
  if [ -f lib/wenpai-admin-ui/VENDOR_MANIFEST.sha256 ]; then
    (cd lib/wenpai-admin-ui && grep -v '^#' VENDOR_MANIFEST.sha256 | sha256sum -c - >/dev/null)
  fi
  python3 lib/wenpai-admin-ui/scripts/wenpai-admin-lint.py --plugin-root "$ROOT"
  python3 scripts/public-docs-gate.py --cwd "$ROOT"
  if [ -x vendor/bin/phpcs ]; then
    vendor/bin/phpcs --standard=phpcs-release.xml.dist
  fi
  echo "LINT PASS"
}

run_test() {
  php tests/unit-admin-v015-and-l0.php
  php tests/unit-wpcy-compat-and-multisite.php
  php tests/unit-golden-slice-v0162.php
  php tests/unit-wave7-s2-and-kpi.php
  php tests/unit-updater.php
  php tests/unit-r1-p0-p1-remediation.php
  if [ -x vendor/bin/phpunit ]; then
    vendor/bin/phpunit -c phpunit.xml.dist
  elif command -v phpunit >/dev/null 2>&1; then
    phpunit -c phpunit.xml.dist
  else
    php -r '
      namespace PHPUnit\Framework {
      class SkippedTest extends \Exception {}
      abstract class TestCase {
        public static int $assertions = 0;
        protected function setUp(): void {}
        protected function tearDown(): void {}
        private static function failMsg(string $m): void { throw new \RuntimeException($m); }
        public static function markTestSkipped(string $m = ""): void { throw new SkippedTest($m); }
        public static function assertTrue($v, string $m = ""): void { self::$assertions++; if ($v !== true) self::failMsg($m ?: "Expected true"); }
        public static function assertFalse($v, string $m = ""): void { self::$assertions++; if ($v !== false) self::failMsg($m ?: "Expected false"); }
        public static function assertSame($e, $a, string $m = ""): void { self::$assertions++; if ($e !== $a) self::failMsg($m ?: "assertSame failed: " . var_export($e, true) . " !== " . var_export($a, true)); }
        public static function assertIsArray($v, string $m = ""): void { self::$assertions++; if (!is_array($v)) self::failMsg($m ?: "Expected array"); }
        public static function assertNotNull($v, string $m = ""): void { self::$assertions++; if ($v === null) self::failMsg($m ?: "Expected non-null"); }
        public static function assertNull($v, string $m = ""): void { self::$assertions++; if ($v !== null) self::failMsg($m ?: "Expected null"); }
        public static function assertNotEmpty($v, string $m = ""): void { self::$assertions++; if (empty($v)) self::failMsg($m ?: "Expected non-empty"); }
        public static function assertEmpty($v, string $m = ""): void { self::$assertions++; if (!empty($v)) self::failMsg($m ?: "Expected empty"); }
        public static function assertIsString($v, string $m = ""): void { self::$assertions++; if (!is_string($v)) self::failMsg($m ?: "Expected string"); }
        public static function assertIsInt($v, string $m = ""): void { self::$assertions++; if (!is_int($v)) self::failMsg($m ?: "Expected int"); }
        public static function assertIsBool($v, string $m = ""): void { self::$assertions++; if (!is_bool($v)) self::failMsg($m ?: "Expected bool"); }
        public static function assertIsResource($v, string $m = ""): void { self::$assertions++; if (!is_resource($v)) self::failMsg($m ?: "Expected resource"); }
        public static function assertEquals($e, $a, string $m = ""): void { self::$assertions++; if ($e != $a) self::failMsg($m ?: "assertEquals failed"); }
        public static function assertArrayHasKey($k, $a, string $m = ""): void { self::$assertions++; if (!array_key_exists($k, (array)$a)) self::failMsg($m ?: "Missing key $k"); }
        public static function assertCount(int $c, $a, string $m = ""): void { self::$assertions++; if (count($a) !== $c) self::failMsg($m ?: "Count mismatch"); }
        public static function assertContains($n, $h, string $m = ""): void { self::$assertions++; if (!in_array($n, (array)$h, true)) self::failMsg($m ?: "Missing item"); }
        public static function assertNotContains($n, $h, string $m = ""): void { self::$assertions++; if (in_array($n, (array)$h, true)) self::failMsg($m ?: "Unexpected item"); }
        public static function assertGreaterThan($e, $a, string $m = ""): void { self::$assertions++; if (!($a > $e)) self::failMsg($m ?: "Not greater than $e"); }
        public static function assertGreaterThanOrEqual($e, $a, string $m = ""): void { self::$assertions++; if (!($a >= $e)) self::failMsg($m ?: "Not >= $e"); }
        public static function assertFileExists(string $p, string $m = ""): void { self::$assertions++; if (!is_file($p)) self::failMsg($m ?: "Missing file $p"); }
        public static function assertStringContainsString(string $n, string $h, string $m = ""): void { self::$assertions++; if (strpos($h, $n) === false) self::failMsg($m ?: "Missing substring $n"); }
        public static function assertStringNotContainsString(string $n, string $h, string $m = ""): void { self::$assertions++; if (strpos($h, $n) !== false) self::failMsg($m ?: "Unexpected substring $n"); }
        public static function assertStringEndsWith(string $s, string $h, string $m = ""): void { self::$assertions++; if (substr($h, -strlen($s)) !== $s) self::failMsg($m ?: "Does not end with $s"); }
        public static function assertMatchesRegularExpression(string $p, string $s, string $m = ""): void { self::$assertions++; if (preg_match($p, $s) !== 1) self::failMsg($m ?: "Regex $p did not match"); }
        public static function assertDoesNotMatchRegularExpression(string $p, string $s, string $m = ""): void { self::$assertions++; if (preg_match($p, $s) === 1) self::failMsg($m ?: "Regex $p matched unexpectedly"); }
        public function __runAll(): int {
          $ran = 0;
          foreach (get_class_methods($this) as $method) {
            if (strpos($method, "test") !== 0) continue;
            $this->setUp();
            try { $this->$method(); $ran++; }
            catch (SkippedTest $e) { $ran++; }
            finally { $this->tearDown(); }
          }
          return $ran;
        }
      }
      }
      namespace {
        require "tests/bootstrap.php";
        $suites = ["tests/SecurityTest.php" => "SecurityTest", "tests/AbilitiesAndEcoGuardTest.php" => "AbilitiesAndEcoGuardTest", "tests/ReleaseW210AndUninstallTest.php" => "ReleaseW210AndUninstallTest"];
        $total = 0;
        foreach ($suites as $file => $cls) {
          require_once $file;
          $obj = new $cls();
          $c = $obj->__runAll();
          $total += $c;
          echo "PASS {$cls} ({$c} tests)
";
        }
        echo "Offline PHPUnit shim: {$total} tests, " . \PHPUnit\Framework\TestCase::$assertions . " assertions passed.
";
      }
    '
  fi
  echo "TEST PASS"
}

run_package() {
  local tmp_zip="${TMPDIR:-/tmp}/wpavatar-gate-$$.zip"
  trap 'rm -f "$tmp_zip" "$tmp_zip.sha256"' RETURN
  python3 scripts/build-candidate.py --output "$tmp_zip"
  unzip -tq "$tmp_zip"
  echo "PACKAGE PASS"
}

case "$cmd" in
  lint) run_lint ;;
  test) run_test ;;
  package) run_package ;;
  verify-all)
    run_lint
    run_test
    run_package
    ;;
  *) echo "Usage: $0 {lint|test|package|verify-all}" >&2; exit 2 ;;
esac
