<?php

use Civi\API\Exception\UnauthorizedException;
use Civi\Api4\Afform;
use Civi\Api4\SearchDisplay;
use Civi\Api4\SupersetDashboard;

/**
 * The dashboard list, the viewer page and the dashboard form.
 *
 * @group headless
 */
class CRM_Superset_UserInterfaceTest extends CRM_Superset_Test_SupersetTestCase {

  public function setUp(): void {
    parent::setUp();
    Civi::settings()->set('superset_base_url', 'https://superset.example.org/');
  }

  public function testListShowsViewableDashboards(): void {
    $events = $this->createDashboard('Events', ['access CiviEvent']);
    $this->createDashboard('Mail', ['access CiviMail']);

    $this->logInAs(['access superset dashboards', 'access CiviEvent']);
    $result = $this->runListDisplay();
    $this->assertSame([$events['id']], array_column($result->getArrayCopy(), 'key'));
    $this->assertSame([], $this->linkTitles($result));
    $this->assertSame([], array_column($result->toolbar, 'text'));

    $this->logInAs(['administer superset']);
    $result = $this->runListDisplay();
    $this->assertCount(2, $result);
    $this->assertSame(['Edit', 'Delete'], $this->linkTitles($result));
    $this->assertSame(['Add Dashboard'], array_column($result->toolbar, 'text'));
  }

  public function testViewerPageEmbedsDashboard(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $html = $this->renderPage('civicrm/superset/dashboard', ['id' => $dashboard['id']]);

    $this->assertStringContainsString('<div id="superset-dashboard" class="superset-dashboard"></div>', $html);
    $this->assertFileExists(CRM_Superset_ExtensionUtil::path(CRM_Superset_Page_Dashboard::SDK_FILE));
    $this->assertSame([
      'dashboardId' => $dashboard['id'],
      'embedId' => $dashboard['embed_id'],
      'supersetUrl' => 'https://superset.example.org',
    ], Civi::resources()->getSettings()['vars']['superset']);
  }

  public function testViewerPageWithoutSupersetUrl(): void {
    Civi::settings()->revert('superset_base_url');
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $html = $this->renderPage('civicrm/superset/dashboard', ['id' => $dashboard['id']]);

    $this->assertStringContainsString('Superset is not configured yet.', $html);
    $this->assertStringNotContainsString('superset-dashboard', $html);
  }

  public function testViewerPageWithoutSdk(): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);
    $sdk = CRM_Superset_ExtensionUtil::path(CRM_Superset_Page_Dashboard::SDK_FILE);
    rename($sdk, "$sdk.moved");
    try {
      $html = $this->renderPage('civicrm/superset/dashboard', ['id' => $dashboard['id']]);
    }
    finally {
      rename("$sdk.moved", $sdk);
    }

    $this->assertStringContainsString('The Superset embedded SDK is missing.', $html);
    $this->assertStringNotContainsString('superset-dashboard', $html);
  }

  public static function viewerDeniedCases(): array {
    return [
      'without the dashboard permission' => [['access superset dashboards', 'access CiviMail'], TRUE],
      'unknown dashboard' => [['administer superset'], FALSE],
    ];
  }

  /**
   * @dataProvider viewerDeniedCases
   */
  public function testViewerPageDenied(array $permissions, bool $dashboardExists): void {
    $dashboard = $this->createDashboard('Events', ['access CiviEvent']);
    $this->logInAs($permissions);

    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage('You do not have permission to access this page.');
    $this->renderPage('civicrm/superset/dashboard', ['id' => $dashboardExists ? $dashboard['id'] : $dashboard['id'] + 1]);
  }

  public function testFormSavesDashboard(): void {
    $this->logInAs(['administer superset']);
    $embedId = self::randomEmbedId();

    Afform::submit()
      ->setName('afformManageSupersetDashboard')
      ->setValues([
        'SupersetDashboard1' => [
          ['fields' => ['title' => 'Events', 'embed_id' => $embedId, 'permission' => ['access CiviEvent']]],
        ],
      ])
      ->execute();

    $dashboard = SupersetDashboard::get(FALSE)
      ->addWhere('embed_id', '=', $embedId)
      ->execute()
      ->single();
    $this->assertSame('Events', $dashboard['title']);
    $this->assertSame(['access CiviEvent'], $dashboard['permission']);
  }

  public function testFormRequiresAdministerPermission(): void {
    $this->logInAs(['access superset dashboards', 'access CiviEvent']);

    $this->expectException(UnauthorizedException::class);
    Afform::submit()
      ->setName('afformManageSupersetDashboard')
      ->setValues([
        'SupersetDashboard1' => [
          ['fields' => ['title' => 'Events', 'embed_id' => self::randomEmbedId()]],
        ],
      ])
      ->execute();
  }

  private function runListDisplay(): \Civi\Api4\Generic\Result {
    return SearchDisplay::run()
      ->setSavedSearch('superset_dashboards')
      ->setDisplay('superset_dashboards_table')
      ->setAfform('afsearchSupersetDashboards')
      ->setReturn('page:1')
      ->execute();
  }

  /**
   * Titles of the links in the menu column (the last one), for all rows.
   */
  private function linkTitles(\Civi\Api4\Generic\Result $result): array {
    $titles = [];
    foreach ($result as $row) {
      foreach (end($row['columns'])['links'] ?? [] as $link) {
        $titles[] = $link['text'];
      }
    }
    return array_values(array_unique($titles));
  }

}
