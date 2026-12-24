<?php

namespace Drupal\ai_content_strategy\Hook;

use Drupal\Component\Utility\DeprecationHelper;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\State\StateInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for ai_content_strategy.
 */
class AiContentStrategyHooks {
  use StringTranslationTrait;

  public function __construct(
    #[Autowire(service: 'state')]
    protected readonly StateInterface $state,
    #[Autowire(service: 'date.formatter')]
    protected readonly DateFormatterInterface $dateFormatter,
    #[Autowire(service: 'current_user')]
    protected readonly AccountInterface $currentUser,
    #[Autowire(service: 'extension.list.module')]
    protected readonly ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme() {
    return [
      'ai_content_strategy_recommendations' => [
        'variables' => [
          'categories' => [],
          'button_text' => [],
          'last_run' => NULL,
          'ai_configured' => TRUE,
        ],
      ],
      'ai_content_strategy_recommendations_items' => [
        'variables' => [
          'items' => [],
          'section' => NULL,
          'button_text' => [],
        ],
      ],
      'ai_content_strategy_icon' => [
        'variables' => [
          'name' => NULL,
          'class' => NULL,
          'size' => NULL,
        ],
        'template' => 'components/icon',
      ],
      'ai_content_strategy_link_display' => [
        'variables' => [
          'link' => NULL,
          'section' => NULL,
          'uuid' => NULL,
          'idea_uuid' => NULL,
        ],
        'template' => 'components/link-display',
      ],
      'ai_content_strategy_link_add_button' => [
        'variables' => [
          'section' => NULL,
          'uuid' => NULL,
          'idea_uuid' => NULL,
        ],
        'template' => 'components/link-add-button',
      ],
      'ai_content_strategy_link_input' => [
        'variables' => [
          'current_link' => '',
        ],
        'template' => 'components/link-input',
      ],
      'ai_content_strategy_idea_row' => [
        'variables' => [
          'section' => NULL,
          'uuid' => NULL,
          'idea_uuid' => NULL,
          'idea_text' => NULL,
          'idea_implemented' => FALSE,
          'idea_link' => '',
        ],
        'template' => 'components/idea-row',
      ],
    ];
  }

  /**
   * Implements hook_preprocess_HOOK().
   */
  #[Hook('preprocess_ai_content_strategy_recommendations')]
  public function preprocessAiContentStrategyRecommendations(&$variables) {
    // Get translated button texts.
    $variables['button_text'] = ai_content_strategy_get_button_texts();
    // Get last run time from state if available.
    $last_run = $this->state->get('ai_content_strategy.last_run');
    if ($last_run) {
      $variables['last_run'] = $this->dateFormatter->formatTimeDiffSince($last_run);
    }
    // Add "Configure settings" link if user has permission.
    if ($this->currentUser->hasPermission('administer ai content strategy')) {
      $settings_url = Url::fromRoute('entity.recommendation_category.collection');
      if ($settings_url->access()) {
        $link = Link::fromTextAndUrl($this->t('Configure categories'), $settings_url);
        $link = $link->toRenderable();
        $link['#attributes']['class'][] = 'button';
        $link['#attributes']['class'][] = 'button--small';
        $link['#attributes']['class'][] = 'button--primary';
        $variables['configure_link'] = [
          '#type' => 'container',
          '#attributes' => [
            'class' => [
              'form-actions',
              'configure-actions',
            ],
          ],
          '#weight' => -10,
          'link' => $link,
        ];
      }
    }
    // Add JavaScript settings (icons now use CSS mask-image).
    $variables['#attached']['drupalSettings']['aiContentStrategy'] = [
      'buttonText' => $variables['button_text'],
      'translations' => [
        'addLink' => $this->t('+ Add link'),
        'editLink' => $this->t('Edit link'),
        'save' => $this->t('Save'),
        'cancel' => $this->t('Cancel'),
        'enterUrl' => $this->t('Enter URL...'),
      ],
    ];
  }

  /**
   * Implements hook_runtime_requirements().
   *
   * Reports whether the AI skill files installed by acs:setup-ai are current.
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $requirements = [];

    $module_path = $this->moduleExtensionList->getPath('ai_content_strategy');
    $module_abs = DRUPAL_ROOT . '/' . $module_path;

    // Walk up from DRUPAL_ROOT to find project root.
    $project_root = NULL;
    $dir = DRUPAL_ROOT;
    for ($i = 0; $i < 5; $i++) {
      if (file_exists($dir . '/composer.json')) {
        $project_root = $dir;
        break;
      }
      $parent = dirname($dir);
      if ($parent === $dir) {
        break;
      }
      $dir = $parent;
    }

    if ($project_root) {
      $files = [
        '.claude/skills/acs/SKILL.md',
        '.claude/skills/acs/references/commands.md',
        '.agents/skills/acs/SKILL.md',
        '.agents/skills/acs/references/commands.md',
        '.agents/skills/acs/agents/openai.yaml',
      ];

      $outdated = [];
      foreach ($files as $file) {
        $source = $module_abs . '/' . $file;
        $dest = $project_root . '/' . $file;
        if (!file_exists($source)) {
          continue;
        }
        // Only flag installed files that are outdated, not missing files.
        // Users may intentionally use --host=claude or --host=agents
        // for a partial install.
        if (file_exists($dest) && md5_file($source) !== md5_file($dest)) {
          $outdated[] = $file;
        }
      }

      // Check if any skill files are installed at all.
      $any_installed = FALSE;
      foreach ($files as $file) {
        if (file_exists($project_root . '/' . $file)) {
          $any_installed = TRUE;
          break;
        }
      }

      if (!empty($outdated)) {
        $requirements['ai_content_strategy_skill_files'] = [
          'title' => $this->t('AI Content Strategy skill files'),
          'value' => $this->t('Outdated'),
          'description' => $this->t('AI skill files are outdated. Run <code>drush acs:setup-ai</code> to update. Files: @files', [
            '@files' => implode(', ', $outdated),
          ]),
          'severity' => DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::Warning, fn() => REQUIREMENT_WARNING),
        ];
      }
      elseif (!$any_installed) {
        $requirements['ai_content_strategy_skill_files'] = [
          'title' => $this->t('AI Content Strategy skill files'),
          'value' => $this->t('Not installed'),
          'description' => $this->t('Run <code>drush acs:setup-ai</code> to install AI skill files for coding assistants.'),
          'severity' => DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::Info, fn() => REQUIREMENT_INFO),
        ];
      }
      else {
        $requirements['ai_content_strategy_skill_files'] = [
          'title' => $this->t('AI Content Strategy skill files'),
          'value' => $this->t('Up to date'),
          'severity' => DeprecationHelper::backwardsCompatibleCall(\Drupal::VERSION, '11.2.0', fn() => RequirementSeverity::OK, fn() => REQUIREMENT_OK),
        ];
      }
    }

    return $requirements;
  }

}
