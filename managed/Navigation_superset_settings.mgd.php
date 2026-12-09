<?php

use CRM_Superset_ExtensionUtil as E;

return [
  [
    'name' => 'Navigation_superset_settings',
    'entity' => 'Navigation',
    'cleanup' => 'always',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'domain_id' => 'current_domain',
        'parent_id.name' => 'System Settings',
        'name' => 'superset_settings',
        'label' => E::ts('Superset Settings'),
        'url' => 'civicrm/admin/setting/superset?reset=1',
        'permission' => ['administer superset'],
        'is_active' => TRUE,
      ],
      'match' => ['domain_id', 'name'],
    ],
  ],
];
