<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the variables for paragraph templates.
 */
#[Group('yse_paragraphs_promoter')]
#[RunTestsInSeparateProcesses]
class TemplateVariablesTest extends PromoterTestBase {

  /**
   * Tests that the paragraph gets the path and title of the source page.
   */
  public function testPromoter(): void {
    $item = $this->promote('/node/' . $this->page->id() . '/edit');
    $this->renderEntity($item);
    $variables = $this->getVariables($item);
    $this->assertSame($this->page->toUrl()->toString(), $variables['promoter_path']);
    $this->assertSame('Source page', $variables['promoter_title']);
    $this->assertContains('node:' . $this->page->id(), $variables['#cache']['tags']);
    $this->assertContains('paragraphs_library_item:' . $item->id(), $variables['#cache']['tags']);
  }

  /**
   * Tests that visitors also get them while the source page is unpublished.
   */
  public function testUnpublishedPage(): void {
    $item = $this->promote('/node/' . $this->page->id() . '/edit');
    $this->page->setUnpublished()->save();
    $this->setUpCurrentUser([], ['access content']);
    $this->renderEntity($item);
    $this->assertSame('Source page', $this->getVariables($item)['promoter_title']);
  }

  /**
   * Tests library items without a source page, or whose page was deleted.
   */
  public function testNoPromoter(): void {
    $deleted = $this->promote('/node/' . $this->page->id() . '/edit');
    $this->page->delete();
    foreach ([$this->promote(), $deleted] as $item) {
      $this->renderEntity($item);
      $variables = $this->getVariables($item);
      $this->assertArrayNotHasKey('promoter_path', $variables);
      $this->assertArrayNotHasKey('promoter_title', $variables);
    }
  }

  /**
   * Tests that YSE Jumper can use the variables for its share links.
   */
  public function testBeforeYseJumper(): void {
    if (!$this->container->get('extension.list.module')->exists('yse_jumper')) {
      $this->markTestSkipped('YSE Jumper is not available.');
    }
    $this->enableModules(['yse_jumper']);
    $item = $this->promote('/node/' . $this->page->id() . '/edit');
    $this->renderEntity($item);
    $variables = $this->getVariables($item);
    $this->assertSame($this->page->toUrl()->toString() . '#' . $variables['dom_id'], $variables['share_path']);
    $this->assertSame('Source page', $variables['share_title']);
  }

}
