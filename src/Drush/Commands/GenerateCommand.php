<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\GenerateCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:generate command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\GenerateCommand.
 */
#[AsCommand(
  name: 'acs:generate',
  description: '[YAML] Generate AI content strategy recommendations. Requires -l for base URL. WARNING: without --category, this replaces ALL existing recommendations.',
  aliases: ['acs-g'],
)]
final class GenerateCommand extends BaseCommand {

  use AutowireTrait;

}
