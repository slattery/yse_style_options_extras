<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_style_options_extras\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the module's help page and help topic.
 */
#[Group('yse_style_options_extras')]
#[RunTestsInSeparateProcesses]
class HelpTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'help',
    'field',
    'file',
    'entity_reference_revisions',
    'paragraphs',
    'style_options',
    'yse_style_options_extras',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['system', 'user']);
    $this->setUpCurrentUser([], ['access help pages']);
  }

  /**
   * Requests a page and returns its HTML.
   */
  protected function getPage(string $path): string {
    $response = $this->container->get('http_kernel')->handle(Request::create($path));
    $this->assertSame(200, $response->getStatusCode());
    return (string) $response->getContent();
  }

  /**
   * Tests that the help page links to the help topic.
   */
  public function testHelpPage(): void {
    $this->assertStringContainsString(
      'href="/admin/help/topic/yse_style_options_extras.local_settings"',
      $this->getPage('/admin/help/yse_style_options_extras'),
    );
  }

  /**
   * Tests the help topic.
   */
  public function testHelpTopic(): void {
    $html = $this->getPage('/admin/help/topic/yse_style_options_extras.local_settings');
    $this->assertStringContainsString('Adding style options to a paragraph type', $html);
    $this->assertStringContainsString('card_alignment', $html);
  }

}
