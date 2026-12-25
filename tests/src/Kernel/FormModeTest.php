<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityFormMode;
use Drupal\Core\Entity\FieldableEntityInterface;
use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests which form mode is used to edit profiles and users.
 */
#[Group('yse_tacklebox')]
#[RunTestsInSeparateProcesses]
class FormModeTest extends TackleboxTestBase {

  /**
   * Returns the form mode that is requested for an entity.
   */
  protected function getFormMode(FieldableEntityInterface $entity): string {
    return EntityFormDisplay::collectRenderDisplay($entity, 'default')->getOriginalMode();
  }

  /**
   * Tests that the profile's type decides the form, not the user's role.
   */
  public function testProfileType(): void {
    $this->setUpCurrentUser(['roles' => ['student']]);
    $expected = [
      'Faculty' => 'form_faculty',
      'Student' => 'form_student',
      'Staff' => 'form_staff',
      'Postdoc' => 'form_staff',
      'Alumni' => 'form_alumni',
    ];
    foreach ($expected as $type => $form_mode) {
      $this->assertSame($form_mode, $this->getFormMode($this->createProfile($type)), $type);
    }
    $this->assertSame([], $this->takeMessages());
  }

  /**
   * Tests a profile without a type, such as a new one.
   */
  public function testProfileWithoutType(): void {
    $expected = [
      'default' => ['staff'],
      'form_manager' => ['profile_manager'],
    ];
    foreach ($expected as $form_mode => $roles) {
      $this->setUpCurrentUser(['roles' => $roles]);
      $this->assertSame($form_mode, $this->getFormMode($this->createProfile(NULL)));
    }
    // The type can also be a term that was deleted.
    $profile = $this->createProfile('Faculty');
    $profile->save();
    $this->types['Faculty']->delete();
    $this->setUpCurrentUser();
    $this->assertSame('default', $this->getFormMode(Node::load($profile->id())));
  }

  /**
   * Tests that the form display is used if it exists, or else the default one.
   */
  public function testFormDisplay(): void {
    $this->setUpCurrentUser();
    EntityFormMode::create([
      'id' => 'node.form_faculty',
      'label' => 'Faculty',
      'targetEntityType' => 'node',
    ])->save();
    foreach (['default', 'form_faculty'] as $mode) {
      EntityFormDisplay::create([
        'targetEntityType' => 'node',
        'bundle' => 'yse_detail_profile',
        'mode' => $mode,
        'status' => TRUE,
      ])->save();
    }
    $faculty = EntityFormDisplay::collectRenderDisplay($this->createProfile('Faculty'), 'default');
    $this->assertSame('form_faculty', $faculty->getMode());
    $student = EntityFormDisplay::collectRenderDisplay($this->createProfile('Student'), 'default');
    $this->assertSame('default', $student->getMode());
  }

  /**
   * Tests that profile managers get their own form for every profile.
   */
  public function testProfileManager(): void {
    $this->setUpCurrentUser(['roles' => ['profile_manager']]);
    $this->assertSame('form_manager', $this->getFormMode($this->createProfile('Faculty')));
    $this->assertSame([], $this->takeMessages());
  }

  /**
   * Tests that administrators get the default form and a message.
   */
  public function testAdministrator(): void {
    $this->setUpCurrentUser(['roles' => ['administrator']]);
    $this->assertSame('default', $this->getFormMode($this->createProfile('Faculty')));
    $messages = $this->takeMessages();
    $this->assertCount(1, $messages);
    $this->assertStringContainsString('You are using the Default profile form.', $messages[0]);
  }

  /**
   * Tests administrators who are also profile managers.
   */
  public function testAdministratorAndProfileManager(): void {
    $this->setUpCurrentUser(['roles' => ['administrator', 'profile_manager']]);
    $this->assertSame('form_manager', $this->getFormMode($this->createProfile('Faculty')));
    $messages = $this->takeMessages('warning');
    $this->assertCount(1, $messages);
    $this->assertStringContainsString('You are using the profile_manager', $messages[0]);
  }

  /**
   * Tests that the role of the current user decides the form for users.
   */
  public function testUser(): void {
    $expected = [
      'form_staff' => [],
      'form_student' => ['student', 'faculty'],
      'form_faculty' => ['faculty', 'staff'],
      'form_manager' => ['profile_manager', 'student'],
      'default' => ['administrator', 'profile_manager'],
    ];
    foreach ($expected as $form_mode => $roles) {
      $this->setUpCurrentUser(['roles' => $roles]);
      $this->assertSame($form_mode, $this->getFormMode(User::create(['name' => 'sage'])));
    }
  }

  /**
   * Tests that other content is not affected.
   */
  public function testOtherContent(): void {
    $this->setUpCurrentUser(['roles' => ['profile_manager']]);
    $this->assertSame('default', $this->getFormMode(Node::create(['type' => 'page'])));
  }

}
