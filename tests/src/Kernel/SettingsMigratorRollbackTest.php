<?php

declare(strict_types=1);

namespace Drupal\Tests\drupal8_w3css_theme\Kernel;

use Drupal\Core\Config\StorageInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\drupal8_w3css_theme\Upgrade\SettingsMigrator;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * A settings update that fails half way puts the old settings back.
 *
 * WHY THIS EXISTS. A theme's settings can be stored in more than one config
 * collection, for example one per language. If the second write fails, the
 * first is already saved. Without the rollback the theme is left half migrated.
 *
 * @license SPDX-License-Identifier: GPL-2.0-or-later
 *
 * @group d8w3css
 */
#[Group('d8w3css')]
#[RunTestsInSeparateProcesses]
class SettingsMigratorRollbackTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system'];

  /**
   * {@inheritdoc}
   *
   * The 2.x keys this test stores have no schema in 3.0.
   */
  protected static $configSchemaCheckerExclusions = [SettingsMigrator::THEME . '.settings'];

  /**
   * The config object under test.
   */
  private const NAME = SettingsMigrator::THEME . '.settings';

  /**
   * The second collection.
   */
  private const COLLECTION = 'language.fr';

  /**
   * A failed write restores the collection that was already written.
   */
  public function testFailedWriteRestoresTheOldConfig(): void {
    $this->container->get('theme_installer')->install([SettingsMigrator::THEME]);
    $active = $this->container->get('config.storage');
    $french = $active->createCollection(self::COLLECTION);
    $old = ['equal_width' => '1', 'copyright_text' => 'Mine'];
    $oldFrench = ['copyright_text' => 'Le mien'];
    $this->config(self::NAME)->setData($old)->save();
    $french->write(self::NAME, $oldFrench);

    // The first write to the French collection fails, as a full disk or a lost
    // database connection would. The state at that moment is kept.
    $duringFailure = NULL;
    $failing = $this->createStub(StorageInterface::class);
    $failing->method('read')->willReturnCallback($french->read(...));
    $failing->method('write')->willReturnCallback(function (string $name, array $data) use ($active, $french, &$duringFailure): bool {
      if ($duringFailure === NULL) {
        $duringFailure = $active->read($name);
        throw new \RuntimeException('Write failed.');
      }
      return $french->write($name, $data);
    });
    $storage = $this->createStub(StorageInterface::class);
    $storage->method('getAllCollectionNames')->willReturn([self::COLLECTION]);
    $storage->method('createCollection')->willReturnCallback(static fn (string $collection): StorageInterface => $collection === self::COLLECTION ? $failing : $active);

    $message = '';
    try {
      $this->migrator($storage)->migrateTheme(SettingsMigrator::THEME);
    }
    catch (\RuntimeException $e) {
      $message = $e->getMessage();
    }

    $this->assertSame('Write failed.', $message, 'The error reaches the update.');
    $this->assertIsArray($duringFailure);
    $this->assertArrayNotHasKey('equal_width', $duringFailure, 'Control: the first collection was already migrated.');
    $this->assertSame($old, $active->read(self::NAME), 'The stored settings are the old ones again.');
    $this->assertSame($old, $this->config(self::NAME)->getRawData(), 'So are the settings the site reads.');
    $this->assertSame($oldFrench, $french->read(self::NAME));

    // Control: the same settings do move when no write fails.
    $this->migrator($active)->migrateTheme(SettingsMigrator::THEME);
    $this->assertSame(['layout' => ['equal_columns' => TRUE], 'footer' => ['copyright_text' => 'Mine']], $active->read(self::NAME));
    $this->assertSame(['footer' => ['copyright_text' => 'Le mien']], $french->read(self::NAME));
  }

  /**
   * Builds the migrator on a given storage.
   */
  private function migrator(StorageInterface $storage): SettingsMigrator {
    return new SettingsMigrator(
      $this->container->get('config.factory'),
      $storage,
      $this->container->get('keyvalue')->get(SettingsMigrator::BACKUP_COLLECTION),
      $this->container->get('extension.list.theme'),
      $this->container->get('extension.list.module'),
      $this->container->get('config.typed'),
      $this->container->get('logger.factory')->get(SettingsMigrator::THEME),
    );
  }

}
