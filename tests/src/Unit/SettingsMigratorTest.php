<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Unit;

use Drupal\Component\Utility\NestedArray;
use Drupal\drupal8_w3css_theme\Upgrade\SettingsMap;
use Drupal\drupal8_w3css_theme\Upgrade\SettingsMigrator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Every stored 2.x setting reaches its 3.0 name with its value intact.
 *
 * WHY THIS EXISTS. A row lost from SettingsMap::MAP drops that setting on every
 * upgraded site, silently. The rows are therefore checked against the table in
 * docs/UPGRADING-TO-3.0.md, which is what site owners were told, and a missing
 * row fails by its old key.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
class SettingsMigratorTest extends TestCase {

  /**
   * A stored value and its migrated value, by type of the new key.
   */
  private const VALUES = [
    'boolean' => ['1', TRUE],
    'integer' => ['2', 2],
    'string' => ['a value', 'a value'],
  ];

  /**
   * Reads the renames the upgrade guide promises.
   *
   * @return array<string, array{new: string, type: string}>
   *   The new key and its type, by old key.
   */
  private static function promised(): array {
    $guide = (string) file_get_contents(dirname(__DIR__, 3) . '/docs/UPGRADING-TO-3.0.md');
    preg_match_all('/^\| `([a-z0-9_]+)` \| `([a-z0-9_.]+)` \| (boolean|integer|string) \|$/m', $guide, $rows, PREG_SET_ORDER);
    $promised = [];
    foreach ($rows as [, $old, $new, $type]) {
      $promised[$old] = ['new' => $new, 'type' => $type];
    }
    return $promised;
  }

  /**
   * Each promised key moves to its new name, cast to its new type.
   */
  public function testEveryPromisedKeyMoves(): void {
    $promised = self::promised();
    $this->assertCount(57, $promised, 'Control: the table of the upgrade guide was read.');

    foreach ($promised as $old => $row) {
      [$stored, $expected] = self::VALUES[$row['type']];
      $result = SettingsMigrator::migrateData([$old => $stored]);
      $this->assertArrayNotHasKey($old, $result['data'], "The old key $old is moved.");
      $this->assertSame($expected, NestedArray::getValue($result['data'], explode('.', $row['new'])), "The value of $old is stored as {$row['new']}.");
      $this->assertSame([[], [], []], [$result['stuck'], $result['conflicts'], $result['unknown']], "$old moves without a warning.");
    }
    $this->assertSame([], array_diff_key(SettingsMap::MAP['moved'], $promised), 'The upgrade guide lists every key that moves.');
  }

  /**
   * A whole 2.x config moves in one call, and a second call changes nothing.
   */
  public function testWholeConfigMovesOnce(): void {
    $raw = ['features' => ['logo' => TRUE], 'my_own_key' => 'mine'];
    foreach (self::promised() as $old => $row) {
      $raw[$old] = self::VALUES[$row['type']][0];
    }
    $first = SettingsMigrator::migrateData($raw);
    $this->assertSame([], array_intersect_key($first['data'], self::promised()));
    $this->assertSame(['logo' => TRUE], $first['data']['features']);
    $this->assertSame('mine', $first['data']['my_own_key']);
    $this->assertSame(['my_own_key'], $first['unknown'], "Only a key that is neither the theme's nor core's is reported.");

    $this->assertSame($first, SettingsMigrator::migrateData($first['data']));
  }

  /**
   * Values at the edge of what each type can hold.
   *
   * @param array<string, mixed> $raw
   *   The stored config.
   * @param array<string, mixed> $data
   *   The expected config.
   * @param list<string> $stuck
   *   The old keys expected to stay.
   * @param list<string> $conflicts
   *   The old keys expected to lose to a stored new key.
   */
  #[DataProvider('edgeValues')]
  public function testEdgeValues(array $raw, array $data, array $stuck = [], array $conflicts = []): void {
    $result = SettingsMigrator::migrateData($raw);
    $this->assertSame($data, $result['data']);
    $this->assertSame($stuck, $result['stuck']);
    $this->assertSame($conflicts, $result['conflicts']);
  }

  /**
   * Data provider for testEdgeValues().
   *
   * @return array<string, array<int, array<int|string, mixed>>>
   *   The stored config, the expected config, stuck keys and conflicts.
   */
  public static function edgeValues(): array {
    $scheme = static fn (mixed $value): array => ['color_scheme' => ['predefined' => $value]];
    $equal = static fn (mixed $value): array => ['layout' => ['equal_columns' => $value]];
    $size = static fn (mixed $value): array => ['social_icons' => ['size' => $value]];
    return [
      'no settings' => [[], []],
      'scheme 0 is none' => [['current_theme' => 0], $scheme('none')],
      'scheme "0" is none' => [['current_theme' => '0'], $scheme('none')],
      'empty scheme is none' => [['current_theme' => ''], $scheme('none')],
      'a NULL stays NULL' => [['current_theme' => NULL], $scheme(NULL)],
      'boolean "0" is off' => [['equal_width' => '0'], $equal(FALSE)],
      'boolean 0 is off' => [['equal_width' => 0], $equal(FALSE)],
      'empty boolean is off' => [['equal_width' => ''], $equal(FALSE)],
      'a word is no boolean' => [['equal_width' => 'yes'], ['equal_width' => 'yes'], ['equal_width']],
      'integer "0" is 0' => [['social_media_size' => '0'], $size(0)],
      'empty integer is NULL' => [['social_media_size' => ''], $size(NULL)],
      'a fraction is no integer' => [
        ['social_media_size' => '2.5'],
        ['social_media_size' => '2.5'],
        ['social_media_size'],
      ],
      'a list is no string' => [['copyright_text' => ['a']], ['copyright_text' => ['a']], ['copyright_text']],
      'an empty string stays' => [['facebook_url' => ''], ['social_icons' => ['links' => ['facebook' => '']]]],
      'both names, same value' => [['equal_width' => '1'] + $equal(TRUE), $equal(TRUE)],
      'both names, the new one wins' => [['equal_width' => '1'] + $equal(FALSE), $equal(FALSE), [], ['equal_width']],
      'a single value in the way' => [
        ['equal_width' => '1', 'layout' => 'x'],
        ['equal_width' => '1', 'layout' => 'x'],
        ['equal_width'],
      ],
    ];
  }

}
