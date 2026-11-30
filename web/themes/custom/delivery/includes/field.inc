<?php

/**
 * Implements hook_preprocess_field__field_smm_links.
 */
function delivery_preprocess_field__field_smm_links(&$variables) {
  $variables['attributes']['class'][] = 'd-flex';
  $variables['attributes']['class'][] = 'gap-3';
  $variables['attributes']['class'][] = 'justify-content-end';
}

/**
 * Implements hook_theme_suggestions_field_alter().
 */
function delivery_theme_suggestions_field_alter(array &$suggestions, array $variables) {
  $element = $variables['element'];
  $suggestions[] = 'field__' . $element['#entity_type'] . '__' . $element['#field_name'] . '__' . $element['#view_mode'];
}

/**
 * Implements hook_preprocess_field__field_smm_links.
 */
function delivery_preprocess_field__commerce_product__body(&$variables) {
  $variables['item_classes'] = ['text-light', 'fs-6', 'mt-1'];
}

/**
 * Implements hook_preprocess_field__field_kbzhu().
 */
function delivery_preprocess_field__field_kbzhu(&$variables) {
  $field_settings = $variables['items'][0]['content']['#field_settings']['field_settings'];
  $field_items = $variables['items'][0]['content']['#item']->toArray();

  foreach ($field_settings as $key => $value) { 
    $items[$key]['#markup'] = is_string($field_items[$key]) ? $field_items[$key] : $field_items[$key]['#markup'];
    $items[$key]['#prefix'] = $value['label'];
  }

  $variables['list_items'] = $items;
}
 