# Views Term Count

Count nodes for taxonomy term in views with sorting and multilingual support.

## Features

- Adds a "Node count" field to taxonomy term views
- Sortable by node count
- Full multilingual support - counts nodes in the current language context
- Automatically detects all taxonomy reference fields on nodes
- Works with Drupal 11

## Installation

1. Copy this module to your Drupal `modules/custom` directory
2. Enable the module: `drush en views_term_count`

## Usage

1. Create or edit a View that displays taxonomy terms
2. Add the "Node count" field to your view
3. Optionally enable sorting on the field
4. Save and configure as needed

The field will automatically count all published nodes that reference each taxonomy term, respecting the current language context for multilingual sites.

## Requirements

- Drupal 11
- Views module (core)
- Taxonomy module (core)
