<?php

namespace Drupal\Tests\language_switcher_popup\Kernel;

use Drupal\Core\Config\Schema\SchemaCheckTrait;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the post update that fixes the types of existing settings.
 *
 * @group language_switcher_popup
 */
#[RunTestsInSeparateProcesses]
class SettingsSchemaUpdateTest extends KernelTestBase {

  use SchemaCheckTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'language', 'language_switcher_popup'];

  /**
   * {@inheritdoc}
   *
   * The test stores settings that don't match the schema, as old sites do.
   */
  // phpcs:ignore DrupalPractice.Objects.StrictSchemaDisabled.StrictConfigSchema
  protected $strictConfigSchema = FALSE;

  /**
   * Settings saved before the schema existed are valid after the update.
   */
  public function testIntegerFlagBecomesBoolean(): void {
    $this->installConfig(['language_switcher_popup']);
    $name = 'language_switcher_popup.settings';
    // What production sites store: the checkbox value as an integer.
    $this->config($name)->setData([
      'enable_popup' => 1,
      'message_en' => 'Note: Changing the language clears your search',
      'confirm_en' => 'Continue',
      'cancel_en' => 'Cancel',
    ])->save(TRUE);
    $typed = \Drupal::service('config.typed');
    $this->assertIsArray($this->checkConfigSchema($typed, $name, $this->config($name)->getRawData()));

    \Drupal::moduleHandler()->loadInclude('language_switcher_popup', 'php', 'language_switcher_popup.post_update');
    language_switcher_popup_post_update_settings_schema_types();

    $data = $this->config($name)->getRawData();
    $this->assertTrue($data['enable_popup']);
    $this->assertSame('Note: Changing the language clears your search', $data['message_en']);
    $this->assertTrue($this->checkConfigSchema($typed, $name, $data));
  }

}
