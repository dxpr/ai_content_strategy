<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\SettingsSetCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:settings:set command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\SettingsSetCommand.
 */
#[AsCommand(
  name: 'acs:settings:set',
  description: '[YAML] Update the global system prompt.',
  aliases: ['acs-ss', 'acs:s:set'],
)]
final class SettingsSetCommand extends BaseCommand {

  use AutowireTrait;

}
