<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Gets report status overview.
 */
#[AsCommand(
  name: 'acs:report:status',
  description: '[YAML] Last-run timestamp, pages analyzed, active category count.',
  aliases: ['acs-rs', 'acs:r:status'],
)]
class ReportStatusCommand extends ReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addUsages(['acs:report:status']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $stored = $this->storage->getStoredData();

    $category_storage = $this->entityTypeManager->getStorage('recommendation_category');
    $active_count = $category_storage->getQuery()
      ->condition('status', TRUE)
      ->accessCheck(FALSE)
      ->count()
      ->execute();

    $total_cards = 0;
    if ($stored && !empty($stored['data'])) {
      foreach ($stored['data'] as $cards) {
        if (is_array($cards)) {
          $total_cards += count($cards);
        }
      }
    }

    $timestamp = $stored['timestamp'] ?? NULL;

    return $this->success('Status retrieved.', [
      'generated_at' => $timestamp ? date('c', (int) $timestamp) : NULL,
      'pages_analyzed' => $stored['pages_analyzed'] ?? NULL,
      'active_categories' => (int) $active_count,
      'total_cards' => $total_cards,
      'has_report' => !empty($stored['data']),
    ]);
  }

}
