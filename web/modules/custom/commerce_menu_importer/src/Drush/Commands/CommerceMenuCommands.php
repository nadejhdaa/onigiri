<?php

declare(strict_types=1);

namespace Drupal\commerce_menu_importer\Drush\Commands;

use Drupal\commerce_price\Price;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Imports a menu from CSV into Drupal Commerce.
 */
final class CommerceMenuCommands extends DrushCommands {

  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct();
  }

  public static function create(ContainerInterface $container): static {
    return new static($container->get('entity_type.manager'));
  }

  /**
     * Test that the command is discovered.
     *
     * @command commerce-menu:test
     * @aliases cmt
     * @usage drush commerce-menu:test
     */
    public function test(): void {
      $this->logger()->success('Commerce Menu Importer command is available.');
    }

  /**
   * Imports menu rows from a CSV file.
   *
   * @command commerce-menu:import
   * @aliases cmi
   * @param string $filepath
   *   Absolute path or path relative to the Drupal root.
   * @option dry-run
   *   Validate the CSV without saving entities.
   * @option update-existing
   *   Update variations found by SKU. Defaults to TRUE.
   * @usage drush commerce-menu:import /var/www/html/catalog.csv
   * @usage drush commerce-menu:import /var/www/html/catalog.csv --dry-run
   */
  public function import(string $filepath, array $options = ['dry-run' => FALSE, 'update-existing' => TRUE]): int {
    $path = $this->resolvePath($filepath);
    if (!is_readable($path)) {
      $this->logger()->error(dt('CSV file is not readable: @path', ['@path' => $path]));
      return self::EXIT_FAILURE;
    }

    $rows = $this->readCsv($path);
    if (!$rows) {
      $this->logger()->error('CSV contains no data rows or has no valid header.');
      return self::EXIT_FAILURE;
    }

    $dryRun = (bool) ($options['dry-run'] ?? FALSE);
    $updateExisting = (bool) ($options['update-existing'] ?? TRUE);
    $errors = $created = $updated = $skipped = 0;
    $seenSkus = [];

    foreach ($rows as $index => $row) {
      $line = $index + 2;
      $title = trim((string) ($row['title'] ?? ''));
      $sku = trim((string) ($row['sku'] ?? ''));
      $categoryName = trim((string) ($row['category_path'] ?? ''));
      $priceRaw = str_replace(',', '.', trim((string) ($row['price_rub'] ?? '')));
      $weightRaw = trim((string) ($row['weight_g'] ?? ''));
      $problems = [];

      if ($title === '') $problems[] = 'title is empty';
      if ($sku === '') $problems[] = 'sku is empty';
      if ($sku !== '' && isset($seenSkus[$sku])) $problems[] = 'duplicate SKU in CSV';
      if ($sku !== '') $seenSkus[$sku] = TRUE;
      if ($categoryName === '') $problems[] = 'category_path is empty';
      if ($priceRaw === '' || !is_numeric($priceRaw) || (float) $priceRaw < 0) $problems[] = 'price_rub must be a non-negative number';
      if ($weightRaw !== '' && (!ctype_digit($weightRaw))) $problems[] = 'weight_g must be a non-negative integer';

      if ($problems) {
        $this->logger()->error(dt('Line @line, SKU @sku: @problems', [
          '@line' => $line, '@sku' => $sku ?: '(empty)', '@problems' => implode('; ', $problems),
        ]));
        $errors++;
        continue;
      }

      $variationStorage = $this->entityTypeManager->getStorage('commerce_product_variation');
      $matches = $variationStorage->loadByProperties(['sku' => $sku]);
      $variation = $matches ? reset($matches) : NULL;
      if ($variation && !$updateExisting) {
        $this->logger()->notice(dt('Line @line: SKU @sku exists; skipped.', ['@line' => $line, '@sku' => $sku]));
        $skipped++;
        continue;
      }

      if ($dryRun) {
        $this->logger()->notice(dt('Line @line OK: @title [@sku] (@action)', [
          '@line' => $line, '@title' => $title, '@sku' => $sku, '@action' => $variation ? 'update' : 'create',
        ]));
        $variation ? $updated++ : $created++;
        continue;
      }

      try {
        $isNewVariation = !$variation;
        $category = $this->loadOrCreateCategory($categoryName);
        $product = $variation ? $variation->getProduct() : NULL;
        if (!$product) $product = $this->findProductByTitle($title);

        if (!$product) {
          $product = $this->entityTypeManager->getStorage('commerce_product')->create([
            'type' => 'default',
            'title' => $title,
            'status' => (int) ($row['published'] ?? 0) === 1,
            'stores' => $this->getDefaultStoreReference(),
          ]);
        }
        else {
          $product->setTitle($title);
          $product->set('status', (int) ($row['published'] ?? 0) === 1);
          if ($product->get('stores')->isEmpty()) $product->set('stores', $this->getDefaultStoreReference());
        }

        $product->set('field_category', ['target_id' => $category->id()]);
        $description = trim((string) ($row['description'] ?? ''));
        if ($description !== '') $product->set('body', ['value' => $description, 'format' => 'basic_html']);
        $product->save();

        if (!$variation) {
          $variation = $variationStorage->create(['type' => 'default', 'sku' => $sku]);
        }
        $currency = strtoupper(trim((string) ($row['currency_code'] ?? 'RUB'))) ?: 'RUB';
        $variation->set('sku', $sku);
        $variation->set('title', $title);
        $variation->set('price', new Price(number_format((float) $priceRaw, 2, '.', ''), $currency));
        $variation->set('status', (int) ($row['published'] ?? 0) === 1);
        $variation->set('product_id', $product->id());

        $this->applyAttributeValue(
          $variation,
          'attribute_diametr',
          trim((string) ($row['attribute_diametr'] ?? '')),
          'diametr',
        );

        $this->applyAttributeValue(
          $variation,
          'attribute_dough',
          trim((string) ($row['attribute_dough'] ?? '')),
          'dough',
        );

        if ($weightRaw !== '') $variation->set('field_weight', (int) $weightRaw);
        $this->applyKbju($variation, trim((string) ($row['kbju'] ?? '')));
        $this->applyImages($variation, trim((string) ($row['image_path'] ?? '')));
        $variation->save();

        // Keep the product's variations reference synchronized with Commerce API.
        if (method_exists($product, 'addVariation')) $product->addVariation($variation);
        $product->save();

        $this->logger()->success(dt('Imported @title [@sku].', ['@title' => $title, '@sku' => $sku]));
        $isNewVariation ? $created++ : $updated++;
      }
      catch (\Throwable $e) {
        $this->logger()->error(dt('Line @line, SKU @sku failed: @message', [
          '@line' => $line, '@sku' => $sku, '@message' => $e->getMessage(),
        ]));
        $errors++;
      }
    }

    $this->logger()->notice(dt('Finished. New variations: @created; updated: @updated; skipped: @skipped; errors: @errors.', [
      '@created' => $created, '@updated' => $updated, '@skipped' => $skipped, '@errors' => $errors,
    ]));
    return $errors ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

  private function resolvePath(string $filepath): string {
    if (str_starts_with($filepath, DIRECTORY_SEPARATOR)) return $filepath;
    return DRUPAL_ROOT . DIRECTORY_SEPARATOR . ltrim($filepath, DIRECTORY_SEPARATOR);
  }

  private function readCsv(string $path): array {
    $handle = fopen($path, 'rb');
    if (!$handle) return [];
    $headers = fgetcsv($handle, 0, ',');
    if (!$headers) { fclose($handle); return []; }
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
    $headers = array_map(static fn($value) => trim((string) $value), $headers);
    $rows = [];
    while (($values = fgetcsv($handle, 0, ',')) !== FALSE) {
      if (count($values) === 1 && trim((string) $values[0]) === '') continue;
      $values = array_pad($values, count($headers), '');
      $rows[] = array_combine($headers, array_slice($values, 0, count($headers)));
    }
    fclose($handle);
    return $rows;
  }

  private function loadOrCreateCategory(string $name): object {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $matches = $storage->loadByProperties(['vid' => 'category', 'name' => $name]);
    if ($matches) return reset($matches);
    $term = $storage->create(['vid' => 'category', 'name' => $name]);
    $term->save();
    return $term;
  }

  private function findProductByTitle(string $title): ?object {
    $matches = $this->entityTypeManager->getStorage('commerce_product')->loadByProperties(['type' => 'default', 'title' => $title]);
    return $matches ? reset($matches) : NULL;
  }

  private function getDefaultStoreReference(): array {
    $stores = $this->entityTypeManager->getStorage('commerce_store')->loadByProperties(['is_default' => TRUE]);
    if (!$stores) throw new \RuntimeException('No default Commerce store found.');
    $store = reset($stores);
    return [['target_id' => $store->id()]];
  }

  /** kbju format: protein=10;fat=5;carb=20;energy=180 */
  private function applyKbju(object $variation, string $raw): void {
    if ($raw === '') return;
    $values = [];
    foreach (explode(';', $raw) as $pair) {
      $parts = explode('=', $pair, 2);
      if (count($parts) !== 2) continue;
      $key = trim($parts[0]);
      $value = trim($parts[1]);
      if (in_array($key, ['protein', 'fat', 'carb', 'energy'], TRUE) && $value !== '' && is_numeric($value)) $values[$key] = (int) $value;
    }
    if ($values) $variation->set('field_kbzhu', $values);
  }

  /** Resolves Media IDs or UUIDs; separate multiple identifiers with |. */
  private function applyImages(object $variation, string $raw): void {
    if ($raw === '') return;
    $storage = $this->entityTypeManager->getStorage('media');
    $references = [];
    foreach (explode('|', $raw) as $identifier) {
      $identifier = trim($identifier);
      if ($identifier === '') continue;
      if (ctype_digit($identifier)) {
        $media = $storage->load((int) $identifier);
      }
      else {
        $matches = $storage->loadByProperties(['uuid' => $identifier]);
        $media = $matches ? reset($matches) : NULL;
      }
      if (!$media || $media->bundle() !== 'image') throw new \RuntimeException(sprintf('Media image "%s" not found (or bundle is not image).', $identifier));
      $references[] = ['target_id' => $media->id()];
    }
    if ($references) $variation->set('field_images', $references);
  }

  /**
   * Sets a product variation attribute by its value ID.
   */
  private function applyAttributeValue(
    object $variation,
    string $fieldName,
    string $raw,
    string $expectedAttribute,
  ): void {
    // Empty value means this variation does not use the attribute.
    if ($raw === '') {
      $variation->set($fieldName, NULL);
      return;
    }

    if (!ctype_digit($raw)) {
      throw new \InvalidArgumentException(sprintf(
        'Invalid value ID "%s" for field "%s".',
        $raw,
        $fieldName,
      ));
    }

    $value = $this->entityTypeManager
      ->getStorage('commerce_product_attribute_value')
      ->load((int) $raw);

    if (!$value) {
      throw new \RuntimeException(sprintf(
        'Attribute value ID %s not found for field "%s".',
        $raw,
        $fieldName,
      ));
    }

    $actualAttribute = (string) $value->get('attribute')->target_id;

    if ($actualAttribute !== $expectedAttribute) {
      throw new \RuntimeException(sprintf(
        'Attribute value ID %s belongs to "%s", expected "%s".',
        $raw,
        $actualAttribute,
        $expectedAttribute,
      ));
    }

    $variation->set($fieldName, [
      'target_id' => (int) $raw,
    ]);
  }

}
