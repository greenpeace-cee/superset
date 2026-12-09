<?php

use CRM_Superset_ExtensionUtil as E;

return [
  'superset_base_url' => [
    'name' => 'superset_base_url',
    'type' => 'String',
    'default' => NULL,
    'html_type' => 'text',
    'title' => E::ts('Superset URL'),
    'description' => E::ts('URL of the Superset instance, as the browser reaches it, e.g. https://superset.example.org'),
    'is_domain' => 1,
    'is_contact' => 0,
    'settings_pages' => ['superset' => ['weight' => 10]],
  ],
  'superset_api_url' => [
    'name' => 'superset_api_url',
    'type' => 'String',
    'default' => NULL,
    'html_type' => 'text',
    'title' => E::ts('Superset API URL'),
    'description' => E::ts('URL of the Superset instance for requests from the CiviCRM server, if it differs from the Superset URL'),
    'is_domain' => 1,
    'is_contact' => 0,
    'settings_pages' => ['superset' => ['weight' => 20]],
  ],
  'superset_username' => [
    'name' => 'superset_username',
    'type' => 'String',
    'default' => NULL,
    'html_type' => 'text',
    'title' => E::ts('Superset username'),
    'description' => E::ts('Superset user that requests guest tokens'),
    'is_domain' => 1,
    'is_contact' => 0,
    'settings_pages' => ['superset' => ['weight' => 30]],
  ],
  'superset_password' => [
    'name' => 'superset_password',
    'type' => 'String',
    'default' => NULL,
    'html_type' => 'password',
    'title' => E::ts('Superset password'),
    'description' => E::ts('Stored encrypted if CIVICRM_CRED_KEYS is set. Leave empty to keep the current password.'),
    'is_domain' => 1,
    'is_contact' => 0,
    'settings_pages' => ['superset' => ['weight' => 40]],
  ],
];
