<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\GenerateMoreCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:generate:more command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\GenerateMoreCommand.
 */
#[AsCommand(
  name: 'acs:generate:more',
  description: '[YAML] Generate 5 more content ideas for a specific card.',
  aliases: ['acs-gm', 'acs:g:more'],
)]
final class GenerateMoreCommand extends BaseCommand {

  use AutowireTrait;

}
