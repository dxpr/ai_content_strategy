<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Service\RecommendationStorageService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Deletes a recommendation card.
 */
#[AsCommand(
  name: 'acs:card:delete',
  description: '[YAML] Delete a recommendation card.',
  aliases: ['acs-cd', 'acs:c:delete'],
)]
class CardDeleteCommand extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'ai_content_strategy.recommendation_storage')]
    protected readonly RecommendationStorageService $storage,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('section', InputArgument::REQUIRED, 'Category machine name')
      ->addArgument('uuid', InputArgument::REQUIRED, 'Card UUID')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without deleting')
      ->addUsages([
        'acs:card:delete content_gaps UUID',
        'acs:card:delete content_gaps UUID --dry-run',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');

    $card = $this->storage->getCardByUuid($section, $uuid);
    if (!$card) {
      return $this->notFound('Card', $uuid, 'acs:report');
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: card would be deleted.', [
        'dry_run' => TRUE,
        'card' => [
          'uuid' => $uuid,
          'title' => $card['title'] ?? '',
        ],
      ]);
    }

    try {
      $this->storage->deleteCardByUuid($section, $uuid);
      return $this->success('Card deleted.', [
        'deleted' => [
          'uuid' => $uuid,
          'title' => $card['title'] ?? '',
        ],
      ]);
    }
    catch (\RuntimeException $e) {
      return $this->error('Failed to delete card.', [$e->getMessage()]);
    }
  }

}
