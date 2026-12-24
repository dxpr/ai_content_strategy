<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\SetupAiCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:setup-ai command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\SetupAiCommand.
 */
#[AsCommand(
  name: 'acs:setup-ai',
  description: '[YAML] Installs AI Content Strategy skill files so coding assistants can discover acs:* commands.',
  aliases: ['acs-sa'],
)]
final class SetupAiCommand extends BaseCommand {

  use AutowireTrait;

}
