<?php

use Drupal\Component\Utility\Html;

/**
 * Implements hook_preprocess_block() for the delivery_cart block.
 */
function delivery_preprocess_block(&$variables) {
  $variables['attributes']['class'][] = Html::cleanCssIdentifier('delivery__' . $variables['plugin_id']);
 
  if(!empty($variables['elements']['#id'])) {
    $id = $variables['elements']['#id'];
 
    switch ($id) {
      case 'delivery_main_menu':
        $variables['attributes']['class'][] = 'w-100';
        break;
      case 'copyright':
        $variables['attributes']['class'][] = 'fs-5';
        break;

      case 'delivery_breadcrumbs':
        $variables['attributes']['class'][] = 'mb-5';
        break;
      
      case 'delivery_views_block__delivery_cart_sidebar_block_1':
        $variables['attributes']['class'][] = 'h-100';
        $variables['attributes']['class'][] = 'delivery__sidebar__block';
        break;
    }
  }
}

 