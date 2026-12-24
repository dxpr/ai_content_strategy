<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\ReportStatusCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:report:status command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\ReportStatusCommand.
 */
#[AsCommand(
  name: 'acs:report:status',
  description: '[YAML] Last-run timestamp, pages analyzed, active category count.',
  aliases: ['acs-rs', 'acs:r:status'],
)]
final class ReportStatusCommand extends BaseCommand {

  use AutowireTrait;

}
