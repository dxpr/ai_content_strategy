<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Edits an idea's text.
 */
#[AsCommand(
  name: 'acs:idea:edit',
  description: '[YAML] Edit a content idea text.',
  aliases: ['acs-ie', 'acs:i:edit'],
)]
class IdeaEditCommand extends IdeaCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addIdeaArguments()
      ->addOption('text', NULL, InputOption::VALUE_REQUIRED, 'New idea text', '')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without saving')
      ->addUsages([
        'acs:idea:edit content_gaps CARD-UUID IDEA-UUID --text="New idea"',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');
    $idea_uuid = (string) $input->getArgument('idea_uuid');
    $text = $input->getOption('text');

    if (empty($text)) {
      return $this->noChanges();
    }

    $resolved = $this->resolveIdea($section, $uuid, $idea_uuid);
    if (is_string($resolved)) {
      return $resolved;
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: idea would be updated.', [
        'dry_run' => TRUE,
        'idea' => ['uuid' => $idea_uuid, 'text' => $text],
      ]);
    }

    try {
      $this->storage->updateIdeaFieldByUuid($section, $uuid, $idea_uuid, 'text', $text);
      return $this->success('Idea updated.', [
        'idea' => [
          'uuid' => $idea_uuid,
          'text' => $text,
        ],
      ]);
    }
    catch (\RuntimeException $e) {
      return $this->error('Failed to update idea.', [$e->getMessage()]);
    }
  }

}
