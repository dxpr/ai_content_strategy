<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryCreateCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:create command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryCreateCommand.
 */
#[AsCommand(
  name: 'acs:category:create',
  description: '[YAML] Create a new recommendation category.',
  aliases: ['acs-catc', 'acs:cat:create'],
)]
final class CategoryCreateCommand extends BaseCommand {

  use AutowireTrait;

}
