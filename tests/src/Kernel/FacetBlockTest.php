<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use Drupal\Core\Render\RenderContext;
use Drupal\KernelTests\KernelTestBase;
use Drupal\block\Entity\Block;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Tests that facet blocks are part of the page, without a placeholder.
 */
#[Group('yse_tacklebox')]
#[RunTestsInSeparateProcesses]
class FacetBlockTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'block',
    'yse_tacklebox',
    'yse_tacklebox_test',
  ];

  /**
   * Tests a facet block, and another block to compare it with.
   */
  #[TestWith(['facet_block', FALSE])]
  #[TestWith(['yse_tacklebox_test_other', TRUE])]
  public function testPlaceholder(string $plugin, bool $expected): void {
    $this->installEntitySchema('user');
    $this->container->get('theme_installer')->install(['stark']);
    $block = Block::create(['id' => 'test', 'theme' => 'stark', 'plugin' => $plugin, 'region' => 'content']);
    $block->save();

    $build = $this->container->get('entity_type.manager')->getViewBuilder('block')->view($block);
    $html = (string) $this->container->get('renderer')->executeInRenderContext(
      new RenderContext(),
      fn () => $this->container->get('renderer')->render($build),
    );
    $this->assertSame($expected, str_contains($html, '<drupal-render-placeholder'));
    $this->assertSame(!$expected, str_contains($html, 'Block content'));
  }

}
