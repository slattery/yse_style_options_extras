<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Service;

use Drupal\style_options\StyleOptionConfigurationDiscovery;
use Drupal\yse_style_options_extras\Plugin\Discovery\ParagraphTypeConfigBehaviorDiscovery;
use Drupal\yse_style_options_extras\Plugin\Discovery\YamlDiscoverableDecorator;

/**
 * Finds style options in the configuration of paragraph types and in files.
 */
class StyleOptionConfigurationDiscoveryDecorator extends StyleOptionConfigurationDiscovery {

  /**
   * {@inheritdoc}
   */
  protected function discovery(): YamlDiscoverableDecorator {
    return new YamlDiscoverableDecorator(
      new ParagraphTypeConfigBehaviorDiscovery(static::CONFIG_NAME),
      static::CONFIG_NAME,
      $this->moduleHandler->getModuleDirectories() + $this->themeHandler->getThemeDirectories(),
    );
  }

}
