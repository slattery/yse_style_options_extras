<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\StyleOption;

use Drupal\Core\Form\FormStateInterface;
use Drupal\style_options\Plugin\StyleOptionPluginBase;
use Drupal\yse_style_options_extras\ConfiguredValuesTrait;

/**
 * Define the data attribute option plugin.
 *
 * @StyleOption(
 *   id = "yse_data_attribute",
 *   label = @Translation("Data Attribute"),
 *   weight = 1000
 * )
 */
class YseDataAttribute extends StyleOptionPluginBase {

  use ConfiguredValuesTrait;

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(
    array $form,
    FormStateInterface $form_state,
  ): array {
    $method = $this->getConfiguration('method');
    $element = [
      '#type' => 'textarea',
      '#title' => $this->getLabel(),
      '#default_value' => $this->getValue('css_attr') ?? $this->getDefaultInput(),
      '#description' => $this->getConfiguration('description'),
    ];

    if ($method === 'set_boolean_true') {
      $element['#type'] = 'checkbox';
      $element['#return_value'] = 'true';
    }

    if ($this->hasConfiguration('params')) {
      $element['#type'] = 'number';
      foreach ($this->getConfiguration('params') as $pair) {
        $element[$pair['param']] = $pair['value'];
      }
    }

    $choices = $this->getConfiguration('options') ?: [];
    if ($method === 'set_boolean_string') {
      $element['#type'] = 'radios';
      $element['#default_value'] = $this->getValue('css_attr') ?? ($this->getBooleanDefault() ?: 'false');
      $element['#options'] = ['true' => $this->t('True'), 'false' => $this->t('False')];
      foreach ($choices as $choice) {
        $value = $this->booleanToString($choice['value'] ?? NULL);
        if (isset($element['#options'][$value])) {
          $element['#options'][$value] = $choice['label'];
        }
      }
    }
    elseif ($choices) {
      $element['#type'] = 'select';
      $element['#options'] = array_map(fn ($choice) => $choice['label'], $choices);
      if ($this->hasConfiguration('multiple')) {
        $element['#multiple'] = TRUE;
      }
    }

    if ($element['#type'] === 'textarea' && $this->hasConfiguration('placeholder')) {
      $element['#placeholder'] = $this->getConfiguration('placeholder');
    }

    $form['css_attr'] = $element;
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $build) {
    $attribute = $this->getConfiguration('attribute') ?? $this->getOptionId();
    $method = $this->getConfiguration('method');

    if ($method === 'set_boolean_string') {
      $value = $this->getValue('css_attr') ?? $this->getBooleanDefault();
      if ($value) {
        $format = $this->getConfiguration('format');
        $build['#attributes'][$attribute] = $format ? sprintf($format, $value) : $value;
      }
      return $build;
    }

    $values = $this->getConfiguredValues('css_attr');
    // Several choices become a list with spaces, as in the class attribute.
    $value = count($values) > 1 ? implode(' ', $values) : reset($values);
    if (!$value) {
      return $build;
    }

    switch ($method) {
      case 'set_boolean_true':
        // The attribute has no value: it is there or not.
        $build['#attributes'][$attribute] = TRUE;
        break;

      case 'set_textentry':
        foreach ($this->parseTextentry((string) $value) as $name => $text) {
          $build['#attributes'][$name] = $text;
        }
        break;

      default:
        $build['#attributes'][$attribute] = $value;
    }
    return $build;
  }

  /**
   * Returns the default of the set_boolean_string method.
   *
   * @return string|null
   *   The string "true" or "false", or NULL if there is no default. FALSE
   *   without quotes in YAML counts as no default.
   */
  protected function getBooleanDefault(): ?string {
    $default = $this->getDefaultValue();
    return $default ? $this->booleanToString($default) : NULL;
  }

  /**
   * Turns booleans into strings, because true has no quotes in most YAML.
   */
  protected function booleanToString(mixed $value): string {
    return is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
  }

  /**
   * Parses a string of data attribute pairs.
   *
   * Each line has the name of an attribute that starts with "data-", and
   * optionally "|" and a value. Without a value, the value is TRUE.
   *
   * @param string $text
   *   The text, for example "data-foo|bar\ndata-baz".
   *
   * @return array
   *   The values, keyed by the name of the attribute.
   */
  protected function parseTextentry(string $text): array {
    $pairs = [];
    foreach (preg_split('/\R/', $text) as $line) {
      $pair = explode('|', trim($line, " \n\r\t\v\0"));
      $name = trim($pair[0], " \n\r\t\v\0");
      // Drupal does not check names. With a space in it, a name could add an
      // event handler, and so a script, to the page.
      if (str_starts_with($line, 'data-') && preg_match('/^data-[^\s"\'<>\/=]+$/', $name)) {
        $pairs[$name] = $pair[1] ?? TRUE;
      }
    }
    return $pairs;
  }

}
