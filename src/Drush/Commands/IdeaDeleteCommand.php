<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\IdeaDeleteCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:idea:delete command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\IdeaDeleteCommand.
 */
#[AsCommand(
  name: 'acs:idea:delete',
  description: '[YAML] Delete a single content idea.',
  aliases: ['acs-id', 'acs:i:delete'],
)]
final class IdeaDeleteCommand extends BaseCommand {

  use AutowireTrait;

}
