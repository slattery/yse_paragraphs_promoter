<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use Drupal\paragraphs_library\LibraryItemInterface;
use Drupal\path_alias\Entity\PathAlias;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\TestWith;

/**
 * Tests the field that stores the page a library item was promoted from.
 */
#[Group('yse_paragraphs_promoter')]
#[RunTestsInSeparateProcesses]
class PromoterFieldTest extends PromoterTestBase {

  /**
   * Tests that the page is found from the address of its form.
   */
  public function testPromotedFromPage(): void {
    PathAlias::create(['path' => '/node/' . $this->page->id(), 'alias' => '/about/team'])->save();
    foreach (['/node/' . $this->page->id() . '/edit?destination=/admin', '/about/team'] as $path) {
      $item = $this->promote($path);
      $stored = $this->container->get('entity_type.manager')->getStorage('paragraphs_library_item')->loadUnchanged($item->id());
      $this->assertInstanceOf(LibraryItemInterface::class, $stored);
      $this->assertSame($this->page->id(), $stored->get('promoter')->target_id, $path);
    }
  }

  /**
   * Tests that the field is empty if the browser does not send the address.
   */
  public function testNoAddress(): void {
    $this->assertTrue($this->promote()->get('promoter')->isEmpty());
  }

  /**
   * Tests that other addresses leave the field empty.
   */
  #[TestWith(['/node/add/page'])]
  #[TestWith(['/admin/content/paragraphs/add/default'])]
  #[TestWith(['/no/such/page'])]
  #[TestWith(['//double/slash'])]
  #[TestWith(['/'])]
  public function testOtherAddress(string $path): void {
    $this->assertTrue($this->promote($path)->get('promoter')->isEmpty());
  }

}
