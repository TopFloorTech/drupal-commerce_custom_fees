<?php

namespace Drupal\commerce_custom_fees;

use Drupal\commerce_order\Adjustment;
use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_order\OrderProcessorInterface;
use Drupal\commerce_price\Price;
use Drupal\commerce_product\Entity\ProductVariationInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Applies custom fees to orders during the order refresh process.
 */
class CustomFeesOrderProcessor implements OrderProcessorInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function process(OrderInterface $order): void {
    if ($this->hasHazardousItems($order)) {
      $this->addFee($order, $this->t('Hazardous'), new Price('30.00', 'USD'));
    }
  }

  /**
   * Adds the fee as an adjustment.
   *
   * @param \Drupal\commerce_order\Entity\OrderInterface $order
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $label
   * @param \Drupal\commerce_price\Price $price
   *
   * @return void
   */
  protected function addFee(OrderInterface $order, TranslatableMarkup $label, Price $price): void {
    $order->addAdjustment(new Adjustment([
      'type' => 'custom_fee',
      'label' => $label,
      'amount' => $price,
      'source_id' => 'commerce_custom_fees',
    ]));
  }

  /**
   * Determines if an order has hazardous items.
   *
   * @param \Drupal\commerce_order\Entity\OrderInterface $order
   *
   * @return bool
   */
  protected function hasHazardousItems(OrderInterface $order): bool {
    $hazardous = FALSE;
    $field = 'field_hazardous';

    foreach ($order->getItems() as $orderItem) {
      $variation = $orderItem->getPurchasedEntity();

      if ($variation instanceof ProductVariationInterface) {
        $product = $variation->getProduct();

        if ($product->hasField($field) && $product->get($field)->value) {
          $hazardous = TRUE;
          break;
        }
      }
    }

    return $hazardous;
  }

}
