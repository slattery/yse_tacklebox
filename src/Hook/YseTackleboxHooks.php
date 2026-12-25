<?php

declare(strict_types=1);

namespace Drupal\yse_tacklebox\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yse_tacklebox.
 */
class YseTackleboxHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    if ($route_name !== 'help.page.yse_tacklebox') {
      return NULL;
    }
    $topic = Url::fromRoute('help.help_topic', ['id' => 'yse_tacklebox.profiles']);
    return '<h2>' . $this->t('About') . '</h2>'
      . '<p>' . $this->t('The YSE Tacklebox module chooses the form for editing profiles and users, and updates the roles of a user when the type of their profile changes. See <a href=":topic">Editing profiles and changing their type</a> for details.', [':topic' => $topic->toString()]) . '</p>'
      . '<p>' . $this->t('It also adds the name of the field to "Add another item" buttons, and loads facet blocks together with the page.') . '</p>';
  }

}
