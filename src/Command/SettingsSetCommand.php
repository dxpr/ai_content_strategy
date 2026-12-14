<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Updates the global system prompt.
 */
#[AsCommand(
  name: 'acs:settings:set',
  description: '[YAML] Update the global system prompt.',
  aliases: ['acs-ss', 'acs:s:set'],
)]
class SettingsSetCommand extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('system-prompt', NULL, InputOption::VALUE_REQUIRED, 'New system prompt text', '')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without saving')
      ->addUsages([
        'acs:settings:set --system-prompt="You are an expert content strategist..."',
        'acs:settings:set --system-prompt="$(cat prompt.txt)"',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $system_prompt = (string) $input->getOption('system-prompt');
    if (empty($system_prompt)) {
      return $this->noChanges();
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: settings would be updated.', [
        'dry_run' => TRUE,
        'system_prompt_length' => strlen($system_prompt),
      ]);
    }

    try {
      $config = $this->configFactory->getEditable('ai_content_strategy.settings');
      $config->set('system_prompt', $system_prompt);
      $config->save();

      return $this->success('Settings updated.', [
        'system_prompt_length' => strlen($system_prompt),
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to update settings.', [$e->getMessage()]);
    }
  }

}
