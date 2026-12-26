<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\StyleOption;

use Drupal\Core\Form\FormStateInterface;
use Drupal\style_options\Plugin\StyleOptionPluginBase;

/**
 * Defines the CSS variable option plugin.
 *
 * This writes to a separate css_vars attribute, which the theme has to print.
 * Use yse_inline_pair for new options.
 *
 * @StyleOption(
 *   id = "yse_css_variable",
 *   label = @Translation("CSS Variable")
 * )
 */
class YseCssVariable extends StyleOptionPluginBase {

  /**
   * {@inheritDoc}
   */
  public function buildConfigurationForm(
    array $form,
    FormStateInterface $form_state,
  ): array {

    $form['css_var'] = [
      '#type' => 'textfield',
      '#title' => $this->getLabel(),
      '#default_value' => $this->getValue('css_var') ?? $this->getDefaultValue(),
      '#wrapper_attributes' => [],
      '#description' => $this->getConfiguration('description'),
    ];

    if ($this->hasConfiguration('params')) {
      $form['css_var']['#type'] = 'number';
      $params = $this->getConfiguration('params');

      foreach ($params as $pair) {
        $form['css_var'][$pair['param']] = $pair['value'];
      }
    }

    if ($this->hasConfiguration('options')) {
      $form['css_var']['#type'] = 'select';
      $options = $this->getConfiguration()['options'];
      array_walk($options, function (&$option) {
        $option = $option['label'];
      });
      if ($this->hasConfiguration('multiple')) {
        $form['css_var']['#multiple'] = TRUE;
      }
      $form['css_var']['#options'] = $options;
    }

    return $form;
  }

  /**
   * {@inheritDoc}
   */
  public function build(array $build) {
    $value = $this->getValue('css_var');
    if (empty($value)) {
      return $build;
    }
    $name = $this->getConfiguration()['css_var'] ?? 'empty-var';
    if ($choices = $this->getConfiguration('options')) {
      $value = implode(' ', array_map(fn ($position) => $choices[$position]['value'] ?? '', (array) $value));
    }
    elseif ($format = $this->getConfiguration('format')) {
      $value = sprintf($format, $value);
    }
    $build['#attributes']['css_vars'][$name] = "--$name: $value;";
    return $build;
  }

}
