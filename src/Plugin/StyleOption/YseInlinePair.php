<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\StyleOption;

use Drupal\Component\Utility\Html;
use Drupal\Core\Form\FormStateInterface;
use Drupal\style_options\Plugin\StyleOptionPluginBase;
use Drupal\yse_style_options_extras\ConfiguredValuesTrait;

/**
 * Defines the inline pair option plugin.
 *
 * @StyleOption(
 *   id = "yse_inline_pair",
 *   label = @Translation("CSS Inline Pair"),
 *   weight = 1000
 * )
 */
class YseInlinePair extends StyleOptionPluginBase {

  use ConfiguredValuesTrait;

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(
    array $form,
    FormStateInterface $form_state,
  ): array {
    $element = [
      '#type' => 'textfield',
      '#title' => $this->getLabel(),
      '#default_value' => $this->getValue('in_pair') ?? $this->getDefaultInput(),
      '#wrapper_attributes' => [],
      '#description' => $this->getConfiguration('description'),
    ];

    if ($this->hasConfiguration('params')) {
      $element['#type'] = 'number';
      foreach ($this->getConfiguration('params') as $pair) {
        $element[$pair['param']] = $pair['value'];
      }
    }

    if ($this->hasConfiguration('options')) {
      $element['#type'] = 'select';
      $element['#options'] = array_map(fn ($choice) => $choice['label'], $this->getConfiguration('options'));
      if ($this->hasConfiguration('multiple')) {
        $element['#multiple'] = TRUE;
      }
    }

    $form['in_pair'] = $element;
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function build(array $build) {
    $values = array_map($this->wrapVariable(...), array_filter($this->getConfiguredValues('in_pair')));
    if (!$values) {
      return $build;
    }
    $property = $this->getConfiguration('property') ?? $this->generateCssProperty($this->getOptionId());
    // Other plugins may have set a style: keep it, except for this property.
    $pairs = $this->parseInlineCss($build['#attributes']['style'] ?? NULL);
    $pairs[$property] = implode(' ', $values);
    $build['#attributes']['style'] = $this->buildInlineCss($pairs);
    return $build;
  }

  /**
   * Wraps the name of a CSS variable in var(), and leaves other values as is.
   */
  protected function wrapVariable(mixed $value): string {
    $value = (string) $value;
    if (!str_starts_with($value, '--')) {
      return $value;
    }
    $fallback = (string) ($this->getConfiguration()['fallback'] ?? '');
    if (str_starts_with($fallback, '--')) {
      $fallback = "var($fallback)";
    }
    return $fallback ? "var($value, $fallback)" : "var($value)";
  }

  /**
   * Parses an inline CSS string.
   *
   * @param string|null $css
   *   The value of a style attribute.
   *
   * @return array
   *   The values, keyed by property.
   */
  protected function parseInlineCss(?string $css): array {
    if (!$css) {
      return [];
    }
    $pattern = '/(?:^|;)\s*(?P<property>[-\w]+(?:-\w+)*)\s*:\s*(?P<value>(?:var\(--[^)]+\)|[^;"\']*|"(?:[^"]*|\\")+"|\'(?:[^\']*|\\\')+")+)/m';
    preg_match_all($pattern, $css, $matches);
    return array_combine($matches['property'], $matches['value']);
  }

  /**
   * Builds an inline CSS string.
   *
   * @param array $pairs
   *   The values, keyed by property.
   */
  protected function buildInlineCss(array $pairs): string {
    $css = '';
    foreach ($pairs as $property => $value) {
      $css .= "$property: $value; ";
    }
    return $css;
  }

  /**
   * Turns the name of an option into the name of a CSS variable.
   */
  protected function generateCssProperty(string $option_id): string {
    return '--' . mb_strtolower(Html::cleanCssIdentifier($option_id));
  }

}
