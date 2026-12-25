<?php

declare(strict_types=1);

namespace Drupal\yse_tacklebox_test\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * A block that is not a facet.
 */
#[Block(
  id: 'yse_tacklebox_test_other',
  admin_label: new TranslatableMarkup('Other block'),
)]
class OtherBlock extends UncacheableBlockBase {}
