<?php

declare(strict_types=1);

namespace Drupal\custom_product_commerce_utility;

use Drupal\commerce_cart\CartProviderInterface;
use Drupal\commerce_price\CurrencyFormatter;
use Drupal\commerce_store\CurrentStoreInterface;
use Drupal\commerce\PurchasableEntityInterface;
use Drupal\commerce_order\Entity\OrderItemInterface;
use Drupal\commerce_store\SelectStoreTrait;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\commerce_order\Resolver\OrderTypeResolverInterface;
use Drupal\commerce_cart\CartManagerInterface;
use Drupal\commerce\Context;
use Drupal\Core\Session\AccountInterface;
use Drupal\commerce_price\Resolver\ChainPriceResolverInterface;

/**
 * @todo Add class description.
 */
final class CartService {

  use SelectStoreTrait;

  /**
   * Constructs a CartService object.
   */
  public function __construct(
    private readonly CartProviderInterface $commerceCartCartProvider,
    private readonly CurrentStoreInterface $commerceStoreCurrentStore,
    private readonly CurrencyFormatter $commercePriceCurrencyFormatter,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    protected readonly OrderTypeResolverInterface $orderTypeResolver,
    private readonly CartManagerInterface $cartManager,
    private readonly AccountInterface $currentUser,
    private readonly ChainPriceResolverInterface $chainPriceResolver,
  ) {}

  /**
   * @todo Add method description.
   */
  public function getCartItems() {
    $cart = $this->getCart();

    if ($cart) {
      return $cart->getItems();
    }

    return;
  }

  public function getTotalPrice() {
    $cart = $this->getCart();

    if ($cart) {
      $total_price = $cart->getTotalPrice();
      if($total_price) {
        return $this->commercePriceCurrencyFormatter->format($total_price->getNumber(), $total_price->getCurrencyCode());
      } 
    }

    return '';
  }

  public function getTotalPriceFromOrder($order) {
    if ($order) {
      $total_price = $order->getTotalPrice();
      if($total_price) {
        return $this->commercePriceCurrencyFormatter->format($total_price->getNumber(), $total_price->getCurrencyCode());
      } 
    }

    return '';
  }

  public function getCart($variation = NULL, $order_item = NULL) {
    if(empty($variation)) {
      $store = $this->commerceStoreCurrentStore->getStore();
      $cart = $this->commerceCartCartProvider->getCart('default', $store);
    }
    else {
      $store = $this->selectStore($variation);
      $order_type_id = $this->orderTypeResolver->resolve($order_item);

      $cart = $this->commerceCartCartProvider->getCart($order_type_id, $store);
      
      if (!$cart) {
        $cart = $this->commerceCartCartProvider->createCart(
          $order_type_id,
          $store,
        );
      }
    }

    return $cart;
  }

  public function cartIsEmpty() {
    $cart = $this->getCart();
    if (empty($cart)) {
      return TRUE;
    }
    return $cart->hasItems() ? FALSE : TRUE;
  }

  public function addToCart($variation) {
    // Ищем именно сохранённую позицию в корзине.
    $cart_item = $this->findCartItem($variation);

    // Если позиции нет, используем временный OrderItem.
    $order_item = $cart_item ?? $this->findOrderItem($variation);

    $current_quantity = $cart_item ? (int) $cart_item->getQuantity() : 0;

    if ($cart_item) {
      // Обновляем существующую позицию в корзине.
      $cart_item->setQuantity((string) 1);

      $this->cartManager->updateOrderItem(
            $cart_item->getOrder(),
            $cart_item,
            );

      $order_item = $cart_item;
    }
    else {
      // Новая позиция: рассчитываем цену и добавляем в корзину.
      $order_item->setQuantity((string) 1);
      $this->prepareOrderItem($order_item);

      $cart = $this->getCart($variation, $order_item);

      $this->cartManager->addOrderItem(
            $cart,
            $order_item,
            TRUE,
            );

      // Получаем сохранённую позицию после добавления.
      $order_item = $this->findCartItem($variation);
    }

    return $order_item;
  }

  /**
   * Helper function used to prepare the order item for add to cart.
   *
   * @param \Drupal\commerce_order\Entity\OrderItemInterface $order_item
   *   The order item to prepare.
   */
  protected function prepareOrderItem(OrderItemInterface $order_item) {
    // Now that the purchased entity is set, populate the title and price.
    $purchased_entity = $order_item->getPurchasedEntity();
    $order_item->setTitle($purchased_entity->getOrderItemTitle());
    if (!$order_item->isUnitPriceOverridden()) {
      $store = $this->selectStore($purchased_entity);
      $context = new Context($this->currentUser, $store);
      $resolved_price = $this->chainPriceResolver->resolve($purchased_entity, $order_item->getQuantity(), $context);
      $order_item->setUnitPrice($resolved_price);
    }
    $order_type_id = $this->orderTypeResolver->resolve($order_item);
    $store = $this->selectStore($purchased_entity);
    $cart = $this->commerceCartCartProvider->getCart($order_type_id, $store);
    if ($cart) {
      $order_item->set('order_id', $cart->id());
    }
  }

  public function findCartItem(
    PurchasableEntityInterface $variation,
  ): ?OrderItemInterface {
    $store = $this->selectStore($variation);

    // Создаём временную позицию, чтобы определить тип заказа
    // стандартным Commerce resolver.
    $probe = $this->createTemporaryOrderItem($variation);
    $order_type_id = $this->orderTypeResolver->resolve($probe);

    $cart = $this->commerceCartCartProvider->getCart($order_type_id, $store);
 
    if (!$cart) {
      return NULL;
    }

    foreach ($cart->getItems() as $item) {
      if ((string) $item->getPurchasedEntityId() === (string) $variation->id()) {
        return $item;
      }
    }

    return NULL;
  }

  /**
   *
   */
  public function findOrderItem(
    PurchasableEntityInterface $variation,
  ): OrderItemInterface {
    return $this->findCartItem($variation)
        ?? $this->createTemporaryOrderItem($variation);
  }


  /**
   *
   */
  private function createTemporaryOrderItem(
    PurchasableEntityInterface $variation,
  ): OrderItemInterface {
    $storage = $this->entityTypeManager
      ->getStorage('commerce_order_item');

    $order_item = $storage->createFromPurchasableEntity(
          $variation,
          ['quantity' => '0'],
      );

    $order_item->setTitle($variation->getOrderItemTitle());

    return $order_item;
  }
}
