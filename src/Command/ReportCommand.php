<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Gets the full AI content strategy report.
 */
#[AsCommand(
  name: 'acs:report',
  description: '[YAML] Full recommendation report, optionally filtered by category or priority.',
  aliases: ['acs-r'],
)]
class ReportCommand extends ReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('category', NULL, InputOption::VALUE_REQUIRED, 'Filter by category ID', '')
      ->addOption('priority', NULL, InputOption::VALUE_REQUIRED, 'Filter by priority (high, medium, low)', '')
      ->addUsages([
        'acs:report',
        'acs:report --category=content_gaps',
        'acs:report --priority=high',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $category_filter = (string) $input->getOption('category');
    $priority_filter = (string) $input->getOption('priority');

    $stored = $this->storage->getStoredData();
    if (!$stored || empty($stored['data'])) {
      return $this->error('No report generated yet.', ['Use acs:generate to create recommendations.']);
    }

    $recommendations = $stored['data'];

    $categories = $this->storage->loadEnabledCategories();

    $result = [];
    foreach ($categories as $category) {
      $cat_id = $category->id();

      // Filter by category if specified.
      if (!empty($category_filter) && $cat_id !== $category_filter) {
        continue;
      }

      $cards = $recommendations[$cat_id] ?? [];

      // Filter by priority if specified.
      if (!empty($priority_filter)) {
        $cards = array_values(array_filter($cards, fn($card) => ($card['priority'] ?? '') === $priority_filter));
      }

      if (!empty($cards)) {
        $result[$cat_id] = [
          'label' => $category->label(),
          'cards' => $this->formatCards($cards),
        ];
      }
    }

    if (empty($result)) {
      return $this->error('No recommendations match the specified filters.');
    }

    $extra = [
      'generated_at' => $stored['timestamp'] ? date('c', $stored['timestamp']) : NULL,
      'pages_analyzed' => $stored['pages_analyzed'] ?? NULL,
      'categories' => $result,
    ];

    if (($stored['pages_analyzed'] ?? 0) < 5) {
      $extra['warning'] = 'Analysis based on fewer than 5 pages, so results may be limited.';
    }

    return $this->success('Report retrieved.', $extra);
  }

}
