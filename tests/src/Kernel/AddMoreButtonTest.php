<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Tests the button that adds another value to a field.
 */
#[Group('yse_tacklebox')]
#[RunTestsInSeparateProcesses]
class AddMoreButtonTest extends TackleboxTestBase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $display = $this->container->get('entity_display.repository')->getFormDisplay('node', 'yse_detail_profile');
    foreach (['field_award' => 'Award', 'field_lab' => 'R&D "lab"'] as $name => $label) {
      $this->createTextField($name, $label);
      $display->setComponent($name, ['type' => 'string_textfield']);
    }
    $display->save();
    $this->setUpCurrentUser([], ['access content', 'bypass node access']);
  }

  /**
   * Requests the edit form of a profile and loads the HTML of the response.
   */
  protected function requestForm(string $path, array $data = []): void {
    $request = Request::create($path, $data ? 'POST' : 'GET', $data);
    $request->setSession(new Session(new MockArraySessionStorage()));
    $response = $this->container->get('http_kernel')->handle($request);
    $this->assertSame(200, $response->getStatusCode());
    $this->setRawContent($response->getContent());
  }

  /**
   * Returns the label of a field's button.
   */
  protected function getButtonLabel(string $field): string {
    return (string) $this->cssSelect("input[name={$field}_add_more]")[0]['value'];
  }

  /**
   * Tests that the button has the label of its field.
   */
  public function testLabel(): void {
    $profile = $this->createProfile('Faculty');
    $profile->save();
    $this->requestForm('/node/' . $profile->id() . '/edit');
    $this->assertSame('Add another Award item', $this->getButtonLabel('field_award'));
    $this->assertSame('Add another R&D "lab" item', $this->getButtonLabel('field_lab'));
  }

}
