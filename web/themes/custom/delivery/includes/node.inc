<?php

use Drupal\image\Entity\ImageStyle;

function delivery_preprocess_node__banner__banner(&$variables) {
  $node = $variables['node'];

  if ($node->hasField('field_banner') && !$node->get('field_banner')->isEmpty()) {
    $media = $node->get('field_banner')->first()->entity;
    
    $style = ImageStyle::load('splide_main');

    if ($style) {
      $uri = $media->get('field_media_image')->first()->entity->getFileUri();
      $variables['banner_image_url'] = $style->buildUrl($uri);
 
      $original_image = \Drupal::service('image.factory')->get($uri);
      $dimensions = [
        'width' => $original_image->getWidth(),
        'height' => $original_image->getHeight(),
      ];

      $style->transformDimensions($dimensions, $uri);

      $variables['banner_image_width'] = $dimensions['width'];
      $variables['banner_image_height'] = $dimensions['height'];
    } 
  }

  if ($node->hasField('field_banner_link') && !$node->get('field_banner_link')->isEmpty()) {
    $variables['banner_link'] = $node->field_banner_link->value;
  }
}