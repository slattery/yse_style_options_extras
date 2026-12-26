<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_style_options_extras')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that everything the module needs is installed with it.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['yse_style_options_extras']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('paragraphs'));
    $this->assertSame([], \Drupal::service('style_options.discovery')->getInstances());
    foreach (['yse_css_class', 'yse_css_variable', 'yse_data_attribute', 'yse_inline_pair'] as $id) {
      $this->assertTrue(\Drupal::service('plugin.manager.style_options')->hasDefinition($id));
    }

    \Drupal::service('module_installer')->uninstall(['yse_style_options_extras']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_style_options_extras'));
    $this->assertSame([], \Drupal::service('style_options.discovery')->getInstances());
  }

}
