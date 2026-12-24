<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\ExportCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:export command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\ExportCommand.
 */
#[AsCommand(
  name: 'acs:export',
  description: 'Export recommendations in yaml, json, or csv format. Without --file, outputs raw content (no YAML envelope) for piping. With --file, returns YAML success envelope.',
  aliases: ['acs-e'],
)]
final class ExportCommand extends BaseCommand {

  use AutowireTrait;

}
