<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use Drupal\paragraphs\Entity\ParagraphsType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the post update functions.
 */
#[Group('yse_paragraphs_promoter')]
#[RunTestsInSeparateProcesses]
class UpdateTest extends PromoterTestBase {

  /**
   * Tests that only the setting without effect is removed.
   */
  public function testSettingIsRemoved(): void {
    // The setting no longer has a schema, so write it to storage directly.
    $storage = $this->container->get('config.storage');
    $values = $storage->read('paragraphs.paragraphs_type.text');
    $values['third_party_settings']['paragraphs_library']['create_reusableitem_node'] = TRUE;
    $storage->write('paragraphs.paragraphs_type.text', $values);
    $this->container->get('config.factory')->reset();
    $this->container->get('entity_type.manager')->getStorage('paragraphs_type')->resetCache();

    $this->container->get('module_handler')->loadInclude('yse_paragraphs_promoter', 'post_update.php');
    yse_paragraphs_promoter_post_update_remove_node_setting();
    $this->assertSame(
      ['allow_library_conversion' => TRUE],
      ParagraphsType::load('text')->getThirdPartySettings('paragraphs_library'),
    );
  }

  /**
   * Tests that the empty submodule is uninstalled, and nothing else.
   */
  public function testSubmoduleIsUninstalled(): void {
    $this->installSchema('user', ['users_data']);
    $this->enableModules(['yse_a_promoterhook']);
    \Drupal::moduleHandler()->loadInclude('yse_paragraphs_promoter', 'post_update.php');
    yse_paragraphs_promoter_post_update_uninstall_submodule();
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_a_promoterhook'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('yse_paragraphs_promoter'));

    // A site without the submodule can run the update too.
    yse_paragraphs_promoter_post_update_uninstall_submodule();
  }

}
