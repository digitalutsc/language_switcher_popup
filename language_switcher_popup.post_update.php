<?php

/**
 * @file
 * Post update functions for Language Switcher Popup.
 */

/**
 * Store the settings with the types of the new config schema.
 */
function language_switcher_popup_post_update_settings_schema_types() {
  // Sites saved "enable_popup" as the integer 1 or 0 before the module had a
  // schema; saving casts each value to its schema type (boolean, string).
  $config = \Drupal::configFactory()->getEditable('language_switcher_popup.settings');
  if (!$config->isNew()) {
    $config->set('enable_popup', (bool) $config->get('enable_popup'))->save();
  }
}
