<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Unit;

use Drupal\Component\Serialization\Yaml;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The CDN integrity of the Font Awesome 4 shim matches the bundled file.
 *
 * WHY THIS EXISTS. A browser that gets a file whose hash differs from the
 * integrity attribute blocks it, and only the console says so. The bundled
 * fonts/w3css-font-awesome-7-v4-shims.css holds the cdnjs bytes unchanged
 * below the theme's own header block, so the two must hash the same. Changing
 * one without the other turns this red.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
class FontAwesomeShimDriftTest extends TestCase {

  /**
   * The CDN URL of the shim in the library definition.
   */
  private const CDN_URL = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/v4-shims.min.css';

  /**
   * The bundled file's vendor bytes hash to the CDN integrity.
   */
  public function testIntegrityMatchesBundledFile(): void {
    $dir = dirname(__DIR__, 3);
    $libraries = Yaml::decode((string) file_get_contents($dir . '/drupal8_w3css_theme.libraries.yml'));
    $integrity = $libraries['font-awesome-7-v4-shims-cdn']['css']['base'][self::CDN_URL]['attributes']['integrity'] ?? NULL;
    $this->assertIsString($integrity, 'The CDN shim has an integrity attribute.');

    $bundled = (string) file_get_contents($dir . '/fonts/w3css-font-awesome-7-v4-shims.css');
    // Drop the theme's own header block; the rest is the vendor file.
    $vendor = (string) preg_replace('#\A/\*\*.*?\*/\n#s', '', $bundled, 1);
    $this->assertNotSame($bundled, $vendor, 'Control: the theme header was found and removed.');
    $this->assertStringStartsWith('/*!', $vendor, 'The vendor licence header is kept.');

    $this->assertSame('sha384-' . base64_encode(hash('sha384', $vendor, TRUE)), $integrity);
  }

}
