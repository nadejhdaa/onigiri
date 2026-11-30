<?php

// declare(strict_types=1);.
namespace Drupal\commerce_product_variation_ui\Form;

use Drupal\commerce_cart\CartManagerInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\commerce_product\Entity\ProductInterface;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\DependencyInjection\DependencySerializationTrait;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce\PurchasableEntityInterface;
use Drupal\commerce_store\SelectStoreTrait;
use Drupal\commerce_order\Resolver\OrderTypeResolverInterface;
use Drupal\commerce\Context;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_price\Resolver\ChainPriceResolverInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Ajax\HtmlCommand;
// Use Drupal\Core\Ajax\MessageCommand;
// use Drupal\commerce_price\CurrencyFormatterInterface;.
use Drupal\commerce_price\CurrencyFormatter;
use Drupal\image\Entity\ImageStyle;
use Drupal\custom_product_commerce_utility\CartService;
use Drupal\delivery_constants\ProjectConstants;
use Drupal\views\Views;

/**
 *
 */
final class InCartForm extends FormBase {
}