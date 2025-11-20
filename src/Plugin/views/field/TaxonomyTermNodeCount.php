<?php

namespace Drupal\views_term_count\Plugin\views\field;

use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\views\Plugin\views\field\FieldPluginBase;
use Drupal\views\ResultRow;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A handler to provide a count of nodes associated with a taxonomy term.
 *
 * @ingroup views_field_handlers
 *
 * @ViewsField("term_node_count")
 */
class TaxonomyTermNodeCount extends FieldPluginBase {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The entity field manager.
   *
   * @var \Drupal\Core\Entity\EntityFieldManagerInterface
   */
  protected $entityFieldManager;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * Constructs a TaxonomyTermNodeCount object.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $entity_field_manager
   *   The entity field manager.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    Connection $database,
    EntityTypeManagerInterface $entity_type_manager,
    EntityFieldManagerInterface $entity_field_manager,
    LanguageManagerInterface $language_manager
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->database = $database;
    $this->entityTypeManager = $entity_type_manager;
    $this->entityFieldManager = $entity_field_manager;
    $this->languageManager = $language_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('database'),
      $container->get('entity_type.manager'),
      $container->get('entity_field.manager'),
      $container->get('language_manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function query() {
    // Add the count as a formula field for sorting support.
    $this->ensureMyTable();

    // Get all taxonomy reference fields on nodes.
    $taxonomy_fields = $this->getTaxonomyReferenceFields();

    if (empty($taxonomy_fields)) {
      return;
    }

    // Build WHERE conditions for taxonomy field matching.
    $where_conditions = [];
    foreach ($taxonomy_fields as $field_name => $field_info) {
      $table_name = 'node__' . $field_name;
      $column_name = $field_name . '_target_id';
      $where_conditions[] = "$field_name.$column_name = " . $this->tableAlias . ".tid";
    }

    // Get current language for multilingual support.
    $current_language = $this->languageManager->getCurrentLanguage()->getId();
    // Escape the language code for safe SQL inclusion.
    $escaped_langcode = $this->database->escapeLiteral($current_language);

    // Build the subquery SQL manually to avoid placeholder conflicts.
    $joins = [];
    foreach ($taxonomy_fields as $field_name => $field_info) {
      $table_name = 'node__' . $field_name;
      $joins[] = "LEFT OUTER JOIN {" . $table_name . "} $field_name ON $field_name.entity_id = nfd.nid AND $field_name.deleted = 0";
    }

    $where_clause = '(' . implode(' OR ', $where_conditions) . ')';

    // Build the formula using raw SQL to avoid parameter binding issues.
    $formula = "(SELECT COUNT(*) FROM {node_field_data} nfd " .
      implode(' ', $joins) .
      " WHERE nfd.status = 1 AND nfd.langcode = " . $escaped_langcode . " AND " . $where_clause . ")";

    // Add the formula field.
    $this->field_alias = $this->query->addField(NULL, $formula, $this->tableAlias . '_' . $this->field);
    $this->addAdditionalFields();
  }

  /**
   * {@inheritdoc}
   */
  public function clickSort($order) {
    if (isset($this->field_alias)) {
      $this->query->addOrderBy(NULL, NULL, $order, $this->field_alias);
    }
  }

  /**
   * {@inheritdoc}
   */
  public function render(ResultRow $values) {
    $value = $this->getValue($values);
    return $this->sanitizeValue($value);
  }

  /**
   * Get all taxonomy reference fields on node entities.
   *
   * @return array
   *   An array of field names and their definitions.
   */
  protected function getTaxonomyReferenceFields() {
    $fields = [];
    $field_map = $this->entityFieldManager->getFieldMapByFieldType('entity_reference');

    if (isset($field_map['node'])) {
      foreach ($field_map['node'] as $field_name => $field_info) {
        // Get field storage definition to check target type.
        $field_storage_definitions = $this->entityFieldManager->getFieldStorageDefinitions('node');
        if (isset($field_storage_definitions[$field_name])) {
          $field_storage = $field_storage_definitions[$field_name];
          $settings = $field_storage->getSettings();

          // Only include fields that reference taxonomy terms.
          if (isset($settings['target_type']) && $settings['target_type'] === 'taxonomy_term') {
            $fields[$field_name] = $field_info;
          }
        }
      }
    }

    return $fields;
  }

}
