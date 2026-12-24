<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryUpdateCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:update command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryUpdateCommand.
 */
#[AsCommand(
  name: 'acs:category:update',
  description: '[YAML] Update an existing category.',
  aliases: ['acs-catu', 'acs:cat:update'],
)]
final class CategoryUpdateCommand extends BaseCommand {

  use AutowireTrait;

}
