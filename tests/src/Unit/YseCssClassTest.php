<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Unit;

use Drupal\yse_style_options_extras\Plugin\StyleOption\YseCssClass;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the yse_css_class plugin.
 */
#[CoversClass(YseCssClass::class)]
#[Group('yse_style_options_extras')]
class YseCssClassTest extends StyleOptionPluginTestBase {

  /**
   * {@inheritdoc}
   */
  protected string $pluginClass = YseCssClass::class;

  /**
   * {@inheritdoc}
   */
  protected string $key = 'css_class';

  /**
   * Choices for options that use classes.
   */
  protected const CLASSES = [
    ['label' => 'None', 'class' => ''],
    ['label' => 'Nullify', 'class' => 'nullify'],
    ['label' => 'Box', 'class' => 'box box--blue'],
  ];

  /**
   * Tests the classes that are added.
   */
  public function testBuild(): void {
    $select = ['options' => self::CLASSES];
    $this->assertSame([], $this->getAttributes($select));
    $this->assertSame([], $this->getAttributes($select, '0'));
    $this->assertSame(['class' => ['nullify--my_option']], $this->getAttributes($select, '1'));
    $this->assertSame(['class' => ['box', 'box--blue']], $this->getAttributes($select, '2'));
    $this->assertSame(['class' => ['a', 'b']], $this->getAttributes([], 'a b'));
    $this->assertSame(['class' => ['old', 'new']], $this->getAttributes([], 'new', ['#attributes' => ['class' => ['old']]]));
    // The default is only used in the form.
    $this->assertSame([], $this->getAttributes($select + ['default' => 2]));
  }

  /**
   * Tests an option with several choices.
   */
  public function testMultiple(): void {
    $select = ['options' => self::CLASSES, 'multiple' => TRUE];
    $this->assertSame(
      ['class' => ['nullify--my_option', 'box box--blue']],
      $this->getAttributes($select, ['1' => '1', '2' => '2']),
    );
    $this->assertTrue($this->getElement($select)['#multiple']);
  }

  /**
   * Tests the form element.
   */
  public function testForm(): void {
    $this->assertSame('textfield', $this->getElement([])['#type']);
    $element = $this->getElement(['options' => self::CLASSES, 'default' => 2]);
    $this->assertSame('select', $element['#type']);
    $this->assertSame(['None', 'Nullify', 'Box'], $element['#options']);
    $this->assertSame(2, $element['#default_value']);
  }

  /**
   * Tests a choice that was removed from the list.
   */
  public function testRemovedChoice(): void {
    $select = ['options' => self::CLASSES, 'multiple' => TRUE];
    $this->assertSame(['class' => ['nullify--my_option']], $this->getAttributes($select, ['1' => '1', '9' => '9']));
  }

}
