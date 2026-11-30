<?php

namespace Drupal\Tests\language_switcher_popup\Functional;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the popup's library and settings on rendered pages.
 *
 * @group language_switcher_popup
 */
#[RunTestsInSeparateProcesses]
class PopupPageTest extends LanguageSwitcherPopupTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'language',
    'language_switcher_popup',
    'block',
    'page_cache',
    'dynamic_page_cache',
  ];

  /**
   * Tests a front-end page on a site with one language.
   */
  public function testOneLanguage(): void {
    $this->drupalGet('user/login');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertLibraryAttached();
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
   * Tests pages of a site with several languages and a language switcher.
   */
  public function testSeveralLanguages(): void {
    $this->addLanguages('fr');
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', TRUE)
      ->set('message_en', 'Note: Changing the language clears your search')
      ->set('confirm_en', 'Continue')
      ->set('cancel_en', 'Cancel')
      ->set('message_fr', 'Note : Le changement de langue effacera votre recherche.')
      ->set('confirm_fr', 'Continuer')
      ->set('cancel_fr', 'Annuler')
      ->save();
    $this->drupalPlaceBlock('language_block:language_interface');

    foreach (['user/login', 'fr/user/login'] as $path) {
      $this->drupalGet($path);
      $this->assertSession()->statusCodeEquals(200);
      $this->assertLibraryAttached();
      // The language switcher links the script attaches to.
      $this->assertSession()->elementExists('css', 'li a[hreflang="fr"]');
      $this->assertSession()->elementExists('css', 'li a[hreflang="en"]');
      $this->assertSame([
        'enabled' => TRUE,
        'defaultLanguage' => 'en',
        'en' => [
          'message' => 'Note: Changing the language clears your search',
          'confirm' => 'Continue',
          'cancel' => 'Cancel',
        ],
        'fr' => [
          'message' => 'Note : Le changement de langue effacera votre recherche.',
          'confirm' => 'Continuer',
          'cancel' => 'Annuler',
        ],
      ], $this->popupSettings(), $path);
    }
    $this->assertSession()->elementAttributeContains('css', 'html', 'lang', 'fr');
  }

  /**
   * Tests that the library is also attached to admin pages.
   */
  public function testAdminPage(): void {
    $this->drupalLogin($this->drupalCreateUser([
      'access administration pages',
      'administer site configuration',
    ]));
    $this->drupalGet('admin/config');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertLibraryAttached();
    $this->assertTrue($this->popupSettings()['enabled']);
  }

  /**
   * Tests a disabled popup.
   */
  public function testDisabled(): void {
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', FALSE)
      ->save();
    $this->drupalGet('user/login');
    $this->assertLibraryAttached();
    $this->assertFalse($this->popupSettings()['enabled']);
  }

  /**
   * Tests that configured texts can't break out of the settings script.
   */
  public function testTextsAreEscaped(): void {
    $message = '</script><script>alert("message")</script><b>bold</b> & "quotes"';
    $confirm = '<img src=x onerror=alert("confirm")>';
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', TRUE)
      ->set('message_en', $message)
      ->set('confirm_en', $confirm)
      ->set('cancel_en', "It's")
      ->save();

    $this->drupalGet('user/login');
    $this->assertSession()->responseNotContains('<script>alert(');
    $this->assertSession()->responseNotContains('<img src=x');
    $this->assertSession()->responseNotContains('<b>bold</b>');
    // The settings carry the texts unchanged, as data.
    $this->assertSame([
      'message' => $message,
      'confirm' => $confirm,
      'cancel' => "It's",
    ], $this->popupSettings()['en']);
  }

  /**
   * Tests that pages cached for anonymous users follow settings changes.
   */
  public function testPageCacheInvalidatedOnSave(): void {
    $this->drupalGet('user/login');
    $this->drupalGet('user/login');
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
    $this->assertSame(self::DEFAULT_MESSAGE, $this->popupSettings()['en']['message']);

    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', FALSE)
      ->set('message_en', 'Changed message')
      ->save();

    $this->drupalGet('user/login');
    $this->assertFalse($this->popupSettings()['enabled']);
    $this->assertSame('Changed message', $this->popupSettings()['en']['message']);
  }

  /**
   * Tests that pages cached for anonymous users follow new languages.
   */
  public function testPageCacheInvalidatedOnNewLanguage(): void {
    $this->drupalGet('user/login');
    $this->drupalGet('user/login');
    $this->assertSession()->responseHeaderEquals('X-Drupal-Cache', 'HIT');
    $this->assertArrayNotHasKey('fr', $this->popupSettings());

    $this->addLanguages('fr');
    $this->drupalGet('user/login');
    $this->assertArrayHasKey('fr', $this->popupSettings());
  }

}
