<?php

/**
 * @file
 * Post update functions for the YSE Paragraphs Promoter module.
 */

use Drupal\paragraphs\Entity\ParagraphsType;

/**
 * Remove the "Create a ReusableItem node" setting, which had no effect.
 */
function yse_paragraphs_promoter_post_update_remove_node_setting(): void {
  foreach (ParagraphsType::loadMultiple() as $type) {
    if ($type->getThirdPartySetting('paragraphs_library', 'create_reusableitem_node') !== NULL) {
      $type->unsetThirdPartySetting('paragraphs_library', 'create_reusableitem_node')->save();
    }
  }
}
