<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Unit;

use Drupal\yse_style_options_extras\Plugin\StyleOption\YseInlinePair;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the yse_inline_pair plugin.
 */
#[CoversClass(YseInlinePair::class)]
#[Group('yse_style_options_extras')]
class YseInlinePairTest extends StyleOptionPluginTestBase {

  /**
   * {@inheritdoc}
   */
  protected string $pluginClass = YseInlinePair::class;

  /**
   * {@inheritdoc}
   */
  protected string $key = 'in_pair';

  /**
   * Tests plain values.
   */
  public function testBuild(): void {
    $option = ['property' => 'text-align', 'options' => self::CHOICES];
    $this->assertSame([], $this->getAttributes($option));
    $this->assertSame([], $this->getAttributes($option, '0'));
    $this->assertSame(['style' => 'text-align: left; '], $this->getAttributes($option, '1'));
    $this->assertSame(['style' => 'width: 4px; '], $this->getAttributes(['property' => 'width', 'format' => '%spx'], '4'));
    $this->assertSame(['style' => 'width: auto; '], $this->getAttributes(['property' => 'width', 'default' => 'auto']));
    // Without a property, the name of the option becomes a variable.
    $this->assertSame(['style' => '--my-option: 4; '], $this->getAttributes([], '4'));
  }

  /**
   * Tests that values that are variables are wrapped in var().
   */
  public function testVariables(): void {
    $option = ['property' => 'color', 'format' => '--color-%s'];
    $this->assertSame(['style' => 'color: var(--color-blue, #00f); '], $this->getAttributes($option + ['fallback' => '#00f'], 'blue'));
    $this->assertSame(['style' => 'color: var(--color-blue, var(--main)); '], $this->getAttributes($option + ['fallback' => '--main'], 'blue'));
  }

  /**
   * Tests that pairs are added to the existing style.
   */
  public function testExistingStyle(): void {
    $build = ['#attributes' => ['style' => 'color: var(--a, #000); width: 1px']];
    $this->assertSame(
      ['style' => 'color: var(--a, #000); width: 4px; '],
      $this->getAttributes(['property' => 'width'], '4px', $build),
    );
  }

  /**
   * Tests the form element.
   */
  public function testForm(): void {
    $option = ['property' => 'width'];
    $this->assertSame('textfield', $this->getElement($option)['#type']);
    $this->assertSame(['None', 'Left', 'Right'], $this->getElement($option + ['options' => self::CHOICES])['#options']);
    $element = $this->getElement($option + ['params' => [['param' => '#max', 'value' => 9]]]);
    $this->assertSame('number', $element['#type']);
    $this->assertSame(9, $element['#max']);
  }

  /**
   * Tests variables without a fallback, and numbers, which gave errors.
   */
  public function testValuesWithErrors(): void {
    $this->assertSame(['style' => 'color: var(--blue); '], $this->getAttributes(['property' => 'color'], '--blue'));
    $option = [
      'property' => 'z-index',
      'options' => [['label' => 'None', 'value' => ''], ['label' => 'Up', 'value' => 5]],
    ];
    $this->assertSame(['style' => 'z-index: 5; '], $this->getAttributes($option, '1'));
  }

  /**
   * Tests an option with several choices.
   */
  public function testMultiple(): void {
    $option = ['property' => 'margin', 'format' => '--space-%s', 'multiple' => TRUE, 'options' => self::CHOICES];
    $this->assertSame(
      ['style' => 'margin: var(--space-left) var(--space-right); '],
      $this->getAttributes($option, ['1' => '1', '2' => '2']),
    );
    $this->assertTrue($this->getElement($option)['#multiple']);
    $this->assertSame([1, 2], $this->getElement($option + ['default' => ['left', 'right']])['#default_value']);
  }

  /**
   * Tests that the default can be a position or a value.
   */
  public function testDefault(): void {
    $option = ['property' => 'text-align', 'options' => self::CHOICES];
    foreach ([1, '1', 'left'] as $default) {
      $this->assertSame(['style' => 'text-align: left; '], $this->getAttributes($option + ['default' => $default]));
      $this->assertEquals(1, $this->getElement($option + ['default' => $default])['#default_value']);
    }
    // What the editor chose wins.
    $this->assertSame(['style' => 'text-align: right; '], $this->getAttributes($option + ['default' => 'left'], '2'));
    // An unknown default, and an empty choice.
    $this->assertSame([], $this->getAttributes($option + ['default' => 'top']));
    $this->assertSame([], $this->getAttributes($option + ['default' => 0, 'format' => '--x-%s']));
    // The first choice can be the default.
    $option['options'] = array_slice(self::CHOICES, 1);
    $this->assertSame(['style' => 'text-align: left; '], $this->getAttributes($option + ['default' => 'left']));
  }

  /**
   * Tests that options without a property have a field.
   */
  public function testFormWithoutProperty(): void {
    $this->assertSame('textfield', $this->getElement([])['#type']);
  }

}
