<?php

declare(strict_types=1);

namespace Drupal\yse_paragraphs_promoter\Hook;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Hook\Order\OrderBefore;
use Drupal\node\NodeInterface;
use Drupal\paragraphs_library\LibraryItemInterface;

/**
 * Hook implementations for yse_paragraphs_promoter.
 */
class YseParagraphsPromoterHooks {

  /**
   * Implements hook_preprocess_HOOK() for paragraph templates.
   *
   * Gives paragraphs in the library the path and title of the page they were
   * promoted from. YSE Jumper uses them, so this has to run first.
   */
  #[Hook('preprocess_paragraph', order: new OrderBefore(['yse_jumper']))]
  public function preprocessParagraph(array &$variables): void {
    /** @var \Drupal\paragraphs\ParagraphInterface $paragraph */
    $paragraph = $variables['paragraph'];
    // Check the type first, because loading the parent takes longer.
    if ($paragraph->get('parent_type')->value !== 'paragraphs_library_item') {
      return;
    }
    $item = $paragraph->getParentEntity();
    if (!$item instanceof LibraryItemInterface) {
      return;
    }
    $cache = CacheableMetadata::createFromRenderArray($variables)->addCacheableDependency($item);
    $promoter = $item->get('promoter')->entity;
    if ($promoter instanceof NodeInterface) {
      $variables['promoter_path'] = $promoter->toUrl()->toString();
      $variables['promoter_title'] = $promoter->getTitle();
      $cache->addCacheableDependency($promoter);
    }
    $cache->applyTo($variables);
  }

}
