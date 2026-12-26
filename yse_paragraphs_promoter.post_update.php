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

/**
 * Uninstall the YSE Paragraphs Promoter Hook submodule, which is now empty.
 */
function yse_paragraphs_promoter_post_update_uninstall_submodule(): void {
  // Don't uninstall dependents: the module list may be cached from before the
  // update, when this module still depended on the submodule.
  if (\Drupal::moduleHandler()->moduleExists('yse_a_promoterhook')) {
    \Drupal::service('module_installer')->uninstall(['yse_a_promoterhook'], FALSE);
  }
}
