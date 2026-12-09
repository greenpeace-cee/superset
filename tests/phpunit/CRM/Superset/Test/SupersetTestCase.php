<?php

use Civi\Api4\ACL;
use Civi\Api4\Contact;
use Civi\Api4\SupersetDashboard;
use Civi\Test\CiviEnvBuilder;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use PHPUnit\Framework\TestCase;

/**
 * Base class for headless superset tests.
 *
 * @group headless
 */
abstract class CRM_Superset_Test_SupersetTestCase extends TestCase implements HeadlessInterface, TransactionalInterface {

  public function setUpHeadless(): CiviEnvBuilder {
    return \Civi\Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  public function setUp(): void {
    parent::setUp();
    // The guest token action keeps its HTTP client and Superset access token
    // in static properties.
    $reset = function () {
      self::$access_token = NULL;
      self::$http_client = NULL;
    };
    \Closure::bind($reset, NULL, \Civi\Api4\SupersetGuestTokenAction::class)();
  }

  public function tearDown(): void {
    CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    CRM_Core_Session::singleton()->set('userID', NULL);
    parent::tearDown();
  }

  protected function createDashboard(string $title): array {
    return SupersetDashboard::create(FALSE)
      ->addValue('title', $title)
      ->addValue('embed_id', self::randomEmbedId())
      ->execute()
      ->first();
  }

  /**
   * Create an individual and log in as that user with the given permissions.
   *
   * @return int
   *   The contact ID.
   */
  protected function logInAs(array $permissions): int {
    $contactId = Contact::create(FALSE)
      ->addValue('contact_type', 'Individual')
      ->addValue('first_name', 'Ada')
      ->addValue('last_name', 'Lovelace')
      ->execute()
      ->first()['id'];
    CRM_Core_Session::singleton()->set('userID', $contactId);
    CRM_Core_Config::singleton()->userPermissionClass->permissions = $permissions;
    return $contactId;
  }

  /**
   * Allow a contact to view a dashboard.
   */
  protected function grantDashboard(array $dashboard, int $contactId): void {
    ACL::create(FALSE)
      ->addValue('name', "View {$dashboard['title']}")
      ->addValue('deny', FALSE)
      ->addValue('entity_table', 'civicrm_contact')
      ->addValue('entity_id', $contactId)
      ->addValue('is_active', TRUE)
      ->addValue('object_table', 'civicrm_superset_dashboard')
      ->addValue('object_id', $dashboard['id'])
      ->addValue('operation', 'View')
      ->execute();
  }

  /**
   * A random UUID, like the embed IDs Superset generates.
   */
  protected static function randomEmbedId(): string {
    $hex = bin2hex(random_bytes(16));
    return implode('-', [
      substr($hex, 0, 8),
      substr($hex, 8, 4),
      substr($hex, 12, 4),
      substr($hex, 16, 4),
      substr($hex, 20),
    ]);
  }

}
