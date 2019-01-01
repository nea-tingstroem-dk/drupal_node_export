<?php

namespace Drupal\node_export;

use Drupal\node\Entity\Node;

/**
 * Provides a Node Export function.
 */
class NodeExport {

  /**
   * Prepares a URI for the file to be saved.
   *
   * @param string $format
   *   The format of the file to be saved.
   *
   * @return string
   *   A URI for the file to be saved.
   */
  protected static function getFileUri($format) {
    return uniqid(file_default_scheme() . '://node_export_') . '.' . strtolower($format);
  }

  /**
   * Prepares an array of field-value pairs of nodes.
   *
   * @param int[] $ids
   *   The ids of the nodes to be exported.
   *
   * @return array
   *   An array of field-value pairs of nodes.
   */
  protected static function getNodesArray(array $ids) {
    $nodes = empty($ids) ? Node::loadMultiple() : Node::loadMultiple($ids);
    $index = 0;
    $nodesArray = [];
    foreach ($nodes as $node) {
      foreach ($node as $key => $value) {
        $nodesArray[$index][$key] = $node->get($key)->getValue()[0];
      }
      $index++;
    }
    return $nodesArray;
  }

  /**
   * Exports nodes to a specified format to a file/code.
   *
   * @param int[] $ids
   *   The ids of the nodes to be exported.
   * @param string $format
   *   The format of the file to be saved.
   * @param bool $save
   *   Whether to save the file or return the code.
   *
   * @return \Drupal\file\FileInterface|false|string
   *   Returns either the code to be exported, file entity or FALSE.
   */
  public static function export(array $ids, $format, $save) {
    $nodesArray = NodeExport::getNodesArray($ids);
    switch ($format) {
      case 'dsv':
        // TODO: Implement delimiter separated values.
        break;

      case 'json':
        $data = json_encode($nodesArray);
        break;

      case 'serialize':
        // TODO: Implement PHP serialized object.
        break;

      case 'xml':
        // TODO: Implement XML.
        break;
    }
    return $save ? file_save_data($data, NodeExport::getFileUri($format), FILE_EXISTS_REPLACE) : $data;
  }

  /**
   *
   */
  public static function nodeExport($nid, &$context) {
    $message = 'Exporting Nodes...';
    $context['results'][] = $nid;
    $context['message'] = $message;
  }

  /**
   *
   */
  public static function nodeExportFinishedCallback($success, $results, $operations) {
    // The 'success' parameter means no fatal PHP errors were detected. All
    // other error management should be handled using 'results'.
    if ($success) {
      $message = \Drupal::translation()->formatPlural(
        count($results),
        'One node exported ', '@count nodes exported '
      );
    }
    else {
      $message = t('Finished with an error.');
    }
    $file = NodeExport::export($results, 'json', TRUE);
    if ($file) {
      $message = $message . ' to ' . \Drupal::service('file_system')->realpath($file->getFileUri());
      drupal_set_message($message);
    }
  }

}
