<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Gets sitemap URLs with content statistics.
 */
#[AsCommand(
  name: 'acs:sitemap',
  description: '[YAML] Site structure: sitemap URLs with content type statistics.',
  aliases: ['acs-s'],
)]
class SitemapCommand extends ReportCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->setHelp(self::BASE_URL_HELP);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $sitemap_data = $this->contentAnalyzer->getSitemapUrls();

    if (!empty($sitemap_data['error'])) {
      return $this->error('Failed to retrieve sitemap.', [(string) $sitemap_data['error']]);
    }

    $urls = $sitemap_data['urls'] ?? [];

    // Get content type statistics.
    $stats = [];
    try {
      $node_storage = $this->entityTypeManager->getStorage('node');
      $type_storage = $this->entityTypeManager->getStorage('node_type');
      $types = $type_storage->loadMultiple();

      foreach ($types as $type) {
        $count = $node_storage->getQuery()
          ->condition('type', $type->id())
          ->condition('status', 1)
          ->accessCheck(FALSE)
          ->count()
          ->execute();
        if ($count > 0) {
          $stats[$type->id()] = [
            'label' => $type->label(),
            'count' => (int) $count,
          ];
        }
      }
    }
    catch (\Exception $e) {
      // Stats are best-effort.
    }

    $extra = [
      'total_urls' => count($urls),
      'total_nodes' => array_sum(array_column($stats, 'count')),
      'content_types' => $stats,
      'urls' => $urls,
    ];

    if (count($urls) < 5) {
      $extra['warning'] = 'Sitemap has fewer than 5 URLs, so analysis may be limited.';
    }

    return $this->success('Sitemap retrieved.', $extra);
  }

}
