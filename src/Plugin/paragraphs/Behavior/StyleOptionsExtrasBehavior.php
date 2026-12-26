<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\paragraphs\Behavior;

use Drupal\Component\Serialization\Exception\InvalidDataTypeException;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\style_options\Plugin\paragraphs\Behavior\StyleOptionBehavior;

/**
 * Adds a YAML field to store style options with the paragraph type.
 *
 * This class replaces the one of the style_options behavior, in
 * yse_style_options_extras_paragraphs_behavior_info_alter(). It has no plugin
 * annotation, because it must not be discovered as another behavior.
 */
class StyleOptionsExtrasBehavior extends StyleOptionBehavior {

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {
    $settings = $this->configuration['settings'] ?? NULL;
    $form['settings'] = [
      '#type' => 'textarea',
      '#attributes' => ['data-yaml-editor' => 'true'],
      '#title' => $this->t('Style Options Local Settings'),
      '#default_value' => $settings ? Yaml::encode($settings) : '',
      '#description' => $this->t('Add YAML style_options config or leave blank to use globals'),
    ];
    return parent::buildConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateConfigurationForm(array &$form, FormStateInterface $form_state) {
    parent::validateConfigurationForm($form, $form_state);
    try {
      $settings = Yaml::decode((string) $form_state->getValue('settings'));
    }
    catch (InvalidDataTypeException $e) {
      $form_state->setErrorByName('settings', $this->t('Invalid YAML syntax: @error', [
        '@error' => $e->getMessage(),
      ]));
      return;
    }
    if ($settings !== NULL && ($error = $this->findError($settings))) {
      $form_state->setErrorByName('settings', $error);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    $this->configuration['settings'] = Yaml::decode((string) $form_state->getValue('settings'));
    parent::submitConfigurationForm($form, $form_state);
  }

  /**
   * Checks settings for mistakes that would break pages or can't be saved.
   *
   * @param mixed $settings
   *   The decoded YAML.
   *
   * @return \Drupal\Core\StringTranslation\TranslatableMarkup|null
   *   The error message, or NULL if there is no error.
   */
  protected function findError(mixed $settings): ?TranslatableMarkup {
    if (!is_array($settings)) {
      return $this->t('The style options must have the keys "options" and "contexts".');
    }
    foreach (['options', 'contexts'] as $key) {
      if (isset($settings[$key]) && !is_array($settings[$key])) {
        return $this->t('"@key" must contain a list of names with their settings.', ['@key' => $key]);
      }
    }
    if ($key = $this->findKeyWithDot($settings)) {
      return $this->t('The name "@key" contains a dot, which is not supported here.', ['@key' => $key]);
    }
    return NULL;
  }

  /**
   * Finds a key with a dot, because Drupal can't store it in configuration.
   */
  protected function findKeyWithDot(array $settings): ?string {
    foreach ($settings as $key => $value) {
      if (str_contains((string) $key, '.')) {
        return $key;
      }
      if (is_array($value) && ($found = $this->findKeyWithDot($value))) {
        return $found;
      }
    }
    return NULL;
  }

}
