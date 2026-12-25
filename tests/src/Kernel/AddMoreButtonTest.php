<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use Drupal\Core\Form\FormState;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;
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

  /**
   * Tests that the button adds a value to its own field without JavaScript.
   */
  public function testSubmitWithoutJavascript(): void {
    $profile = $this->createProfile('Faculty');
    $profile->save();
    $path = '/node/' . $profile->id() . '/edit';
    $this->requestForm($path);
    $data = ['title[0][value]' => 'Sage Boy'];
    foreach ($this->cssSelect('form.node-form input[type=hidden]') as $input) {
      $data[(string) $input['name']] = (string) $input['value'];
    }
    $data['field_lab_add_more'] = $this->getButtonLabel('field_lab');
    parse_str(http_build_query($data), $data);

    $this->requestForm($path, $data);
    $this->assertCount(1, $this->cssSelect('input[name="field_award[0][value]"]'));
    $this->assertCount(0, $this->cssSelect('input[name="field_award[1][value]"]'));
    $this->assertCount(1, $this->cssSelect('input[name="field_lab[1][value]"]'));
  }

  /**
   * Tests that buttons with another label do not change.
   */
  #[TestWith(['More'])]
  #[TestWith([new TranslatableMarkup('Add another award')])]
  public function testOtherLabel(string|TranslatableMarkup $label): void {
    $form = ['widget' => ['#title' => 'Award', 'add_more' => ['#value' => $label]]];
    $expected = $form;
    $form_state = new FormState();
    $context = [];
    $this->container->get('module_handler')->alter('field_widget_complete_form', $form, $form_state, $context);
    $this->assertSame($expected, $form);
  }

}
