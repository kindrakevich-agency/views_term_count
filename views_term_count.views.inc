<?php

/**
 * @file
 * Views integration for views_term_count module.
 */

/**
 * Implements hook_views_data_alter().
 */
function views_term_count_views_data_alter(array &$data) {
  // Add the node count field to taxonomy term data.
  $data['taxonomy_term_field_data']['term_node_count'] = [
    'title' => t('Node count'),
    'help' => t('The number of nodes associated with this taxonomy term. Works with multilingual content.'),
    'field' => [
      'id' => 'term_node_count',
    ],
  ];
}
