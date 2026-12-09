<?php

use CRM_Superset_ExtensionUtil as E;

/**
 * Collection of upgrade steps.
 */
class CRM_Superset_Upgrader extends CRM_Extension_Upgrader_Base {

  /**
   * Grant access to dashboards by permission instead of ACL records.
   */
  public function upgrade_1000(): bool {
    CRM_Core_DAO::executeQuery('UPDATE civicrm_superset_dashboard SET title = embed_id WHERE title IS NULL');
    E::schema()->alterSchemaField('SupersetDashboard', 'title', [
      'title' => E::ts('Title'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'required' => TRUE,
      'description' => E::ts('Title of the dashboard as displayed to users'),
    ]);
    E::schema()->alterSchemaField('SupersetDashboard', 'permission', [
      'title' => E::ts('Permissions'),
      'sql_type' => 'text',
      'input_type' => 'Select',
      'description' => E::ts('Users with any of these permissions may view the dashboard'),
      'serialize' => CRM_Core_DAO::SERIALIZE_JSON,
    ]);
    CRM_Core_DAO::executeQuery("DELETE FROM civicrm_acl WHERE object_table = 'civicrm_superset_dashboard'");
    return TRUE;
  }

}
