<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\ReportCardCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:report:card command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\ReportCardCommand.
 */
#[AsCommand(
  name: 'acs:report:card',
  description: '[YAML] View a single recommendation card with all its ideas.',
  aliases: ['acs-rc', 'acs:r:card'],
)]
final class ReportCardCommand extends BaseCommand {

  use AutowireTrait;

}
