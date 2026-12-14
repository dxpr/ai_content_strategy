<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\Core\Config\ConfigFactoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Gets current global settings.
 */
#[AsCommand(
  name: 'acs:settings:get',
  description: '[YAML] View current global settings (system prompt).',
  aliases: ['acs-sg', 'acs:s:get'],
)]
class SettingsGetCommand extends AcsCommandBase {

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
    $this->addUsages(['acs:settings:get']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $config = $this->configFactory->get('ai_content_strategy.settings');

    return $this->success('Settings retrieved.', [
      'settings' => [
        'system_prompt' => $config->get('system_prompt') ?? '',
      ],
    ]);
  }

}
