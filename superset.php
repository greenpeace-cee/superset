<?php

require_once 'superset.civix.php';
// phpcs:disable
use CRM_Superset_ExtensionUtil as E;
// phpcs:enable
use Civi\Api4\SupersetDashboard;

/**
 * Implements hook_civicrm_config().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_config/
 */
function superset_civicrm_config(&$config): void {
  _superset_civix_civicrm_config($config);
}

/**
 * Implements hook_civicrm_install().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_install
 */
function superset_civicrm_install(): void {
  _superset_civix_civicrm_install();
}

/**
 * Implements hook_civicrm_enable().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_enable
 */
function superset_civicrm_enable(): void {
  _superset_civix_civicrm_enable();
}

// --- Functions below this ship commented out. Uncomment as required. ---

/**
 * Implements hook_civicrm_preProcess().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_preProcess
 */
//function superset_civicrm_preProcess($formName, &$form): void {
//
//}

/**
 * Implements hook_civicrm_navigationMenu().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_navigationMenu
 */
//function superset_civicrm_navigationMenu(&$menu): void {
//  _superset_civix_insert_navigation_menu($menu, 'Mailings', [
//    'label' => E::ts('New subliminal message'),
//    'name' => 'mailing_subliminal_message',
//    'url' => 'civicrm/mailing/subliminal',
//    'permission' => 'access CiviMail',
//    'operator' => 'OR',
//    'separator' => 0,
//  ]);
//  _superset_civix_navigationMenu($menu);
//}

/**
 * Implements hook_civicrm_permission().
 *
 * @link https://docs.civicrm.org/dev/en/latest/hooks/hook_civicrm_permission
 */
function superset_civicrm_permission(&$permissions): void {
  $permissions['access superset dashboards'] = [
    'label' => E::ts('Superset: access dashboards'),
    'description' => E::ts("View the dashboards that require one of the user's permissions"),
    'implied_by' => ['administer superset', 'view all superset dashboards'],
  ];
  $permissions['view all superset dashboards'] = [
    'label' => E::ts('Superset: view all dashboards'),
    'description' => E::ts('View every dashboard, whatever permissions it requires'),
    'implied_by' => ['administer superset'],
  ];
  $permissions['administer superset'] = [
    'label' => E::ts('Superset: administer'),
    'description' => E::ts('Manage dashboards and settings, and view all dashboards'),
  ];
}

/**
 * Implements hook_civicrm_cryptoRotateKey().
 *
 * Encrypts the stored Superset password with the current CRED key.
 */
function superset_civicrm_cryptoRotateKey($tag, $log): void {
  if ($tag !== 'CRED') {
    return;
  }
  if (Civi::settings()->getMandatory('superset_password') !== NULL) {
    $log->warning('The settings override for superset_password cannot be changed automatically.');
  }
  $password = Civi::settings()->getExplicit('superset_password');
  if (!empty($password)) {
    $newValue = Civi::service('crypto.token')->rekey($password, 'CRED');
    if ($newValue !== NULL) {
      Civi::settings()->set('superset_password', $newValue);
      $log->info('Updated superset_password');
    }
  }
}

/**
 * Implements hook_civicrm_permissionList().
 *
 * Adds a virtual permission `@superset:<id>` for each dashboard, e.g. for its
 * menu item.
 */
function superset_civicrm_permissionList(&$permissions): void {
  $dashboards = SupersetDashboard::get(FALSE)
    ->addSelect('id', 'title')
    ->execute();
  foreach ($dashboards as $dashboard) {
    $permissions[CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX . $dashboard['id']] = [
      'group' => 'superset',
      'title' => E::ts('Superset: %1', [1 => $dashboard['title']]),
      'description' => E::ts('Users who may view this dashboard'),
    ];
  }
}

/**
 * Implements hook_civicrm_permission_check().
 *
 * Grants `@superset:<id>` to users who may view the dashboard.
 */
function superset_civicrm_permission_check($permission, &$granted, $contactId): void {
  $prefix = CRM_Superset_BAO_SupersetDashboard::VIRTUAL_PERMISSION_PREFIX;
  if (str_starts_with($permission, $prefix) && strlen($permission) > strlen($prefix)) {
    $granted = CRM_Superset_BAO_SupersetDashboard::checkViewAccess((int) substr($permission, strlen($prefix)), $contactId ? (int) $contactId : NULL);
  }
}
