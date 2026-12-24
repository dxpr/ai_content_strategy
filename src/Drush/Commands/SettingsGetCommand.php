<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\SettingsGetCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:settings:get command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\SettingsGetCommand.
 */
#[AsCommand(
  name: 'acs:settings:get',
  description: '[YAML] View current global settings (system prompt).',
  aliases: ['acs-sg', 'acs:s:get'],
)]
final class SettingsGetCommand extends BaseCommand {

  use AutowireTrait;

}
