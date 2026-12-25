<?php

declare(strict_types=1);

namespace Drupal\yse_tacklebox_test\Plugin\Block;

use Drupal\Core\Block\BlockBase;

/**
 * Base class for blocks that Drupal would normally load with a placeholder.
 */
abstract class UncacheableBlockBase extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return ['#markup' => 'Block content'];
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheMaxAge(): int {
    return 0;
  }

}
