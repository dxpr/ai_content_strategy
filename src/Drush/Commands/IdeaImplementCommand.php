<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\IdeaImplementCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:idea:implement command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\IdeaImplementCommand.
 */
#[AsCommand(
  name: 'acs:idea:implement',
  description: '[YAML] Mark idea as implemented, optionally with a URL.',
  aliases: ['acs-ii', 'acs:i:implement'],
)]
final class IdeaImplementCommand extends BaseCommand {

  use AutowireTrait;

}
