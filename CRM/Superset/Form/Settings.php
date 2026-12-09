<?php

/**
 * Superset settings.
 *
 * The generic settings form, except that the password is stored encrypted
 * and an empty password field keeps the stored password.
 */
class CRM_Superset_Form_Settings extends CRM_Admin_Form_Generic {

  protected function saveMetadataDefinedSettings($params) {
    if (($params['superset_password'] ?? '') === '') {
      unset($params['superset_password']);
    }
    else {
      $params['superset_password'] = Civi::service('crypto.token')->encrypt($params['superset_password'], 'CRED');
    }
    parent::saveMetadataDefinedSettings($params);
  }

  public function getTemplateFileName() {
    return 'CRM/Admin/Form/Generic.tpl';
  }

}
