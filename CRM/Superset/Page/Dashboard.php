<?php

use Civi\Api4\SupersetDashboard;
use CRM_Superset_ExtensionUtil as E;

/**
 * Shows one embedded Superset dashboard.
 */
class CRM_Superset_Page_Dashboard extends CRM_Core_Page {

  /**
   * Superset's embedded SDK, downloaded by `composer install` (see composer.json).
   */
  public const SDK_FILE = 'packages/superset-embedded-sdk/bundle/index.js';

  public function run() {
    $id = (int) CRM_Utils_Request::retrieve('id', 'Positive', NULL, TRUE);
    $dashboard = SupersetDashboard::get(FALSE)
      ->addSelect('title', 'embed_id')
      ->addWhere('id', '=', $id)
      ->execute()
      ->first();
    if (!$dashboard || !CRM_Superset_BAO_SupersetDashboard::checkViewAccess($id)) {
      CRM_Utils_System::permissionDenied();
      return;
    }
    CRM_Utils_System::setTitle($dashboard['title']);

    $supersetUrl = (string) Civi::settings()->get('superset_base_url');
    $sdkInstalled = file_exists(E::path(self::SDK_FILE));
    $this->assign('isConfigured', $supersetUrl !== '');
    $this->assign('sdkInstalled', $sdkInstalled);
    if ($supersetUrl !== '' && $sdkInstalled) {
      Civi::resources()
        ->addScriptFile(E::LONG_NAME, self::SDK_FILE)
        ->addScriptFile(E::LONG_NAME, 'js/dashboard.js')
        ->addStyleFile(E::LONG_NAME, 'css/dashboard.css')
        ->addVars('superset', [
          'dashboardId' => $id,
          'embedId' => $dashboard['embed_id'],
          'supersetUrl' => rtrim($supersetUrl, '/'),
        ]);
    }
    parent::run();
  }

}
