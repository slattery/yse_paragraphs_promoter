# YSE Paragraphs Promoter

## Introduction

Paragraphs Library stores paragraphs for use on many pages, but fields that
refer to content can't refer to them. This module creates a *Reusable Item* node
for each new library item. The node shows the library item, so that it can be
used in cards, sliders and other lists next to normal content.

It uses nodes because Entity Share did not support dynamic entity reference
fields when the module was written (September 2024).

The module also remembers the page that a paragraph was promoted from, and gives
its path and title to paragraph templates.

## Requirements

- Drupal 11.5 or later, with its Node and Menu UI modules
- PHP 8.3 or later
- [Paragraphs](https://www.drupal.org/project/paragraphs) 1.23 or later, with
  its Paragraphs Library module
- [Entity Usage](https://www.drupal.org/project/entity_usage), which Paragraphs
  Library needs

Optional:

- [IEF Table View Mode](https://www.drupal.org/project/ief_table_view_mode), for
  the form of Reusable Item nodes (see [Configuration](#configuration))
- YSE Jumper, which uses the path and title for share links

Sites on Drupal 10 should stay on version 2.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_paragraphs_promoter:^3.0
drush pm:install yse_paragraphs_promoter
```

Uninstalling removes the stored source page of each library item. The *Reusable
Item* content type and its nodes stay.

## Updating from version 2

1. Check that Paragraphs Library, Node and Menu UI are installed. They are now
   declared dependencies.
2. Run the database updates (`drush updatedb`), then export configuration.

The updates uninstall the YSE Paragraphs Promoter Hook submodule
(`yse_a_promoterhook`), which is now empty and will be deleted in a later
release. They also remove the *Create a ResuableItem node* setting of paragraph
types. It had no effect: every library item has always got a node.

## Configuration

1. Go to *Structure > Paragraphs types* (`/admin/structure/paragraphs_type`) and
   edit the type.
2. Select *Allow promoting to library* and save.

Editors can then choose *Promote to library* in the menu of a paragraph.

The form display of Reusable Item nodes is only set up if IEF Table View Mode
and the `body` field storage exist when this module is installed. Drupal 11.5 no
longer adds that storage by itself. Without them, choose the fields to show at
*Structure > Content types > Reusable Item > Manage form display*.

Good to know:

- Every new library item gets a published node, including items added at
  *Content > Paragraphs*.
- The library item and the node are created right away, not when the page is
  saved. They stay if the editor leaves the page without saving.
- A new title of the library item is not copied to the node.
- Deleting a library item empties and unpublishes its node, but does not delete
  it. Nodes that were already unpublished are not changed.

### Templates

Paragraphs that are stored directly in a library item get these variables:

- `promoter_path`: the path of the page the paragraph was promoted from
- `promoter_title`: the title of that page

They are only set if the page is known. It is found from the address that the
browser sends (the `Referer` header), so it is unknown for paragraphs promoted
from the form for new content, or if the browser does not send the address.

The variables are also set if the visitor may not view the page, for example
because it is unpublished. Templates that print them show its title.

`templates/node--yse-reusable-item.html.twig` shows only the paragraph, without
a title. Drupal does not use it by itself: copy it to your theme.

With the core Help module installed, see also
`/admin/help/topic/yse_paragraphs_promoter.reusable_items`.

## Maintainers

- [slattery](https://github.com/slattery)
