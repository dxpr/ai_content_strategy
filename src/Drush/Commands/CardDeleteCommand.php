<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CardDeleteCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:card:delete command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CardDeleteCommand.
 */
#[AsCommand(
  name: 'acs:card:delete',
  description: '[YAML] Delete a recommendation card.',
  aliases: ['acs-cd', 'acs:c:delete'],
)]
final class CardDeleteCommand extends BaseCommand {

  use AutowireTrait;

}
