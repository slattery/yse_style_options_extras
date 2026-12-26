<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Unit;

use Drupal\yse_style_options_extras\Plugin\StyleOption\YseDataAttribute;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the yse_data_attribute plugin.
 */
#[CoversClass(YseDataAttribute::class)]
#[Group('yse_style_options_extras')]
class YseDataAttributeTest extends StyleOptionPluginTestBase {

  /**
   * {@inheritdoc}
   */
  protected string $pluginClass = YseDataAttribute::class;

  /**
   * {@inheritdoc}
   */
  protected string $key = 'css_attr';

  /**
   * Tests the set_attribute method, which is the default.
   */
  public function testSetAttribute(): void {
    $option = ['attribute' => 'data-align', 'options' => self::CHOICES];
    $this->assertSame([], $this->getAttributes($option));
    $this->assertSame([], $this->getAttributes($option, '0'));
    $this->assertSame(['data-align' => 'left'], $this->getAttributes($option, '1'));
    $this->assertSame(['data-align' => 'to-left'], $this->getAttributes($option + ['format' => 'to-%s'], '1'));
    $this->assertSame(['data-align' => 'x'], $this->getAttributes(['attribute' => 'data-align', 'default' => 'x']));
    // Without an attribute, the name of the option is used.
    $this->assertSame(['my_option' => 'x'], $this->getAttributes([], 'x'));
  }

  /**
   * Tests the set_boolean_true method.
   */
  public function testSetBooleanTrue(): void {
    $option = ['attribute' => 'data-lazy', 'method' => 'set_boolean_true'];
    $this->assertSame([], $this->getAttributes($option));
    $this->assertSame([], $this->getAttributes($option, 0));
    $this->assertSame(['data-lazy' => TRUE], $this->getAttributes($option, 'true'));
    $this->assertSame('checkbox', $this->getElement($option)['#type']);
  }

  /**
   * Tests the set_boolean_string method.
   */
  public function testSetBooleanString(): void {
    $option = ['attribute' => 'data-play', 'method' => 'set_boolean_string'];
    $this->assertSame([], $this->getAttributes($option));
    $this->assertSame(['data-play' => 'true'], $this->getAttributes($option, 'true'));
    $this->assertSame(['data-play' => 'false'], $this->getAttributes($option, 'false'));
    $this->assertSame(['data-play' => 'true'], $this->getAttributes($option + ['default' => 'true']));

    $this->assertSame(['data-play' => 'is-true'], $this->getAttributes($option + ['format' => 'is-%s'], 'true'));

    $element = $this->getElement($option);
    $this->assertSame('radios', $element['#type']);
    $this->assertSame('false', $element['#default_value']);
    $option['options'] = [['label' => 'On', 'value' => 'true'], ['label' => 'Off', 'value' => 'false']];
    $this->assertSame(['true' => 'On', 'false' => 'Off'], $this->getElement($option)['#options']);
  }

  /**
   * Tests the set_textentry method.
   */
  public function testSetTextentry(): void {
    $this->assertSame(
      ['data-id' => 'hero', 'data-active' => TRUE],
      $this->getAttributes(['method' => 'set_textentry'], "data-id|hero\r\nid|main\ndata-active"),
    );
  }

  /**
   * Tests that the text can't add other attributes, such as event handlers.
   */
  public function testSetTextentryNames(): void {
    $text = implode("\n", [
      'data-x onmouseover|alert(1)',
      "data-x\tonclick|alert(1)",
      'data-x/onclick|alert(1)',
      'data-x=y',
      'data-x>',
      'data-',
      'data-ok | a b',
    ]);
    $this->assertSame(['data-ok' => ' a b'], $this->getAttributes(['method' => 'set_textentry'], $text));
  }

  /**
   * Tests the form element.
   */
  public function testForm(): void {
    $option = ['attribute' => 'data-a'];
    $element = $this->getElement($option + ['placeholder' => 'Example']);
    $this->assertSame('textarea', $element['#type']);
    $this->assertSame('Example', $element['#placeholder']);
    $this->assertSame(['None', 'Left', 'Right'], $this->getElement($option + ['options' => self::CHOICES])['#options']);
    $element = $this->getElement($option + ['params' => [['param' => '#min', 'value' => 0]]]);
    $this->assertSame('number', $element['#type']);
    $this->assertSame(0, $element['#min']);
  }

  /**
   * Tests an option with several choices.
   */
  public function testMultiple(): void {
    $option = ['attribute' => 'data-a', 'multiple' => TRUE, 'options' => self::CHOICES];
    $this->assertSame(['data-a' => 'left right'], $this->getAttributes($option, ['1' => '1', '2' => '2']));
  }

  /**
   * Tests that the default can be a position or a value.
   */
  public function testDefault(): void {
    $option = [
      'attribute' => 'data-delay',
      'format' => '%sms',
      'options' => [['label' => 'None', 'value' => '0'], ['label' => 'Short', 'value' => '150']],
    ];
    $this->assertSame(['data-delay' => '0ms'], $this->getAttributes($option + ['default' => '0']));
    $this->assertSame(['data-delay' => '150ms'], $this->getAttributes($option + ['default' => '150']));
    $this->assertSame(['data-delay' => '150ms'], $this->getAttributes($option + ['default' => 1]));
    // A choice that was removed.
    $this->assertSame([], $this->getAttributes($option, '9'));
  }

  /**
   * Tests booleans without quotes in the YAML.
   */
  public function testSetBooleanStringWithBooleans(): void {
    $option = [
      'attribute' => 'data-play',
      'method' => 'set_boolean_string',
      'default' => TRUE,
      'options' => [['label' => 'On', 'value' => TRUE], ['label' => 'Off', 'value' => FALSE]],
    ];
    $this->assertSame(['data-play' => 'true'], $this->getAttributes($option));
    $element = $this->getElement($option);
    $this->assertSame(['true' => 'On', 'false' => 'Off'], $element['#options']);
    $this->assertSame('true', $element['#default_value']);
  }

  /**
   * Tests that options without an attribute have a field.
   */
  public function testFormWithoutAttribute(): void {
    $this->assertSame('textarea', $this->getElement(['method' => 'set_textentry'])['#type']);
  }

}
