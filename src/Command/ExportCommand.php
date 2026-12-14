<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Service\RecommendationStorageService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Exports recommendations.
 */
#[AsCommand(
  name: 'acs:export',
  description: 'Export recommendations in yaml, json, or csv format. Without --file, outputs raw content (no YAML envelope) for piping. With --file, returns YAML success envelope.',
  aliases: ['acs-e'],
)]
class ExportCommand extends AcsCommandBase {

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
      ->addOption('format', NULL, InputOption::VALUE_REQUIRED, 'Output format: yaml (default), json, csv', 'yaml')
      ->addOption('category', NULL, InputOption::VALUE_REQUIRED, 'Filter by category ID', '')
      ->addOption('file', NULL, InputOption::VALUE_REQUIRED, 'Write output to file instead of stdout', '')
      ->addUsages([
        'acs:export',
        'acs:export --format=json',
        'acs:export --format=csv --file=export.csv',
        'acs:export --format=json | jq .',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $category = (string) $input->getOption('category');
    $file = (string) $input->getOption('file');

    $stored = $this->storage->getStoredData();
    if (!$stored || empty($stored['data'])) {
      return $this->error('No recommendations to export.', ['Use acs:generate to create recommendations first.']);
    }

    $recommendations = $stored['data'];

    $categories = $this->storage->loadEnabledCategories();

    // Filter by category if specified.
    if (!empty($category)) {
      $filtered = [];
      if (isset($recommendations[$category])) {
        $filtered[$category] = $recommendations[$category];
      }
      $recommendations = $filtered;
    }

    if (empty($recommendations)) {
      return $this->error('No recommendations match the specified filters.');
    }

    $format = $input->getOption('format') ?: 'yaml';
    $output = match ($format) {
      'json' => $this->exportJson($recommendations, $categories, $stored),
      'csv' => $this->exportCsv($recommendations, $categories),
      default => $this->exportYaml($recommendations, $categories, $stored),
    };

    if (!empty($file)) {
      $dir = dirname($file);
      if (!is_dir($dir) || !is_writable($dir)) {
        return $this->error(
          sprintf('Cannot write to "%s".', $file),
          ['Directory does not exist or is not writable.']
        );
      }
      $result = file_put_contents($file, $output);
      if ($result === FALSE) {
        return $this->error(
          sprintf('Failed to write to "%s".', $file)
        );
      }
      return $this->success(sprintf('Exported to %s.', $file), [
        'format' => $format,
        'file' => $file,
      ]);
    }

    return $output;
  }

  /**
   * Exports as YAML.
   */
  protected function exportYaml(array $recommendations, array $categories, array $stored): string {
    $data = $this->buildExportData($recommendations, $categories, $stored);
    return $this->yaml($data, 6);
  }

  /**
   * Exports as JSON.
   */
  protected function exportJson(array $recommendations, array $categories, array $stored): string {
    $data = $this->buildExportData($recommendations, $categories, $stored);
    return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
  }

  /**
   * Exports as CSV.
   */
  protected function exportCsv(array $recommendations, array $categories): string {
    $rows = [];
    $rows[] = implode(',', ['Category', 'Title', 'Description', 'Priority', 'Idea', 'Implemented', 'Link']);

    foreach ($recommendations as $cat_id => $cards) {
      $cat_label = isset($categories[$cat_id]) ? $categories[$cat_id]->label() : $cat_id;

      foreach ($cards as $card) {
        $title = $card['title'] ?? '';
        $description = $card['description'] ?? '';
        $priority = $card['priority'] ?? 'medium';

        if (empty($card['content_ideas'])) {
          $rows[] = $this->csvRow([$cat_label, $title, $description, $priority, '', '', '']);
          continue;
        }

        foreach ($card['content_ideas'] as $idea) {
          $idea_text = is_string($idea) ? $idea : ($idea['text'] ?? '');
          $implemented = is_array($idea) && !empty($idea['implemented']) ? 'Yes' : 'No';
          $link = is_array($idea) ? ($idea['link'] ?? '') : '';
          $rows[] = $this->csvRow([$cat_label, $title, $description, $priority, $idea_text, $implemented, $link]);
        }
      }
    }

    return implode("\n", $rows);
  }

  /**
   * Builds export data structure.
   */
  protected function buildExportData(array $recommendations, array $categories, array $stored): array {
    $data = [
      'generated_at' => isset($stored['timestamp']) ? date('c', $stored['timestamp']) : NULL,
      'pages_analyzed' => $stored['pages_analyzed'] ?? NULL,
      'categories' => [],
    ];

    foreach ($recommendations as $cat_id => $cards) {
      $cat_label = isset($categories[$cat_id]) ? $categories[$cat_id]->label() : $cat_id;
      $data['categories'][$cat_id] = [
        'label' => $cat_label,
        'cards' => $cards,
      ];
    }

    return $data;
  }

  /**
   * Formats a CSV row with proper escaping.
   */
  protected function csvRow(array $fields): string {
    return implode(',', array_map(function ($field) {
      $field = (string) $field;
      // Replace embedded newlines to prevent CSV row breaks (RFC 4180).
      $field = str_replace(["\r\n", "\r", "\n"], ' ', $field);
      $field = str_replace('"', '""', $field);
      return '"' . $field . '"';
    }, $fields));
  }

}
