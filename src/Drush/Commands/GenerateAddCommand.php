<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\GenerateAddCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:generate:add command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\GenerateAddCommand.
 */
#[AsCommand(
  name: 'acs:generate:add',
  description: '[YAML] Add more recommendation cards to a category.',
  aliases: ['acs-ga', 'acs:g:add'],
)]
final class GenerateAddCommand extends BaseCommand {

  use AutowireTrait;

}
