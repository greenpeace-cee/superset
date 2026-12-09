<?php

use Civi\Api4\Permission;

class CRM_Superset_BAO_SupersetDashboard extends CRM_Superset_DAO_SupersetDashboard {

  /**
   * Prefix of the virtual permission for one dashboard: `@superset:<id>`.
   */
  public const VIRTUAL_PERMISSION_PREFIX = '@superset:';

  /**
   * Whether the user may view the dashboard.
   *
   * Users with "view all superset dashboards" (or "administer superset") may
   * view every dashboard. Other users need "access superset dashboards" and
   * any one of the dashboard's permissions.
   *
   * @param int $dashboardId
   * @param int|null $contactId
   *   Defaults to the logged-in user. "has user role" permissions are always
   *   checked for the logged-in user (CRM_Core_Permission::check()).
   *
   * @return bool
   */
  public static function checkViewAccess(int $dashboardId, ?int $contactId = NULL): bool {
    return (bool) self::filterViewable(
      'SELECT id, permission FROM civicrm_superset_dashboard WHERE id = %1',
      [1 => [$dashboardId, 'Integer']],
      $contactId
    );
  }

  /**
   * IDs of the dashboards the user may view (see checkViewAccess()).
   *
   * @param int|null $contactId
   *   Defaults to the logged-in user.
   *
   * @return int[]
   */
  public static function getViewableIds(?int $contactId = NULL): array {
    return self::filterViewable('SELECT id, permission FROM civicrm_superset_dashboard', [], $contactId);
  }

  /**
   * IDs of the dashboards selected by the query that the user may view.
   *
   * @return int[]
   */
  private static function filterViewable(string $query, array $params, ?int $contactId): array {
    $viewsAll = CRM_Core_Permission::check('view all superset dashboards', $contactId);
    if (!$viewsAll && !CRM_Core_Permission::check('access superset dashboards', $contactId)) {
      return [];
    }
    $ids = [];
    $dao = CRM_Core_DAO::executeQuery($query, $params);
    while ($dao->fetch()) {
      $permissions = self::withoutVirtualPermissions(
        (array) CRM_Core_DAO::unSerializeField($dao->permission, self::SERIALIZE_JSON)
      );
      if ($viewsAll || ($permissions && CRM_Core_Permission::check([$permissions], $contactId))) {
        $ids[] = (int) $dao->id;
      }
    }
    return $ids;
  }

  /**
   * Limits API4 `get` to the dashboards the user may view.
   */
  public function addSelectWhereClause(?string $entityName = NULL, ?int $userId = NULL, array $conditions = []): array {
    $clauses = [];
    if (!CRM_Core_Permission::check('view all superset dashboards', $userId)) {
      $ids = self::getViewableIds($userId);
      $clauses['id'][] = $ids ? 'IN (' . implode(',', $ids) . ')' : '= 0';
    }
    CRM_Utils_Hook::selectWhereClause($this, $clauses, $userId, $conditions);
    return $clauses;
  }

  /**
   * Options for the `permission` field: all active permissions.
   *
   * Dashboards' own virtual permissions are left out: a dashboard can't be
   * made visible through another dashboard.
   *
   * @return array
   *   Permission name => title
   */
  public static function getPermissionOptions(): array {
    $permissions = Permission::get(FALSE)
      ->addSelect('name', 'title')
      ->addWhere('is_active', '=', TRUE)
      ->execute();
    $options = [];
    foreach ($permissions as $permission) {
      if (self::withoutVirtualPermissions([$permission['name']])) {
        $options[$permission['name']] = $permission['title'] ?? $permission['name'];
      }
    }
    return $options;
  }

  private static function withoutVirtualPermissions(array $permissions): array {
    return array_values(array_filter($permissions, function ($permission) {
      return !str_starts_with((string) $permission, self::VIRTUAL_PERMISSION_PREFIX);
    }));
  }

}
