<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\drupal8_w3css_theme\Upgrade\SettingsMigrator;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Font Awesome 4 compatibility: the post-update, its order and the libraries.
 *
 * WHY THIS EXISTS. W3CSS Theme 2.0.18 loaded Font Awesome 4.7 for choices 1
 * and 2; 3.0 loads Font Awesome 7 for both. The post-update
 * set_font_awesome_v4_shims turns on the version 4 shim for those sites, and
 * must run before switch_font_awesome_7, which rewrites the old 5.x and 6.x
 * choices (3, 4) to 2 and so erases the difference.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
#[RunTestsInSeparateProcesses]
class FontAwesomeV4CompatTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system'];

  /**
   * The base theme and the starter sub-theme shipped in this repository.
   */
  private const THEMES = ['drupal8_w3css_theme', 'drupal8_w3css_subtheme'];

  /**
   * The sub-theme settings, the only config left out of the schema check.
   *
   * The starter sub-theme stands for a site's own sub-theme, and a sub-theme
   * ships no config schema for its settings; the post-update still has to
   * store the shim key there. Everything else, the base theme included, is
   * checked strictly.
   */
  private const SUBTHEME_SETTINGS = 'drupal8_w3css_subtheme.settings';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    // Core declares $configSchemaCheckerExclusions typed on D12 and untyped on
    // D10/D11, so a subclass cannot redeclare it on every supported major.
    // Extending the inherited static before the kernel boots works on all of
    // them; it is restored in tearDown() so nothing leaks.
    static::$configSchemaCheckerExclusions[] = self::SUBTHEME_SETTINGS;
    parent::setUp();
    $this->installConfig(['system']);
    $this->container->get('theme_installer')->install(self::THEMES);
    require_once dirname(__DIR__, 3) . '/drupal8_w3css_theme.post_update.php';
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    static::$configSchemaCheckerExclusions = array_values(array_diff(
      static::$configSchemaCheckerExclusions,
      [self::SUBTHEME_SETTINGS],
    ));
    parent::tearDown();
  }

  /**
   * Stores a 2.x-style state: a Font Awesome choice and no shim key.
   */
  private function storeChoice(string $theme, int $choice): void {
    $this->config($theme . '.settings')
      ->set('libraries.font_awesome', $choice)
      ->clear('libraries.font_awesome_v4')
      ->save();
  }

  /**
   * Reads the stored shim key of a theme.
   */
  private function shimFlag(string $theme): mixed {
    return $this->config($theme . '.settings')->get('libraries.font_awesome_v4');
  }

  /**
   * Choices 1 and 2 get the shim, in the base theme and in a sub-theme.
   */
  public function testPostUpdateSetsFlagForChoicesOneAndTwo(): void {
    $this->assertContains('drupal8_w3css_subtheme', SettingsMigrator::create()->themes(), 'Control: the sub-theme is covered.');
    $this->storeChoice('drupal8_w3css_theme', 1);
    $this->storeChoice('drupal8_w3css_subtheme', 2);
    $this->assertNull($this->shimFlag('drupal8_w3css_theme'), 'Control: the key starts unset.');

    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();

    $this->assertTrue($this->shimFlag('drupal8_w3css_theme'));
    $this->assertTrue($this->shimFlag('drupal8_w3css_subtheme'));
  }

  /**
   * Choices 0, 3 and 4 are left without the key.
   */
  public function testPostUpdateSkipsOtherChoices(): void {
    $this->storeChoice('drupal8_w3css_theme', 0);
    $this->storeChoice('drupal8_w3css_subtheme', 4);
    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();
    $this->assertNull($this->shimFlag('drupal8_w3css_theme'));
    $this->assertNull($this->shimFlag('drupal8_w3css_subtheme'));

    $this->storeChoice('drupal8_w3css_theme', 3);
    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();
    $this->assertNull($this->shimFlag('drupal8_w3css_theme'));
  }

  /**
   * In name order, a stored choice 3 ends as 2 with no shim.
   */
  public function testOrderBeforeSwitchFontAwesome7(): void {
    $names = [
      'drupal8_w3css_theme_post_update_switch_font_awesome_7',
      'drupal8_w3css_theme_post_update_set_font_awesome_v4_shims',
      'drupal8_w3css_theme_post_update_rename_settings',
    ];
    // Core's UpdateRegistry orders post-updates with sort().
    sort($names);
    $this->assertSame('drupal8_w3css_theme_post_update_set_font_awesome_v4_shims', $names[1], 'set_ sorts between rename_settings and switch_font_awesome_7.');

    $this->storeChoice('drupal8_w3css_theme', 3);
    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();
    drupal8_w3css_theme_post_update_switch_font_awesome_7();
    $this->assertSame(2, $this->config('drupal8_w3css_theme.settings')->get('libraries.font_awesome'));
    $this->assertNull($this->shimFlag('drupal8_w3css_theme'));
  }

  /**
   * An admin's FALSE is kept, and a second run changes nothing.
   */
  public function testExistingValueIsNotOverwritten(): void {
    $this->config('drupal8_w3css_theme.settings')
      ->set('libraries.font_awesome', 1)
      ->set('libraries.font_awesome_v4', FALSE)
      ->save();
    $this->storeChoice('drupal8_w3css_subtheme', 2);

    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();
    $this->assertFalse($this->shimFlag('drupal8_w3css_theme'));
    $this->assertTrue($this->shimFlag('drupal8_w3css_subtheme'));

    $before = $this->config('drupal8_w3css_subtheme.settings')->getRawData();
    drupal8_w3css_theme_post_update_set_font_awesome_v4_shims();
    $this->assertSame($before, $this->config('drupal8_w3css_subtheme.settings')->getRawData());
    $this->assertFalse($this->shimFlag('drupal8_w3css_theme'));
  }

  /**
   * A fresh install ships the key off.
   */
  public function testFreshInstallDefaultIsOff(): void {
    $this->assertFalse($this->shimFlag('drupal8_w3css_theme'));
  }

  /**
   * The shim libraries follow their Font Awesome 7 library; the CDN has SRI.
   */
  public function testShimLibraries(): void {
    $discovery = $this->container->get('library.discovery');
    $pairs = [
      'font-awesome-7-v4-shims-local' => 'drupal8_w3css_theme/font-awesome-7-local',
      'font-awesome-7-v4-shims-cdn' => 'drupal8_w3css_theme/font-awesome-7-cdn',
    ];
    foreach ($pairs as $id => $dependency) {
      $library = $discovery->getLibraryByName('drupal8_w3css_theme', $id);
      $this->assertIsArray($library, $id . ' is defined.');
      $this->assertContains($dependency, $library['dependencies'], $id . ' loads after Font Awesome 7.');
    }
    $cdn = $discovery->getLibraryByName('drupal8_w3css_theme', 'font-awesome-7-v4-shims-cdn');
    $this->assertSame('external', $cdn['css'][0]['type']);
    $this->assertStringStartsWith('sha384-', $cdn['css'][0]['attributes']['integrity']);
    $this->assertSame('anonymous', $cdn['css'][0]['attributes']['crossorigin']);
  }

}
