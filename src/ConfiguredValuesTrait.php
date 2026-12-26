<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras;

/**
 * Finds the values of style options with a list of choices or free input.
 *
 * Forms submit the position of a choice in the list, and that is what is
 * stored. The default can be a position or the value of a choice.
 */
trait ConfiguredValuesTrait {

  /**
   * Returns the default as the form element expects it.
   *
   * @return mixed
   *   For lists of choices, the position (or positions, if several choices are
   *   allowed) or NULL if there is no such choice. Otherwise, the default.
   */
  protected function getDefaultInput(): mixed {
    $default = $this->getDefaultValue();
    $choices = $this->getConfiguration('options');
    if ($default === NULL || !$choices) {
      return $default;
    }
    $positions = [];
    foreach ((array) $default as $item) {
      $position = $this->findPosition($choices, (string) $item);
      if ($position !== NULL) {
        $positions[] = $position;
      }
    }
    return $this->hasConfiguration('multiple') ? $positions : ($positions[0] ?? NULL);
  }

  /**
   * Finds the position of a choice.
   *
   * @param array $choices
   *   The choices.
   * @param string $item
   *   A position, or the value of a choice. If it could be both, it is a
   *   position.
   */
  protected function findPosition(array $choices, string $item): int|string|null {
    if (isset($choices[$item])) {
      return $item;
    }
    foreach ($choices as $position => $choice) {
      if (isset($choice['value']) && (string) $choice['value'] === $item) {
        return $position;
      }
    }
    return NULL;
  }

  /**
   * Returns the values to show, formatted.
   *
   * @param string $key
   *   The key of the stored input.
   *
   * @return array
   *   The values. Empty if nothing was chosen and there is no default.
   */
  protected function getConfiguredValues(string $key): array {
    $choices = $this->getConfiguration('options') ?: [];
    $format = $this->getConfiguration('format');
    $input = $this->getValue($key);
    if ($input === NULL) {
      $input = $this->getDefaultInput();
      // The first choice can be the default, but an empty text can't.
      if ($input === NULL || (!$choices && empty($input))) {
        return [];
      }
    }
    elseif (empty($input)) {
      return [];
    }

    $values = [];
    foreach ((array) $input as $item) {
      $value = $choices ? ($choices[$item]['value'] ?? NULL) : $item;
      if ($value !== NULL && $value !== '') {
        $values[] = $format ? sprintf($format, $value) : $value;
      }
    }
    return $values;
  }

}
