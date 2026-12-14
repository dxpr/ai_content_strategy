<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Adds more recommendation cards to a category.
 */
#[AsCommand(
  name: 'acs:generate:add',
  description: '[YAML] Add more recommendation cards to a category.',
  aliases: ['acs-ga', 'acs:g:add'],
)]
class GenerateAddCommand extends GenerationCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('section', InputArgument::REQUIRED, 'Category machine name')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without saving')
      ->setHelp(self::BASE_URL_HELP)
      ->addUsages(['acs:generate:add authority_topics']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    return $this->generateForCategory((string) $input->getArgument('section'), (bool) $input->getOption('dry-run'));
  }

}
