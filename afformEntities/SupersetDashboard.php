<?php

use CRM_Superset_ExtensionUtil as E;

return [
  'type' => 'primary',
  'defaults' => "{}",
  'boilerplate' => [
    ['#tag' => 'af-field', 'name' => 'title'],
    ['#tag' => 'af-field', 'name' => 'embed_id'],
    ['#tag' => 'af-field', 'name' => 'permission'],
  ],
  'icon' => 'fa-bar-chart'
];
