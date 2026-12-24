<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryListCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:list command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryListCommand.
 */
#[AsCommand(
  name: 'acs:category:list',
  description: '[YAML] List all categories with status, weight, and instruction preview.',
  aliases: ['acs-catl', 'acs:cat:list'],
)]
final class CategoryListCommand extends BaseCommand {

  use AutowireTrait;

}
