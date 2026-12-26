<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\Discovery;

use Drupal\Component\Discovery\DiscoverableInterface;
use Drupal\paragraphs\Entity\ParagraphsType;

/**
 * Finds the style options that are stored with paragraph types.
 *
 * This is for use with YamlDiscoverableDecorator. It implements
 * DiscoverableInterface, not DiscoveryInterface.
 */
class ParagraphTypeConfigBehaviorDiscovery implements DiscoverableInterface {

  /**
   * Constructs a ParagraphTypeConfigBehaviorDiscovery object.
   *
   * @param string $behaviorPluginId
   *   The behavior to look for in the configuration of paragraph types.
   */
  public function __construct(protected string $behaviorPluginId) {}

  /**
   * {@inheritdoc}
   */
  public function findAll() {
    $definitions = [];
    foreach (ParagraphsType::loadMultiple() as $type_id => $paragraph_type) {
      if (!array_key_exists($this->behaviorPluginId, $paragraph_type->getEnabledBehaviorPlugins())) {
        continue;
      }
      $settings = $paragraph_type->getBehaviorPlugin($this->behaviorPluginId)->getConfiguration()['settings'] ?? NULL;
      if (!$settings || !is_array($settings)) {
        continue;
      }
      // Make these resemble the plugin format.
      foreach (['options', 'contexts'] as $key) {
        // Older versions did not check the settings before saving them.
        if (!is_array($settings[$key] ?? NULL)) {
          $settings[$key] = [];
        }
        $settings[$key]['provider'] = $type_id;
        $settings[$key]['id'] = $key;
      }
      // The keys of definitions from files are names of modules and themes. A
      // paragraph type can have the same name.
      $definitions['paragraphs_type:' . $type_id] = $settings;
    }
    return $definitions;
  }

}
