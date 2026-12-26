<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\NodeType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_paragraphs_promoter')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests installing, uninstalling and installing again.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    foreach ([1, 2] as $attempt) {
      $this->container->get('module_installer')->install(['yse_paragraphs_promoter']);
      $this->assertTrue(\Drupal::moduleHandler()->moduleExists('yse_paragraphs_promoter'), "Attempt $attempt");
      $this->assertTrue($this->hasPromoterColumn());
      $this->assertArrayNotHasKey('paragraphs_library_item', \Drupal::entityDefinitionUpdateManager()->getChangeList());

      \Drupal::service('module_installer')->uninstall(['yse_paragraphs_promoter']);
      $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_paragraphs_promoter'));
      $this->assertFalse($this->hasPromoterColumn());
      $this->assertNotNull(NodeType::load('yse_reusable_item'), 'The content type stays.');
    }
  }

  /**
   * Checks whether the database can store the page an item was promoted from.
   */
  protected function hasPromoterColumn(): bool {
    return \Drupal::database()->schema()->fieldExists('paragraphs_library_item_field_data', 'promoter');
  }

}
