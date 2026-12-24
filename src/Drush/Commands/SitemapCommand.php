<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\SitemapCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:sitemap command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\SitemapCommand.
 */
#[AsCommand(
  name: 'acs:sitemap',
  description: '[YAML] Site structure: sitemap URLs with content type statistics.',
  aliases: ['acs-s'],
)]
final class SitemapCommand extends BaseCommand {

  use AutowireTrait;

}
