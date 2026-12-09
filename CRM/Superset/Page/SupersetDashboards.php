<?php

use Civi\Api4;
use CRM_Superset_ExtensionUtil as E;

class CRM_Superset_Page_SupersetDashboards extends CRM_Core_Page {

  public function run() {
    // Include resources
    $resources = Civi::resources();
    $resources->addScriptUrl('https://unpkg.com/@superset-ui/embedded-sdk');
    $resources->addScriptFile('superset', 'js/embed-superset.js');
    $resources->addStyleFile('superset', 'css/superset.css');

    $resources->addVars('superset', [
      'SUPERSET_BASE_URL' => Civi::settings()->get('superset_base_url'),
    ]);

    // Get viewable dashboard IDs
    $dashboards = [];
    foreach (Api4\SupersetDashboard::get()->execute() as $dashboard) {
      $dashboard['viewable'] = TRUE;
      $dashboards[] = $dashboard;
    }

    $this->assign('dashboards', $dashboards);

    // Run
    parent::run();
  }

}
