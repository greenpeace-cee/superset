<?php
use CRM_Superset_ExtensionUtil as E;

return [
  [
    'name' => 'SavedSearch_superset_dashboards',
    'entity' => 'SavedSearch',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'superset_dashboards',
        'label' => E::ts('Superset Dashboards'),
        'api_entity' => 'SupersetDashboard',
        'api_params' => [
          'version' => 4,
          'select' => [
            'id',
            'title',
          ],
          'orderBy' => [],
          'where' => [],
          'groupBy' => [],
          'join' => [],
          'having' => [],
        ],
      ],
      'match' => ['name'],
    ],
  ],
  [
    'name' => 'SavedSearch_superset_dashboards_SearchDisplay_superset_dashboards_table',
    'entity' => 'SearchDisplay',
    'cleanup' => 'unused',
    'update' => 'unmodified',
    'params' => [
      'version' => 4,
      'values' => [
        'name' => 'superset_dashboards_table',
        'label' => E::ts('Superset Dashboards'),
        'saved_search_id.name' => 'superset_dashboards',
        'type' => 'table',
        'settings' => [
          'description' => NULL,
          'sort' => [
            ['title', 'ASC'],
          ],
          'limit' => 50,
          'pager' => [],
          'placeholder' => 5,
          'columns' => [
            [
              'type' => 'field',
              'key' => 'title',
              'dataType' => 'String',
              'label' => E::ts('Title'),
              'sortable' => TRUE,
              'link' => [
                'path' => '',
                'entity' => 'SupersetDashboard',
                'action' => 'view',
                'join' => '',
                'target' => '',
              ],
            ],
            [
              'type' => 'menu',
              'label' => '',
              'icon' => 'fa-bars',
              'size' => 'btn-xs',
              'style' => 'default-outline',
              'alignment' => 'text-right',
              'links' => [
                [
                  'entity' => 'SupersetDashboard',
                  'action' => 'update',
                  'join' => '',
                  'target' => 'crm-popup',
                  'icon' => 'fa-pencil',
                  'text' => E::ts('Edit'),
                  'style' => 'default',
                  'path' => '',
                  'task' => '',
                ],
                [
                  'entity' => 'SupersetDashboard',
                  'action' => 'delete',
                  'join' => '',
                  'target' => 'crm-popup',
                  'icon' => 'fa-trash',
                  'text' => E::ts('Delete'),
                  'style' => 'danger',
                  'path' => '',
                  'task' => 'delete',
                ],
              ],
            ],
          ],
          'toolbar' => [
            [
              'entity' => 'SupersetDashboard',
              'action' => 'add',
              'target' => 'crm-popup',
              'icon' => 'fa-plus',
              'text' => E::ts('Add Dashboard'),
              'style' => 'primary',
            ],
          ],
          'actions' => FALSE,
          'classes' => ['table', 'table-striped'],
        ],
      ],
      'match' => [
        'saved_search_id',
        'name',
      ],
    ],
  ],
];
