<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Drush\Commands;

use Drupal\ai_content_strategy\Command\CategoryGetCommand as BaseCommand;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Makes the acs:category:get command available to Drush 13.
 *
 * Drush 13 does not load commands from src/Command; the command itself lives
 * in \Drupal\ai_content_strategy\Command\CategoryGetCommand.
 */
#[AsCommand(
  name: 'acs:category:get',
  description: '[YAML] Full detail for a single category.',
  aliases: ['acs-catg', 'acs:cat:get'],
)]
final class CategoryGetCommand extends BaseCommand {

  use AutowireTrait;

}
