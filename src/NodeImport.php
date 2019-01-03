<?php

namespace Drupal\node_export;

use Drupal\Core\Entity\EntityStorageException;
use Drupal\node\Entity\Node;

/**
 * Provides a Node Import function.
 */
class NodeImport {

  /**
   * Prepares a field-value array for the node to be imported.
   *
   * @param array $nodeArray
   *   An exported node array.
   *
   * @return array
   *   An array containing field-value pairs of the node.
   */
  protected static function unload(array $nodeArray) {
    $fieldValues = [];
    foreach ($nodeArray as $fields => $value) {
      $fieldValues[$fields] = $value;
    }
    $fieldValues['type'] = $nodeArray['type'][0]['target_id'];
    return $fieldValues;
  }

  /**
   * Imports a node with given field-value array.
   *
   * @param array $nodeArray
   *   An exported node array.
   *
   * @return int
   *   The ID of the imported node.
   */
  public static function import(array $nodeArray) {

    $fieldValues = self::unload($nodeArray);
    $config = \Drupal::config('node_export.settings');
    $operation = $config->get('node_export_import');
    $id = $fieldValues['nid'][0]['value'];

    unset($fieldValues['nid']);
    unset($fieldValues['vid']);
    unset($fieldValues['uuid']);

    switch ($operation) {
      case 'new':
        $newNode = Node::create($fieldValues);
        break;

      case 'replace':
        $newNode = Node::load($id);
        if ($newNode) {
          foreach ($fieldValues as $field => $values) {
            $newNode->set($field, $values);
          }
          $newNode->setNewRevision(TRUE);
          $newNode->setRevisionCreationTime(\Drupal::time()->getRequestTime());
          $newNode->setRevisionUserId($fieldValues['uid'][0]['target_id']);
        }
        else {
          $newNode = Node::create($fieldValues);
        }
        break;

      case 'skip':
        if (Node::load($id)) {
          return $id;
        }
        $newNode = Node::create($fieldValues);
        break;
    }

    try {
      $newNode->save();
      $id = $newNode->id();
    }
    catch (EntityStorageException $e) {
      \Drupal::logger('node_export')->error($e->getMessage());
    }
    return $id;
  }

  /**
   * Batch operations method to import a given node object.
   *
   * @param array $nodeArray
   *   An exported node array.
   * @param array $context
   *   An array of contextual key/value information for rebuild batch process.
   */
  public static function nodeImport(array $nodeArray, array &$context) {
    $message = 'Importing Nodes...';
    $context['message'] = $message;
    $context['results'][] = self::import($nodeArray);
  }

  /**
   * Batch finish callback method. Handles results & display messages to user.
   *
   * @param bool $success
   *   Whether or not any fatal PHP errors were detected.
   * @param array $results
   *   An array containing the results key of context array.
   * @param array $operations
   *   An array containing batch operations.
   */
  public static function nodeImportFinishedCallback($success, array $results, array $operations) {
    // The 'success' parameter means no fatal PHP errors were detected. All
    // other error management should be handled using 'results'.
    if ($success) {
      $message = \Drupal::translation()->formatPlural(
        count($results),
        'One node processed.', '@count posts processed.'
      );
    }
    else {
      $message = t('Finished with an error.');
    }
    drupal_set_message($message);
  }

}
