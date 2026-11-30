<?php

/**
 * Implements hook_theme_suggestions_taxonomy_term_alter().
 */
function delivery_theme_suggestions_taxonomy_term_alter(array &$suggestions, array $variables, $hook) {
  /** @var \Drupal\taxonomy\TermInterface $term */
  $term = $variables['elements']['#taxonomy_term'];

  // Получаем view mode, если он передан.
  $view_mode = $variables['elements']['#view_mode'] ?? 'full';

  // 1. Suggestion с учётом словаря и view mode.
  $suggestions[] = 'taxonomy_term__' . $term->bundle() . '__' . $view_mode;

  // 2. Suggestion только с учётом view mode (для любого словаря).
  $suggestions[] = 'taxonomy_term__' . $view_mode;

  // 3. Suggestion с учётом ID термина и view mode.
  $suggestions[] = 'taxonomy_term__' . $term->id() . '__' . $view_mode;
}


function delivery_preprocess_taxonomy_term__category__front_products(array &$variables) {
  $term = $variables['elements']['#taxonomy_term'];

  $product_storage = Drupal::entityTypeManager()->getStorage('commerce_product');
  $product_ids = $product_storage->getQuery()
    ->condition('status', 1)
    ->condition('field_category', $term->id())
    ->accessCheck()
    ->range(0, 4)
    ->sort('created', 'DESC')
    ->execute();

    if (!empty($product_ids)) {
      $products = $product_storage->loadMultiple($product_ids);

      foreach ($products as $product) {
        $variables['products'][] = [
          'product' => $product,
          'view_mode' => 'product_card',
        ];
      }
    }
}
