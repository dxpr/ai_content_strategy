<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryDeleteCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:delete command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryDeleteCommand.
 */
#[AsCommand(
  name: 'acs:category:delete',
  description: '[YAML] Delete a category.',
  aliases: ['acs-catd', 'acs:cat:delete'],
)]
final class CategoryDeleteCommand extends BaseCommand {

  use AutowireTrait;

}
