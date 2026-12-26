<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Unit;

use Drupal\yse_style_options_extras\Plugin\StyleOption\YseCssVariable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the yse_css_variable plugin.
 */
#[CoversClass(YseCssVariable::class)]
#[Group('yse_style_options_extras')]
class YseCssVariableTest extends StyleOptionPluginTestBase {

  /**
   * {@inheritdoc}
   */
  protected string $pluginClass = YseCssVariable::class;

  /**
   * {@inheritdoc}
   */
  protected string $key = 'css_var';

  /**
   * Tests the variables that are added.
   */
  public function testBuild(): void {
    $option = ['css_var' => 'radius', 'format' => '%spx'];
    $this->assertSame([], $this->getAttributes($option));
    $this->assertSame(['css_vars' => ['radius' => '--radius: 4px;']], $this->getAttributes($option, '4'));
    // The format is not used for choices.
    $option['options'] = self::CHOICES;
    $this->assertSame(['css_vars' => ['radius' => '--radius: left;']], $this->getAttributes($option, '1'));
  }

  /**
   * Tests the form element.
   */
  public function testForm(): void {
    $this->assertSame('textfield', $this->getElement([])['#type']);
    $this->assertSame(['None', 'Left', 'Right'], $this->getElement(['options' => self::CHOICES])['#options']);
    $element = $this->getElement(['params' => [['param' => '#min', 'value' => 1]]]);
    $this->assertSame('number', $element['#type']);
    $this->assertSame(1, $element['#min']);
  }

  /**
   * Tests an option with several choices.
   */
  public function testMultiple(): void {
    $option = ['css_var' => 'side', 'multiple' => TRUE, 'options' => self::CHOICES];
    $this->assertSame(
      ['css_vars' => ['side' => '--side: left right;']],
      $this->getAttributes($option, ['1' => '1', '2' => '2']),
    );
  }

}
