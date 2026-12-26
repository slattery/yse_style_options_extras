<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\KernelTests\KernelTestBase;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\style_options\StyleOptionConfigurationDiscovery;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests style options that are stored with a paragraph type.
 */
#[Group('yse_style_options_extras')]
#[RunTestsInSeparateProcesses]
class LocalSettingsTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'entity_reference_revisions',
    'paragraphs',
    'style_options',
    'yse_style_options_extras',
    'yse_style_options_extras_test',
  ];

  /**
   * Style options for a paragraph type named "card".
   */
  protected const YAML = <<<YAML
    options:
      align:
        plugin: yse_inline_pair
        label: Alignment
        property: text-align
        options:
          - { label: None, value: '' }
          - { label: Center, value: center }
    contexts:
      paragraphs:
        card:
          options:
            align: true
    YAML;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('paragraph');
  }

  /**
   * Submits the form of a paragraph type, and creates the type if needed.
   *
   * @return string[]
   *   The error messages, keyed by the name of the form element.
   */
  protected function submitSettings(string $id, string $yaml): array {
    $type = ParagraphsType::load($id);
    if (!$type) {
      $type = ParagraphsType::create(['id' => $id, 'label' => $id]);
      $type->save();
    }
    $form_object = \Drupal::entityTypeManager()->getFormObject('paragraphs_type', 'edit')->setEntity($type);
    $form_state = (new FormState())->setValues([
      'id' => $id,
      'label' => $id,
      'behavior_plugins' => [
        'style_options' => ['enabled' => 1, 'settings' => ['settings' => $yaml]],
      ],
      'op' => 'Save',
    ]);
    \Drupal::formBuilder()->submitForm($form_object, $form_state);
    // Style Options only reads the definitions once per request.
    \Drupal::getContainer()->set('style_options.discovery', NULL);
    return array_map('strval', $form_state->getErrors());
  }

  /**
   * Returns the discovery service.
   */
  protected function discovery(): StyleOptionConfigurationDiscovery {
    return \Drupal::service('style_options.discovery');
  }

  /**
   * Tests the settings from the form to the page.
   */
  public function testSettings(): void {
    $this->assertSame([], $this->submitSettings('card', self::YAML));
    $stored = $this->config('paragraphs.paragraphs_type.card')->get('behavior_plugins.style_options');
    $this->assertTrue($stored['enabled']);
    $this->assertSame('text-align', $stored['settings']['options']['align']['property']);

    // The form shows what is stored.
    $form = \Drupal::service('entity.form_builder')->getForm(ParagraphsType::load('card'), 'edit');
    $element = $form['behavior_plugins']['style_options']['settings']['settings'];
    $this->assertStringContainsString('property: text-align', $element['#value']);
    $this->assertSame('true', $element['#attributes']['data-yaml-editor']);

    $paragraph = Paragraph::create(['type' => 'card']);
    $paragraph->setBehaviorSettings('style_options', ['align' => ['in_pair' => '1']]);
    $paragraph->save();
    $build = \Drupal::entityTypeManager()->getViewBuilder('paragraph')->view($paragraph);
    $this->assertStringContainsString('style="text-align: center; "', (string) \Drupal::service('renderer')->renderRoot($build));
  }

  /**
   * Tests that the example file can be used as settings.
   */
  public function testExampleFile(): void {
    $this->assertSame([], $this->submitSettings('yse_bundle_hero_banner', file_get_contents(__DIR__ . '/../../../example.style_options.yml')));
    $paragraph = Paragraph::create(['type' => 'yse_bundle_hero_banner']);
    $paragraph->save();
    $build = \Drupal::entityTypeManager()->getViewBuilder('paragraph')->view($paragraph);
    $html = (string) \Drupal::service('renderer')->renderRoot($build);
    // Only the defaults are shown.
    $this->assertStringContainsString('data-animation-delay="0ms"', $html);
    $this->assertStringContainsString('data-autoplay="false"', $html);
    $this->assertStringContainsString('text-align: left; --accent-color: var(--color-blue, #0098ce); ', $html);
  }

  /**
   * Tests that empty settings are allowed.
   */
  public function testEmptySettings(): void {
    $this->assertSame([], $this->submitSettings('card', ''));
    $this->assertSame(['yse_style_options_extras_test'], array_keys($this->discovery()->getInstances()));
  }

  /**
   * Tests that settings and files are combined.
   */
  public function testCombinedWithFiles(): void {
    $this->submitSettings('card', self::YAML);
    $this->assertSame(['from_file' => TRUE, 'align' => TRUE], $this->discovery()->getContextOptions('paragraphs', 'card'));
    $this->assertSame(['from_file' => TRUE], $this->discovery()->getContextOptions('paragraphs', 'other'));
    $this->assertSame('data-file', $this->discovery()->getOptionDefinition('from_file')['attribute']);
  }

  /**
   * Tests an option that is defined for two paragraph types.
   *
   * Options are shared by all types. The lists of choices are joined, and for
   * other settings the last type wins. This is documented in the README.
   */
  public function testSameOptionTwice(): void {
    $this->submitSettings('card', self::YAML);
    $this->submitSettings('quote', str_replace(['Alignment', 'card'], ['Position', 'quote'], self::YAML));
    $option = $this->discovery()->getOptionDefinition('align');
    $this->assertSame('Position', $option['label']);
    $this->assertSame(['None', 'Center', 'None', 'Center'], array_column($option['options'], 'label'));
  }

  /**
   * Tests that YAML with a syntax error is refused.
   */
  public function testInvalidYaml(): void {
    $errors = $this->submitSettings('card', 'options: [1');
    $this->assertCount(1, $errors);
    $this->assertStringContainsString('Invalid YAML syntax', reset($errors));
    $this->assertNull($this->config('paragraphs.paragraphs_type.card')->get('behavior_plugins.style_options.settings'));
  }

  /**
   * Tests that YAML that would break pages, or can't be saved, is refused.
   */
  public function testUnusableSettings(): void {
    $messages = [
      'hello' => 'must have the keys',
      'options: hello' => '"options" must contain',
      'contexts: hello' => '"contexts" must contain',
      'options: { a.b: { plugin: yse_css_class } }' => '"a.b" contains a dot',
    ];
    foreach ($messages as $yaml => $message) {
      $errors = $this->submitSettings('card', $yaml);
      $this->assertSame(['behavior_plugins][style_options][settings][settings'], array_keys($errors));
      $this->assertStringContainsString($message, reset($errors));
    }
  }

  /**
   * Tests that unusable settings from older versions don't break pages.
   */
  public function testUnusableStoredSettings(): void {
    foreach (['hello', ['options' => 'hello']] as $i => $settings) {
      ParagraphsType::create([
        'id' => "old$i",
        'label' => 'Old',
        'behavior_plugins' => ['style_options' => ['enabled' => TRUE, 'settings' => $settings]],
      ])->save();
    }
    $this->assertSame(['from_file' => TRUE], $this->discovery()->getContextOptions('paragraphs', 'old1'));
  }

  /**
   * Tests a paragraph type with the name of a module that has style options.
   */
  public function testTypeNamedLikeModule(): void {
    $id = 'yse_style_options_extras_test';
    $this->submitSettings($id, str_replace('card', $id, self::YAML));
    $this->assertSame(['from_file' => TRUE, 'align' => TRUE], $this->discovery()->getContextOptions('paragraphs', $id));
  }

}
