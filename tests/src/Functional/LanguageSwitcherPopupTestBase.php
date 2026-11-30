<?php

namespace Drupal\Tests\language_switcher_popup\Functional;

use Drupal\Tests\BrowserTestBase;
use Drupal\language\Entity\ConfigurableLanguage;

/**
 * Base class for language_switcher_popup browser tests.
 */
abstract class LanguageSwitcherPopupTestBase extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['language', 'language_switcher_popup'];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * The default popup message.
   */
  const DEFAULT_MESSAGE = 'Switching languages will reset your search filters. Do you want to continue?';

  /**
   * Adds languages to the site.
   *
   * @param string ...$langcodes
   *   The language codes.
   */
  protected function addLanguages(string ...$langcodes): void {
    foreach ($langcodes as $langcode) {
      ConfigurableLanguage::createFromLangcode($langcode)->save();
    }
    $this->rebuildContainer();
  }

  /**
   * Returns the popup's drupalSettings on the current page.
   *
   * @return array|null
   *   The settings, or NULL when the page has none.
   */
  protected function popupSettings(): ?array {
    return $this->getDrupalSettings()['languageSwitcherPopup'] ?? NULL;
  }

  /**
   * Asserts that the current page has the popup's library.
   */
  protected function assertLibraryAttached(): void {
    $settings = $this->getDrupalSettings();
    $this->assertStringContainsString('language_switcher_popup/language_switcher_popup', $settings['ajaxPageState']['libraries'] ?? '');
    $this->assertSession()->responseContains('language_switcher_popup/js/language_switcher_popup.js');
    $this->assertSession()->responseContains('language_switcher_popup/css/language_switcher_popup.css');
  }

}
