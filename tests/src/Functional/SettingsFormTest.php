<?php

namespace Drupal\Tests\language_switcher_popup\Functional;

use Drupal\language\Entity\ConfigurableLanguage;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the Language Switcher Popup settings form.
 *
 * @group language_switcher_popup
 */
#[RunTestsInSeparateProcesses]
class SettingsFormTest extends LanguageSwitcherPopupTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['language', 'language_switcher_popup', 'help'];

  /**
   * The settings form path.
   */
  const PATH = 'admin/config/regional/language-switcher-popup';

  /**
   * A user who may administer site configuration.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $admin;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->admin = $this->drupalCreateUser([
      'administer site configuration',
      'access administration pages',
      'access help pages',
    ]);
  }

  /**
   * Tests who can reach the form, and the menu link to it.
   */
  public function testAccess(): void {
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($this->drupalCreateUser(['access administration pages']));
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(403);

    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Language Switcher Popup Settings');

    $this->drupalGet('admin/config/regional');
    $this->assertSession()->linkExists('Language Switcher Popup');
    $this->assertSession()->linkByHrefExists(self::PATH);
  }

  /**
   * Tests the form's defaults on a site with one language.
   */
  public function testDefaultsWithOneLanguage(): void {
    // The module installs its settings with only the popup enabled.
    $this->assertSame(
      ['enable_popup' => TRUE],
      array_diff_key($this->config('language_switcher_popup.settings')->get(), ['_core' => TRUE])
    );

    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->assertSession()->checkboxChecked('enable_popup');
    $this->assertSession()->pageTextContains('English (en)');
    $this->assertSession()->fieldValueEquals('message_en', self::DEFAULT_MESSAGE);
    $this->assertSession()->fieldValueEquals('confirm_en', 'Continue');
    $this->assertSession()->fieldValueEquals('cancel_en', 'Cancel');
    // Locked languages get no fields.
    $this->assertSession()->fieldNotExists('message_und');
    $this->assertSession()->fieldNotExists('message_zxx');
  }

  /**
   * Tests saving texts for several languages.
   */
  public function testSaveSeveralLanguages(): void {
    $this->addLanguages('fr', 'ar');
    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->assertSession()->pageTextContains('English (en)');
    $this->assertSession()->pageTextContains('French (fr)');
    $this->assertSession()->pageTextContains('Arabic (ar)');

    $this->submitForm([
      'message_en' => 'Note: Changing the language clears your search',
      'message_fr' => 'Note : Le changement de langue effacera votre recherche.',
      'confirm_fr' => 'Continuer',
      'cancel_fr' => 'Annuler',
      'message_ar' => 'ملاحظة: تغيير اللغة سيؤدي إلى مسح البحث',
      'confirm_ar' => 'استمرار',
      'cancel_ar' => 'إلغاء',
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');

    $config = $this->config('language_switcher_popup.settings');
    $this->assertTrue((bool) $config->get('enable_popup'));
    $this->assertSame('Note: Changing the language clears your search', $config->get('message_en'));
    $this->assertSame('Continue', $config->get('confirm_en'));
    $this->assertSame('Cancel', $config->get('cancel_en'));
    $this->assertSame('Note : Le changement de langue effacera votre recherche.', $config->get('message_fr'));
    $this->assertSame('Continuer', $config->get('confirm_fr'));
    $this->assertSame('Annuler', $config->get('cancel_fr'));
    $this->assertSame('ملاحظة: تغيير اللغة سيؤدي إلى مسح البحث', $config->get('message_ar'));
    $this->assertSame('استمرار', $config->get('confirm_ar'));
    $this->assertSame('إلغاء', $config->get('cancel_ar'));

    // The form shows the saved values.
    $this->drupalGet(self::PATH);
    $this->assertSession()->fieldValueEquals('message_fr', 'Note : Le changement de langue effacera votre recherche.');
    $this->assertSession()->fieldValueEquals('cancel_ar', 'إلغاء');
  }

  /**
   * Tests disabling the popup.
   */
  public function testDisable(): void {
    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->submitForm(['enable_popup' => FALSE], 'Save configuration');
    $this->assertFalse((bool) $this->config('language_switcher_popup.settings')->get('enable_popup'));
    $this->drupalGet(self::PATH);
    $this->assertSession()->checkboxNotChecked('enable_popup');

    $this->submitForm(['enable_popup' => TRUE], 'Save configuration');
    $this->assertTrue((bool) $this->config('language_switcher_popup.settings')->get('enable_popup'));
  }

  /**
   * Tests the button texts are required and the message is not.
   */
  public function testValidation(): void {
    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->submitForm([
      'confirm_en' => '',
      'cancel_en' => '',
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('Confirm Button Text field is required.');
    $this->assertSession()->pageTextContains('Cancel Button Text field is required.');
    $this->assertNull($this->config('language_switcher_popup.settings')->get('confirm_en'));

    // An empty message is saved, and the default is shown again.
    $this->submitForm([
      'message_en' => '',
      'confirm_en' => 'Yes',
      'cancel_en' => 'No',
    ], 'Save configuration');
    $this->assertSession()->pageTextContains('The configuration options have been saved.');
    $this->assertSame('', $this->config('language_switcher_popup.settings')->get('message_en'));
    $this->assertSession()->fieldValueEquals('message_en', self::DEFAULT_MESSAGE);
  }

  /**
   * Tests a language added after saving gets the default texts.
   */
  public function testLanguageAddedLater(): void {
    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->submitForm(['confirm_en' => 'OK'], 'Save configuration');

    $this->addLanguages('ta');
    $this->drupalGet(self::PATH);
    $this->assertSession()->fieldValueEquals('confirm_en', 'OK');
    $this->assertSession()->fieldValueEquals('message_ta', self::DEFAULT_MESSAGE);
    $this->assertSession()->fieldValueEquals('confirm_ta', 'Continue');
    $this->assertSession()->fieldValueEquals('cancel_ta', 'Cancel');
  }

  /**
   * Tests that language names and saved texts are escaped on the form.
   */
  public function testEscaping(): void {
    ConfigurableLanguage::create([
      'id' => 'xx',
      'label' => '<script>alert("name")</script>',
    ])->save();
    $this->rebuildContainer();
    $this->config('language_switcher_popup.settings')
      ->set('enable_popup', TRUE)
      ->set('message_xx', '</textarea><script>alert("message")</script>')
      ->set('confirm_xx', '"><script>alert("confirm")</script>')
      ->set('cancel_xx', 'Cancel')
      ->save();

    $this->drupalLogin($this->admin);
    $this->drupalGet(self::PATH);
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->responseNotContains('<script>alert(');
    $this->assertSession()->elementNotExists('css', 'details script');
    $this->assertSession()->elementTextContains('css', 'details summary', '(xx)');
    $this->assertSession()->fieldValueEquals('message_xx', '</textarea><script>alert("message")</script>');
    $this->assertSession()->fieldValueEquals('confirm_xx', '"><script>alert("confirm")</script>');
  }

  /**
   * Tests the module's help page.
   */
  public function testHelp(): void {
    $this->drupalLogin($this->admin);
    $this->drupalGet('admin/help/language_switcher_popup');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Shows a confirmation popup that search filters will be reset when users switch languages');
    $this->assertSession()->linkByHrefExists(self::PATH);
  }

}
