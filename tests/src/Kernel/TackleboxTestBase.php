<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_tacklebox\Kernel;

use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\field\Traits\EntityReferenceFieldCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\field\Entity\FieldConfig;
use Drupal\field\Entity\FieldStorageConfig;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\user\Entity\Role;

/**
 * Base class for tests that need the profile content type and the roles.
 */
abstract class TackleboxTestBase extends KernelTestBase {

  use EntityReferenceFieldCreationTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'node',
    'taxonomy',
    'externalauth',
    'cas',
    'yse_tacklebox',
  ];

  /**
   * The terms for the primary type of a profile, keyed by name.
   *
   * @var \Drupal\taxonomy\TermInterface[]
   */
  protected array $types = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('user', ['users_data']);
    $this->installSchema('node', ['node_access']);
    $this->installSchema('externalauth', ['authmap']);
    $this->installConfig(['system', 'user', 'filter', 'node', 'cas']);

    NodeType::create(['type' => 'yse_detail_profile', 'name' => 'Profile'])->save();
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    Vocabulary::create(['vid' => 'types', 'name' => 'Types'])->save();
    foreach (['Faculty', 'Student', 'Staff', 'Postdoc', 'Alumni'] as $name) {
      $this->types[$name] = Term::create(['vid' => 'types', 'name' => $name]);
      $this->types[$name]->save();
    }
    foreach (['field_primary_restype_taxref', 'field_student_degree_type_taxref'] as $field) {
      $this->createEntityReferenceField('node', 'yse_detail_profile', $field, $field, 'taxonomy_term');
    }
    $this->createTextField('field_yse_netid', 'NetID', 1);

    $roles = [
      'administrator',
      'student',
      'staff',
      'faculty',
      'profile_manager',
      'content_manager',
      'faculty_support',
      'editor',
    ];
    foreach ($roles as $role) {
      Role::create(['id' => $role, 'label' => $role])->save();
    }
    // Create the anonymous user and user 1, so that no test user is user 1.
    $this->setUpCurrentUser(['uid' => 0]);
    $this->createUser(values: ['uid' => 1]);
  }

  /**
   * Adds a text field to profiles.
   */
  protected function createTextField(string $name, string $label, int $cardinality = FieldStorageDefinitionInterface::CARDINALITY_UNLIMITED): void {
    FieldStorageConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'type' => 'string',
      'cardinality' => $cardinality,
    ])->save();
    FieldConfig::create([
      'field_name' => $name,
      'entity_type' => 'node',
      'bundle' => 'yse_detail_profile',
      'label' => $label,
    ])->save();
  }

  /**
   * Creates a profile without saving it.
   *
   * @param string|null $type
   *   The name of the primary type, or NULL for none.
   * @param string $netid
   *   The NetID.
   */
  protected function createProfile(?string $type, string $netid = ''): NodeInterface {
    return Node::create([
      'type' => 'yse_detail_profile',
      'title' => 'Sage Boy',
      'field_yse_netid' => $netid,
      'field_primary_restype_taxref' => $type ? $this->types[$type] : NULL,
    ]);
  }

  /**
   * Returns the text of the messages of one type, and deletes them.
   *
   * @return string[]
   *   The messages.
   */
  protected function takeMessages(string $type = 'status'): array {
    $messages = $this->container->get('messenger')->messagesByType($type);
    $this->container->get('messenger')->deleteAll();
    return array_map(strval(...), $messages);
  }

}
