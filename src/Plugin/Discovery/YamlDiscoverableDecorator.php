<?php

declare(strict_types=1);

namespace Drupal\yse_style_options_extras\Plugin\Discovery;

use Drupal\Component\Discovery\DiscoverableInterface;
use Drupal\Core\Discovery\YamlDiscovery;

/**
 * Adds the definitions of another discovery to those from YAML files.
 */
class YamlDiscoverableDecorator extends YamlDiscovery {

  /**
   * Constructs a YamlDiscoverableDecorator object.
   *
   * @param \Drupal\Component\Discovery\DiscoverableInterface $decorated
   *   The discovery object that is being decorated.
   * @param string $name
   *   The file name suffix to use for discovery; for instance, 'test' will
   *   become 'MODULE.test.yml'.
   * @param array $directories
   *   An array of directories to scan.
   */
  public function __construct(
    protected DiscoverableInterface $decorated,
    $name,
    array $directories,
  ) {
    parent::__construct($name, $directories);
  }

  /**
   * {@inheritdoc}
   */
  public function findAll() {
    return parent::findAll() + $this->decorated->findAll();
  }

  /**
   * Passes through all unknown calls onto the decorated object.
   */
  public function __call($method, $args) {
    return call_user_func_array([$this->decorated, $method], $args);
  }

}
