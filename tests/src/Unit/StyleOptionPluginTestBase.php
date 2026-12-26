<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Unit;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Render\Renderer;
use Drupal\Tests\UnitTestCase;
use Drupal\style_options\Plugin\StyleOptionPluginBase;

/**
 * Base class for tests of the style option plugins.
 */
abstract class StyleOptionPluginTestBase extends UnitTestCase {

  /**
   * Choices for options that use values.
   */
  protected const CHOICES = [
    ['label' => 'None', 'value' => ''],
    ['label' => 'Left', 'value' => 'left'],
    ['label' => 'Right', 'value' => 'right'],
  ];

  /**
   * The class of the plugin to test.
   *
   * @var class-string<\Drupal\style_options\Plugin\StyleOptionPluginBase>
   */
  protected string $pluginClass;

  /**
   * The key of the plugin's value and form element.
   */
  protected string $key;

  /**
   * Creates a plugin for an option named "my_option".
   *
   * @param array $configuration
   *   The definition of the option.
   * @param mixed $value
   *   The stored value, or NULL if nothing is stored.
   */
  protected function createPlugin(array $configuration, mixed $value = NULL): StyleOptionPluginBase {
    $plugin = new ($this->pluginClass)(
      $configuration + ['option_id' => 'my_option', 'label' => 'My option'],
      'test',
      ['label' => 'Test'],
      $this->createStub(Renderer::class),
      $this->createStub(EntityTypeManagerInterface::class),
    );
    $plugin->setStringTranslation($this->getStringTranslationStub());
    // Style Options passes NULL if nothing is stored for the option.
    $plugin->setValues($value === NULL ? NULL : [$this->key => $value]);
    return $plugin;
  }

  /**
   * Returns the attributes that a plugin adds to a paragraph.
   */
  protected function getAttributes(array $configuration, mixed $value = NULL, array $build = []): array {
    return $this->createPlugin($configuration, $value)->build($build)['#attributes'] ?? [];
  }

  /**
   * Returns the form element of a plugin.
   */
  protected function getElement(array $configuration, mixed $value = NULL): ?array {
    $form = $this->createPlugin($configuration, $value)->buildConfigurationForm([], new FormState());
    return $form[$this->key] ?? NULL;
  }

}
