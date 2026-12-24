<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Gets a single recommendation card.
 */
#[AsCommand(
  name: 'acs:report:card',
  description: '[YAML] View a single recommendation card with all its ideas.',
  aliases: ['acs-rc', 'acs:r:card'],
)]
class ReportCardCommand extends ReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('section', InputArgument::REQUIRED, 'Category machine name')
      ->addArgument('uuid', InputArgument::REQUIRED, 'Card UUID')
      ->addUsages(['acs:report:card content_gaps UUID']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $uuid = (string) $input->getArgument('uuid');
    $card = $this->storage->getCardByUuid((string) $input->getArgument('section'), $uuid);
    if (!$card) {
      return $this->notFound('Card', $uuid, 'acs:report');
    }

    return $this->success('Card found.', ['card' => $this->formatCard($card)]);
  }

}
