<?php

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\Permission;
use Civi\Api4\SupersetDashboard;

/**
 * Who may view and manage dashboards.
 *
 * @group headless
 */
class CRM_Superset_BAO_SupersetDashboardTest extends CRM_Superset_Test_SupersetTestCase {

  /**
   * Dashboards by key, created in setUp().
   *
   * @var array[]
   */
  private array $dashboards = [];

  public function setUp(): void {
    parent::setUp();
    $this->dashboards['events'] = $this->createDashboard('Events', ['access CiviEvent']);
    $this->dashboards['mail'] = $this->createDashboard('Mail', ['access CiviMail', 'access CiviEvent']);
    $this->dashboards['without_permissions'] = $this->createDashboard('Without permissions');
    $this->dashboards['through_events'] = $this->createDashboard('Through events', [
      CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX . $this->dashboards['events']['id'],
    ]);
  }

  public static function viewAccessCases(): array {
    return [
      'one of several permissions' => [['access superset dashboards', 'access CiviMail'], ['mail']],
      'permission of two dashboards' => [['access superset dashboards', 'access CiviEvent'], ['events', 'mail']],
      'dashboard permissions only' => [['access CiviEvent', 'access CiviMail'], []],
      'access permission only' => [['access superset dashboards'], []],
      'view all' => [['view all superset dashboards'], ['events', 'mail', 'without_permissions', 'through_events']],
      'administrator' => [['administer superset'], ['events', 'mail', 'without_permissions', 'through_events']],
    ];
  }

  /**
   * @dataProvider viewAccessCases
   */
  public function testViewAccess(array $permissions, array $expected): void {
    $this->logInAs($permissions);
    $expectedIds = array_map(fn($key) => $this->dashboards[$key]['id'], $expected);

    $this->assertSameIds($expectedIds, CRM_Superset_BAO_SupersetDashboard::getViewableIds());
    foreach ($this->dashboards as $key => $dashboard) {
      $this->assertSame(
        in_array($key, $expected, TRUE),
        CRM_Core_Permission::check(CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX . $dashboard['id']),
        "Virtual permission of dashboard '$key'"
      );
    }
    $unknownId = max(array_column($this->dashboards, 'id')) + 1;
    $this->assertFalse(CRM_Core_Permission::check(CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX . $unknownId));
  }

  public function testGetReturnsViewableDashboards(): void {
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);
    $this->assertSameIds(
      [$this->dashboards['events']['id'], $this->dashboards['mail']['id']],
      SupersetDashboard::get()->execute()->column('id')
    );

    $this->logInAs(['view all superset dashboards']);
    $this->assertSameIds(
      array_column($this->dashboards, 'id'),
      SupersetDashboard::get()->execute()->column('id')
    );
  }

  public static function writeActions(): array {
    return [
      'create' => ['create'],
      'update' => ['update'],
      'delete' => ['delete'],
    ];
  }

  /**
   * @dataProvider writeActions
   */
  public function testOnlyAdministratorsManageDashboards(string $action): void {
    $call = function () use ($action) {
      $api = SupersetDashboard::$action();
      if ($action === 'create') {
        $api->addValue('title', 'New')->addValue('embed_id', self::randomEmbedId());
      }
      else {
        $api->addWhere('id', '=', $this->dashboards['events']['id']);
      }
      if ($action === 'update') {
        $api->addValue('title', 'Changed');
      }
      return $api->execute();
    };

    $this->logInAs(['view all superset dashboards']);
    try {
      $call();
      $this->fail("A user without \"administer superset\" could $action a dashboard");
    }
    catch (UnauthorizedException $e) {
      // Expected.
    }

    $this->logInAs(['administer superset']);
    $this->assertCount(1, $call());
  }

  public function testPermissionListHasVirtualPermissions(): void {
    $permission = Permission::get(FALSE)
      ->addWhere('name', '=', CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX . $this->dashboards['mail']['id'])
      ->execute()
      ->single();
    $this->assertSame('Superset: Mail', $permission['title']);
  }

  public function testPermissionOptionsLeaveOutVirtualPermissions(): void {
    $options = SupersetDashboard::getFields(FALSE)
      ->setLoadOptions(TRUE)
      ->addWhere('name', '=', 'permission')
      ->execute()
      ->single()['options'];
    $this->assertArrayHasKey('access CiviEvent', $options);
    $this->assertArrayHasKey('administer superset', $options);
    $this->assertSame([], preg_grep('/^@superset:/', array_keys($options)));
  }

  private function assertSameIds(array $expected, array $actual): void {
    $expected = array_map('intval', $expected);
    $actual = array_map('intval', $actual);
    sort($expected);
    sort($actual);
    $this->assertSame($expected, $actual);
  }

}
