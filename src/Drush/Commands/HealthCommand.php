<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\HealthCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:health command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\HealthCommand.
 */
#[AsCommand(
  name: 'acs:health',
  description: '[YAML] Check AI provider configuration. Returns success/error with provider details.',
  aliases: ['acs-h'],
)]
final class HealthCommand extends BaseCommand {

  use AutowireTrait;

}
