<?php

declare(strict_types=1);

namespace Drupal\yse_tacklebox_test\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * A block with the same plugin ID as the blocks of the Facets module.
 */
#[Block(
  id: 'facet_block',
  admin_label: new TranslatableMarkup('Stand-in facet block'),
)]
class FacetBlock extends UncacheableBlockBase {}
