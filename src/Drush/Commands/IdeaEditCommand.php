<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\IdeaEditCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:idea:edit command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\IdeaEditCommand.
 */
#[AsCommand(
  name: 'acs:idea:edit',
  description: '[YAML] Edit a content idea text.',
  aliases: ['acs-ie', 'acs:i:edit'],
)]
final class IdeaEditCommand extends BaseCommand {

  use AutowireTrait;

}
