<?php

function delivery_preprocess_image_style(array &$variables) {
  $style_name = $variables['style_name'];
  $uri = $variables['uri'];
  onigiri_utility_is_image_style_generated($style_name, $uri);
}