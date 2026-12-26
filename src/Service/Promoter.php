<?php

declare(strict_types=1);

namespace Drupal\yse_paragraphs_promoter\Service;

/**
 * Finds the page that a library item is promoted from.
 */
class Promoter {

  /**
   * Default value callback for the promoter field of library items.
   *
   * The button that adds a paragraph to the library is in a content form, so
   * the address the browser came from is the address of that form.
   *
   * @return string|null
   *   The ID of the node, or NULL if the address does not belong to one.
   */
  public static function getPromoterNid(): ?string {
    $path = parse_url((string) \Drupal::request()->headers->get('referer'), PHP_URL_PATH);
    if (!$path) {
      return NULL;
    }
    $url = \Drupal::pathValidator()->getUrlIfValidWithoutAccessCheck($path);
    return $url && $url->isRouted() ? $url->getRouteParameters()['node'] ?? NULL : NULL;
  }

}
