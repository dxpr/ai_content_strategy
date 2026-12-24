<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryResetCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:reset command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryResetCommand.
 */
#[AsCommand(
  name: 'acs:category:reset',
  description: '[YAML] Restore missing built-in categories.',
  aliases: ['acs-catr', 'acs:cat:reset'],
)]
final class CategoryResetCommand extends BaseCommand {

  use AutowireTrait;

}
