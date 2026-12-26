<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_paragraphs_promoter\Kernel;

use Drupal\Core\Entity\ContentEntityInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\paragraphs\Entity\Paragraph;
use Drupal\paragraphs\Entity\ParagraphsType;
use Drupal\paragraphs_library\Entity\LibraryItem;
use Drupal\paragraphs_library\LibraryItemInterface;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\yse_paragraphs_promoter_test\Hook\YseParagraphsPromoterTestHooks;
use Symfony\Component\HttpFoundation\Request;

/**
 * Sets up a page and a paragraph type that can be added to the library.
 */
abstract class PromoterTestBase extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'filter',
    'text',
    'node',
    'menu_ui',
    'path_alias',
    'views',
    'entity_usage',
    'entity_reference_revisions',
    'paragraphs',
    'paragraphs_library',
    'yse_a_promoterhook',
    'yse_paragraphs_promoter',
    'yse_paragraphs_promoter_test',
  ];

  /**
   * The page that paragraphs are promoted from.
   */
  protected NodeInterface $page;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    foreach (['user', 'node', 'path_alias', 'paragraph', 'paragraphs_library_item'] as $type) {
      $this->installEntitySchema($type);
    }
    $this->installSchema('node', ['node_access']);
    $this->installSchema('entity_usage', ['entity_usage']);
    $this->installConfig(['system', 'node', 'filter', 'paragraphs_library', 'yse_paragraphs_promoter']);
    YseParagraphsPromoterTestHooks::$variables = [];

    ParagraphsType::create(['id' => 'text', 'label' => 'Text'])
      ->setThirdPartySetting('paragraphs_library', 'allow_library_conversion', TRUE)
      ->save();
    NodeType::create(['type' => 'page', 'name' => 'Page'])->save();
    $this->setUpCurrentUser([], [], TRUE);
    $this->page = Node::create(['type' => 'page', 'title' => 'Source page']);
    $this->page->save();
  }

  /**
   * Adds a paragraph to the library, as the button in a content form does.
   *
   * @param string|null $referer
   *   The path of the form. NULL if the browser does not send it.
   */
  protected function promote(?string $referer = NULL): LibraryItemInterface {
    $request = Request::create('/');
    $request->setSession($this->container->get('request_stack')->getSession());
    if ($referer !== NULL) {
      $request->headers->set('referer', 'https://example.com' . $referer);
    }
    $this->container->get('request_stack')->push($request);
    try {
      $item = LibraryItem::createFromParagraph(Paragraph::create(['type' => 'text']));
      $item->save();
    }
    finally {
      $this->container->get('request_stack')->pop();
    }
    return $item;
  }

  /**
   * Returns all Reusable Item nodes, as stored.
   *
   * @return \Drupal\node\NodeInterface[]
   *   The nodes, in the order they were created.
   */
  protected function getReusableItems(): array {
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $storage->resetCache();
    $nodes = $storage->loadByProperties(['type' => 'yse_reusable_item']);
    ksort($nodes);
    return array_values($nodes);
  }

  /**
   * Renders an entity as a new page would, and returns the HTML.
   */
  protected function renderEntity(ContentEntityInterface $entity): string {
    $manager = $this->container->get('entity_type.manager');
    foreach (['node', 'paragraph', 'paragraphs_library_item'] as $type) {
      $manager->getStorage($type)->resetCache();
    }
    $entity = $manager->getStorage($entity->getEntityTypeId())->load($entity->id());
    $build = $manager->getViewBuilder($entity->getEntityTypeId())->view($entity);
    return (string) $this->container->get('renderer')->renderRoot($build);
  }

  /**
   * Returns the variables a library item's paragraph was last rendered with.
   */
  protected function getVariables(LibraryItemInterface $item): array {
    $uuid = $item->get('paragraphs')->entity->uuid();
    $this->assertArrayHasKey($uuid, YseParagraphsPromoterTestHooks::$variables, 'The paragraph was rendered.');
    return YseParagraphsPromoterTestHooks::$variables[$uuid];
  }

}
