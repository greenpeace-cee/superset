<?php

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
    // The Superset access token is cached across requests.
    \Civi::cache('long')->clear();
  }

  public function tearDown(): void {
    // Pages and test forms leave their URL parameters behind.
    $_GET = $_REQUEST = [];
    CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    CRM_Core_Session::singleton()->set('userID', NULL);
    parent::tearDown();
  }

  /**
   * @param string $title
   * @param string[] $permissions
   *   Users with any of these may view the dashboard.
   */
  protected function createDashboard(string $title, array $permissions = []): array {
    return SupersetDashboard::create(FALSE)
      ->addValue('title', $title)
      ->addValue('embed_id', self::randomEmbedId())
      ->addValue('permission', $permissions)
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
   * Render a page through its route, as the logged-in user.
   *
   * @param string $path
   * @param array $query
   *
   * @return string
   *   The page's HTML.
   * @throws \CRM_Core_Exception
   *   When access is denied.
   */
  protected function renderPage(string $path, array $query = []): string {
    $_GET = $_REQUEST = ['q' => $path] + $query;
    $_SERVER['REQUEST_URI'] = '/' . $path . ($query ? '?' . http_build_query($query) : '');
    ob_start();
    try {
      CRM_Core_Invoke::_invoke(explode('/', $path));
    }
    finally {
      $html = ob_get_clean();
    }
    return $html;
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
