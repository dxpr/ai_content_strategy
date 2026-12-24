<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CardEditCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:card:edit command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CardEditCommand.
 */
#[AsCommand(
  name: 'acs:card:edit',
  description: '[YAML] Edit a recommendation card title and/or description.',
  aliases: ['acs-ce', 'acs:c:edit'],
)]
final class CardEditCommand extends BaseCommand {

  use AutowireTrait;

}
