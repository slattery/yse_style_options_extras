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

}
