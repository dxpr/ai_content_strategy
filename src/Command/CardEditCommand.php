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
 * Edits a recommendation card's title and/or description.
 */
#[AsCommand(
  name: 'acs:card:edit',
  description: '[YAML] Edit a recommendation card title and/or description.',
  aliases: ['acs-ce', 'acs:c:edit'],
)]
class CardEditCommand extends AcsCommandBase {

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
      ->addOption('title', NULL, InputOption::VALUE_REQUIRED, 'New card title')
      ->addOption('description', NULL, InputOption::VALUE_REQUIRED, 'New card description')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without saving')
      ->addUsages([
        'acs:card:edit content_gaps UUID --title="New Title"',
        'acs:card:edit content_gaps UUID --title="New Title" --dry-run',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');
    $title = $input->getOption('title');
    $description = $input->getOption('description');

    $has_title = $title !== NULL;
    $has_desc = $description !== NULL;
    if (!$has_title && !$has_desc) {
      return $this->noChanges();
    }

    $card = $this->storage->getCardByUuid($section, $uuid);
    if (!$card) {
      return $this->notFound('Card', $uuid, 'acs:report');
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: card would be updated.', [
        'dry_run' => TRUE,
        'card' => [
          'uuid' => $uuid,
          'title' => $has_title ? $title : ($card['title'] ?? ''),
          'description' => $has_desc ? $description : ($card['description'] ?? ''),
        ],
      ]);
    }

    try {
      if ($has_title) {
        $this->storage->updateCardFieldByUuid($section, $uuid, 'title', $title);
      }
      if ($has_desc) {
        $this->storage->updateCardFieldByUuid($section, $uuid, 'description', $description);
      }

      $updated = $this->storage->getCardByUuid($section, $uuid);

      return $this->success('Card updated.', [
        'card' => [
          'uuid' => $uuid,
          'title' => $updated['title'] ?? '',
          'description' => $updated['description'] ?? '',
        ],
      ]);
    }
    catch (\RuntimeException $e) {
      return $this->error('Failed to update card.', [$e->getMessage()]);
    }
  }

}
