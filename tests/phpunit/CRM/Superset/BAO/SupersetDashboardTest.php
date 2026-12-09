<?php

/**
 * @group headless
 */
class CRM_Superset_BAO_SupersetDashboardTest extends CRM_Superset_Test_SupersetTestCase {

  public function testGetViewableForUser(): void {
    $first = $this->createDashboard('Dashboard #1');
    $second = $this->createDashboard('Dashboard #2');

    // A user sees the dashboards granted to their contact. The grants are
    // looked up for the given contact, not the logged-in one.
    $userId = $this->logInAs([]);
    $this->logInAs([]);
    $this->grantDashboard($first, $userId);
    $this->assertDashboardIds(
      [$first],
      CRM_Superset_BAO_SupersetDashboard::getViewableForUser($userId)
    );

    // "access all superset dashboards" shows every dashboard without grants.
    $userId = $this->logInAs(['access all superset dashboards']);
    $this->assertDashboardIds(
      [$first, $second],
      CRM_Superset_BAO_SupersetDashboard::getViewableForUser($userId)
    );
  }

  private function assertDashboardIds(array $expected, array $actual): void {
    $expectedIds = array_column($expected, 'id');
    $actualIds = array_map('intval', array_column($actual, 'id'));
    sort($expectedIds);
    sort($actualIds);
    $this->assertSame($expectedIds, $actualIds);
  }

}
