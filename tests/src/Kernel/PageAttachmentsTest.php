<?php

namespace Drupal\Tests\language_switcher_popup\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\language\Entity\ConfigurableLanguage;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests language_switcher_popup_page_attachments().
 *
 * @group language_switcher_popup
 */
#[RunTestsInSeparateProcesses]
class PageAttachmentsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'language',
    'language_switcher_popup',
  ];

  /**
   * The default popup message.
   */
  const DEFAULT_MESSAGE = 'Switching languages will reset your search filters. Do you want to continue?';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system', 'language']);
  }

  /**
   * Invokes the hook and returns what it attached.
   *
   * @return array
   *   The attachments array.
   */
  protected function attachments(): array {
    $attachments = [];
    language_switcher_popup_page_attachments($attachments);
    return $attachments;
  }

  /**
   * Returns the popup's drupalSettings with every value cast to a string.
   *
   * @return array
   *   The settings; translated defaults become plain strings.
   */
  protected function popupSettings(): array {
    $settings = $this->attachments()['#attached']['drupalSettings']['languageSwitcherPopup'];
    array_walk_recursive($settings, function (&$value) {
      if (is_object($value)) {
        $value = (string) $value;
      }
    });
    return $settings;
  }

  /**
   * Tests the library and the defaults with one language and no config.
   */
  public function testDefaultsWithOneLanguage(): void {
    $this->assertTrue($this->config('language_switcher_popup.settings')->isNew());

    $attachments = $this->attachments();
    $this->assertSame(['language_switcher_popup/language_switcher_popup'], $attachments['#attached']['library']);

    $this->assertSame([
      'enabled' => TRUE,
      'defaultLanguage' => 'en',
      'en' => [
        'message' => self::DEFAULT_MESSAGE,
        'confirm' => 'Continue',
        'cancel' => 'Cancel',
      ],
    ], $this->popupSettings());
  }

  /**
   * Tests several languages: configured texts and defaults for the rest.
   */
  public function testSeveralLanguages(): void {
    ConfigurableLanguage::createFromLangcode('fr')->save();
    ConfigurableLanguage::createFromLangcode('ar')->save();
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', TRUE)
      ->set('message_fr', 'Le changement de langue effacera votre recherche.')
      ->set('confirm_fr', 'Continuer')
      ->set('cancel_fr', 'Annuler')
      // Only the message is set for Arabic.
      ->set('message_ar', 'ملاحظة: تغيير اللغة سيؤدي إلى مسح البحث')
      ->save();

    $settings = $this->popupSettings();
    $this->assertTrue($settings['enabled']);
    $this->assertSame('en', $settings['defaultLanguage']);
    $this->assertSame([
      'message' => 'Le changement de langue effacera votre recherche.',
      'confirm' => 'Continuer',
      'cancel' => 'Annuler',
    ], $settings['fr']);
    $this->assertSame([
      'message' => 'ملاحظة: تغيير اللغة سيؤدي إلى مسح البحث',
      'confirm' => 'Continue',
      'cancel' => 'Cancel',
    ], $settings['ar']);
    $this->assertSame([
      'message' => self::DEFAULT_MESSAGE,
      'confirm' => 'Continue',
      'cancel' => 'Cancel',
    ], $settings['en']);
    // Locked languages (und, zxx) get no entry.
    $this->assertEqualsCanonicalizing(
      ['enabled', 'defaultLanguage', 'en', 'fr', 'ar'],
      array_keys($settings)
    );
  }

  /**
   * Tests the default language setting follows the site default.
   */
  public function testDefaultLanguage(): void {
    ConfigurableLanguage::createFromLangcode('ta')->save();
    $this->config('system.site')->set('default_langcode', 'ta')->save();
    $this->container->get('language_manager')->reset();

    $settings = $this->popupSettings();
    $this->assertSame('ta', $settings['defaultLanguage']);
    $this->assertArrayHasKey('ta', $settings);
    $this->assertArrayHasKey('en', $settings);
  }

  /**
   * Tests that a disabled popup is passed on as disabled.
   */
  public function testDisabled(): void {
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', FALSE)
      ->save();
    $settings = $this->popupSettings();
    $this->assertFalse($settings['enabled']);
    // The library and the texts are still attached.
    $this->assertSame(self::DEFAULT_MESSAGE, $settings['en']['message']);
  }

  /**
   * Tests empty configured texts fall back to the defaults.
   */
  public function testEmptyValuesUseDefaults(): void {
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', TRUE)
      ->set('message_en', '')
      ->set('confirm_en', '')
      ->set('cancel_en', '')
      ->save();
    $this->assertSame([
      'message' => self::DEFAULT_MESSAGE,
      'confirm' => 'Continue',
      'cancel' => 'Cancel',
    ], $this->popupSettings()['en']);
  }

  /**
   * Tests the attachments' cache tags.
   *
   * The settings are part of every page, so cached pages must be invalidated
   * when the module's settings or the site's languages change.
   */
  public function testCacheability(): void {
    $tags = $this->attachments()['#cache']['tags'] ?? [];
    $this->assertContains('config:language_switcher_popup.settings', $tags);
    $this->assertContains('config:configurable_language_list', $tags);
  }

}
