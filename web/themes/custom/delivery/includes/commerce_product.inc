<?php

use Drupal\image\Entity\ImageStyle;
use Drupal\Core\Entity\Entity\EntityViewDisplay;

function delivery_preprocess_commerce_product__product_card(array &$variables) {
  $product = $variables['product_entity'];
  
  if ($product->hasVariations()) {
    $variation_ids = $product->getVariationIds();
  	$variation = $product->getDefaultVariation();

  	if ($variation) {
      $variables['weight'] = !$variation->get('field_weight')->isEmpty() ? $variation->field_weight->value : '';
      $price_number = (int) $variation->getPrice()->getNumber();
      $variables['price'] = count($variation_ids) > 1 ? 'от ' . $price_number . ' ₽' : $price_number . ' ₽';

      $view_mode = 'product_card';
      $entity_display = EntityViewDisplay::collectRenderDisplay($variation, $view_mode);
      $component = $entity_display->getComponent('field_images');
      $image_style = $component['settings']['image_style'] ?? 'default';

      $variables['media_image'] = ['src' => ''];
      if (!$variation->get('field_images')->isEmpty()) {
        $image_style = ImageStyle::load($image_style);

        if ($image_style) {
          $image_field = $variation->field_images->first()->entity->field_media_image->first()->getValue();

          $dimensions = [
            'width' => $image_field['width'],
            'height' => $image_field['height'],
          ];

          $uri = $variation->field_images->first()->entity->field_media_image->entity->getFileUri();

          $image_style->transformDimensions($dimensions, $uri);

          $variables['media_image'] = [
            'src' => $image_style->buildUrl($uri),
            'alt' => $product->label(),
            'width' => $dimensions['width'],
            'height' => $dimensions['height'],
            'ratio' => 'ratio-auto'
          ];
        }
      }
    }
  }
}


function delivery_preprocess_commerce_product__full(array &$variables) {
  $product = $variables['product_entity'];

  $variables['attributes']['class'] = ['product__full'];
}