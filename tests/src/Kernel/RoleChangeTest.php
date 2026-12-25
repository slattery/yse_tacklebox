<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use Drupal\node\Entity\Node;
use Drupal\user\Entity\User;
use Drupal\user\UserInterface;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that a user's roles follow the primary type of their profile.
 */
#[Group('yse_tacklebox')]
#[RunTestsInSeparateProcesses]
class RoleChangeTest extends TackleboxTestBase {

  /**
   * Creates a user who logs in with CAS as "sb123".
   */
  protected function createCasUser(array $roles): UserInterface {
    $account = $this->createUser(values: ['roles' => $roles]);
    $this->container->get('externalauth.authmap')->save($account, 'cas', 'sb123');
    return $account;
  }

  /**
   * Changes the type of a saved profile.
   */
  protected function changeType(string $from, string $to, string $netid = 'SB123'): void {
    $profile = $this->createProfile($from, $netid);
    $profile->save();
    $this->assertSame([], $this->takeMessages());
    $profile->set('field_primary_restype_taxref', $this->types[$to])->save();
  }

  /**
   * Asserts the roles of a user, apart from "authenticated".
   */
  protected function assertRoles(array $expected, UserInterface $account): void {
    $roles = User::load($account->id())->getRoles(TRUE);
    $this->assertEqualsCanonicalizing($expected, $roles);
  }

  /**
   * Tests that the old role is replaced, and that other roles stay.
   */
  public function testRoleIsReplaced(): void {
    $account = $this->createCasUser(['student', 'editor', 'content_manager']);
    $this->changeType('Student', 'Faculty');
    $this->assertRoles(['faculty', 'editor', 'content_manager'], $account);
    $this->assertSame(['Role Faculty assigned to user record for Sage Boy'], $this->takeMessages());
  }

  /**
   * Tests that people who are no longer staff lose the extra staff roles.
   */
  public function testStaffRolesAreRemoved(): void {
    $account = $this->createCasUser(['staff', 'editor', 'profile_manager', 'content_manager', 'faculty_support']);
    $this->changeType('Staff', 'Student');
    $this->assertRoles(['student', 'editor'], $account);
  }

  /**
   * Tests that postdocs get the staff role.
   */
  public function testPostdoc(): void {
    $account = $this->createCasUser(['student']);
    $this->changeType('Student', 'Postdoc');
    $this->assertRoles(['staff'], $account);
    $this->assertSame(['Role Staff assigned to user record for Sage Boy'], $this->takeMessages());
  }

  /**
   * Tests that nothing changes between staff and postdoc.
   */
  public function testStaffToPostdoc(): void {
    $account = $this->createCasUser(['staff', 'profile_manager']);
    $this->changeType('Staff', 'Postdoc');
    $this->assertRoles(['staff', 'profile_manager'], $account);
    $this->assertSame(['Swapping to/from Staff and Postdoc, roles left intact for Sage Boy'], $this->takeMessages());
  }

  /**
   * Tests a type that has no role.
   */
  public function testTypeWithoutRole(): void {
    $account = $this->createCasUser(['student', 'editor']);
    $this->changeType('Student', 'Alumni');
    $this->assertRoles(['editor'], $account);
    $this->assertSame([], $this->takeMessages());
  }

  /**
   * Tests a NetID that no user has.
   */
  public function testUnknownNetid(): void {
    $account = $this->createCasUser(['student']);
    $this->changeType('Student', 'Faculty', 'zz999');
    $this->assertRoles(['student'], $account);
    $this->assertSame(['NetID zz999 did not resolve to a user record, no role assignment for Sage Boy'], $this->takeMessages());
  }

  /**
   * Tests cases in which no roles change.
   */
  public function testNoChange(): void {
    $account = $this->createCasUser(['student']);
    // A new profile.
    $profile = $this->createProfile('Faculty', 'sb123');
    $profile->save();
    // The same type.
    $profile->setTitle('New name')->save();
    // No NetID.
    $this->changeType('Student', 'Faculty', '');
    // Other content.
    $page = Node::create(['type' => 'page', 'title' => 'Page']);
    $page->save();
    $page->setTitle('New title')->save();

    $this->assertRoles(['student'], $account);
    $this->assertSame([], $this->takeMessages());
  }

  /**
   * Tests adding and removing the type of a profile.
   */
  public function testProfileWithoutType(): void {
    $account = $this->createCasUser(['student']);
    $profile = $this->createProfile(NULL, 'sb123');
    $profile->save();
    $profile->setTitle('New name')->save();
    $profile->set('field_primary_restype_taxref', $this->types['Faculty'])->save();
    $profile->set('field_primary_restype_taxref', NULL)->save();

    $this->assertRoles(['student'], $account);
    $this->assertSame([], $this->takeMessages());
  }

  /**
   * Tests that a draft changes roles before it is published.
   *
   * It does not matter who saves it, so people can change their own roles if
   * they can change the type of their own profile.
   */
  public function testDraftByTheUser(): void {
    $account = $this->createCasUser(['student']);
    $this->setCurrentUser($account);
    $profile = $this->createProfile('Student', 'sb123');
    $profile->save();
    $profile->set('field_primary_restype_taxref', $this->types['Faculty']);
    $profile->setNewRevision();
    $profile->isDefaultRevision(FALSE);
    $profile->save();

    $this->assertRoles(['faculty'], $account);
  }

}
