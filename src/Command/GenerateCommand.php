<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Generates recommendations for all or one category.
 */
#[AsCommand(
  name: 'acs:generate',
  description: '[YAML] Generate AI content strategy recommendations. Requires -l for base URL. WARNING: without --category, this replaces ALL existing recommendations.',
  aliases: ['acs-g'],
)]
class GenerateCommand extends GenerationCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('category', NULL, InputOption::VALUE_REQUIRED, 'Generate only for this category ID', '')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview what would be generated without saving')
      ->setHelp(self::BASE_URL_HELP)
      ->addUsages([
        'acs:generate',
        'acs:generate --category=content_gaps',
        'acs:generate --dry-run',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $category = (string) $input->getOption('category');
    $dry_run = (bool) $input->getOption('dry-run');

    // If a specific category is requested, regenerate that category.
    if (!empty($category)) {
      return $this->regenerateCategory($category, $dry_run);
    }

    // Dry-run: preview what would happen without calling the AI API.
    if ($dry_run) {
      $stored = $this->storage->getStoredData();
      $has_existing = $stored && !empty($stored['data']);

      $categories = $this->storage->loadEnabledCategories();

      $data = [
        'dry_run' => TRUE,
        'enabled_categories' => array_keys($categories),
        'category_count' => count($categories),
      ];
      if ($has_existing) {
        $data['warning'] = 'Existing recommendations will be replaced.';
      }
      return $this->success('Dry run: would generate recommendations for all enabled categories.', $data);
    }

    try {
      // Get sitemap data for metadata.
      $sitemap_urls = $this->contentAnalyzer->getSitemapUrls();
      $pages_count = count($sitemap_urls['urls'] ?? []);

      // Generate recommendations (calls AI API).
      $recommendations = $this->strategyGenerator->generateRecommendations();

      // Ensure all items and ideas have UUIDs.
      $recommendations = $this->storage->ensureUuids($recommendations);
      $recommendations = $this->storage->ensureIdeaUuids($recommendations);

      // Store results.
      $timestamp = $this->storage->saveRecommendations(
        $recommendations,
        $pages_count,
      );

      // Count results.
      $total_cards = 0;
      foreach ($recommendations as $cards) {
        if (is_array($cards)) {
          $total_cards += count($cards);
        }
      }

      return $this->success('Recommendations generated.', [
        'generated_at' => date('c', $timestamp),
        'pages_analyzed' => $pages_count,
        'total_cards' => $total_cards,
        'categories' => array_keys($recommendations),
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Generation failed.', [$e->getMessage()]);
    }
  }

}
