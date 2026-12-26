<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use Drupal\field\Entity\FieldStorageConfig;
use Drupal\paragraphs\ParagraphInterface;
use Drupal\paragraphs_library\Entity\LibraryItem;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the nodes that are created for library items.
 */
#[Group('yse_paragraphs_promoter')]
#[RunTestsInSeparateProcesses]
class ReusableItemTest extends PromoterTestBase {

  /**
   * Tests that each new library item gets a published node that shows it.
   */
  public function testCreate(): void {
    $item = $this->promote();
    $nodes = $this->getReusableItems();
    $this->assertCount(1, $nodes);
    $this->assertSame($item->label(), $nodes[0]->label());
    $this->assertTrue($nodes[0]->isPublished());

    $paragraph = $nodes[0]->get('field_reusable_paragraph')->entity;
    $this->assertInstanceOf(ParagraphInterface::class, $paragraph);
    $this->assertSame('from_library', $paragraph->bundle());
    $this->assertSame($item->id(), $paragraph->get('field_reusable_paragraph')->target_id);

    $messages = $this->container->get('messenger')->all();
    $this->assertStringContainsString('a new node has been created', (string) $messages['status'][0]);
  }

  /**
   * Tests that saving a library item again does not create another node.
   */
  public function testUpdate(): void {
    $item = $this->promote();
    $item->set('label', 'New label')->save();
    $nodes = $this->getReusableItems();
    $this->assertCount(1, $nodes);
    $this->assertNotSame('New label', $nodes[0]->label());
  }

  /**
   * Tests that deleting a library item unpublishes and empties only its node.
   */
  public function testDelete(): void {
    $item = $this->promote();
    $this->promote();
    $this->container->get('messenger')->deleteAll();
    $item->delete();

    $nodes = $this->getReusableItems();
    $this->assertCount(2, $nodes);
    $this->assertFalse($nodes[0]->isPublished());
    $this->assertTrue($nodes[0]->get('field_reusable_paragraph')->isEmpty());
    $this->assertTrue($nodes[1]->isPublished());
    $this->assertFalse($nodes[1]->get('field_reusable_paragraph')->isEmpty());

    $messages = $this->container->get('messenger')->all();
    $this->assertStringContainsString('(' . $nodes[0]->id() . ') has been unpublished', (string) $messages['status'][0]);
  }

  /**
   * Tests that a library item without a paragraph also gets a node.
   */
  public function testEmptyLibraryItem(): void {
    LibraryItem::create(['label' => 'Empty'])->save();
    $this->assertSame('Empty', $this->getReusableItems()[0]->label());
  }

  /**
   * Tests that the node shows the paragraph, also without a body field.
   */
  public function testDisplay(): void {
    $this->assertNull(FieldStorageConfig::loadByName('node', 'body'));
    $item = $this->promote();
    $this->renderEntity($this->getReusableItems()[0]);
    $this->getVariables($item);
  }

}
