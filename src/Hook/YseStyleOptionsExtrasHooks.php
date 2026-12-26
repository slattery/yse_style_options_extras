<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_style_options_extras.
 */
class YseStyleOptionsExtrasHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_style_options_extras') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_style_options_extras.local_settings']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Style Options Extras module adds plugins to Style Options for classes, data attributes and inline styles, and lets each paragraph type store its own style options. See <a href=":topic">Adding style options to a paragraph type</a> for details.', [':topic' => $topic->toString()]) . '</p>';
  }

}
