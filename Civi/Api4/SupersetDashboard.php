<?php

namespace Civi\Api4;

/**
 * SupersetDashboard entity.
 *
 * Provided by the superset extension.
 *
 * @package Civi\Api4
 */
class SupersetDashboard extends Generic\DAOEntity {

  /**
   * @param bool $checkPermissions
   * @return \Civi\Api4\Action\SupersetDashboard\GuestToken
   */
  public static function guestToken($checkPermissions = TRUE) {
    return (new Action\SupersetDashboard\GuestToken(__CLASS__, __FUNCTION__))
      ->setCheckPermissions($checkPermissions);
  }

  public static function permissions() {
    return [
      'meta' => ['access superset dashboards'],
      'default' => ['administer superset'],
      'get' => ['access superset dashboards'],
      'guestToken' => ['access superset dashboards'],
    ];
  }

}
