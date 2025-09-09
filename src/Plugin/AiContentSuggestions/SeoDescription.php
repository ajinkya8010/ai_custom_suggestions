<?php

declare(strict_types=1);

namespace Drupal\ai_custom_suggestions\Plugin\AiContentSuggestions;

use Drupal\ai\AiProviderPluginManager;
use Drupal\ai_content_suggestions\AiContentSuggestionsPluginBase;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormStateInterface;

/**
 * Plugin implementation of the ai_content_suggestions.
 *
 * @AiContentSuggestions(
 *   id = "seo_description",
 *   label = @Translation("Suggest SEO Description"),
 *   description = @Translation("Generates an SEO-friendly description for content."),
 *   operation_type = "chat"
 * )
 */
final class SeoDescription extends AiContentSuggestionsPluginBase {

  /**
   * Default prompt for this functionality.
   *
   * @var string
   */
  private string $defaultPrompt = 'Generate an SEO-friendly meta description (max 160 characters) for the entire content of this page. Only return the description text, no multiple options.';

  /**
   * Configuration object for this plugin.
   *
   * @var \Drupal\Core\Config\Config
   */
  private $promptConfig;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected AiProviderPluginManager $providerPluginManager,
    ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition, $providerPluginManager, $configFactory);
    $this->promptConfig = $configFactory->getEditable('ai_content_suggestions.prompts');
  }

  /**
   * {@inheritdoc}
   */
  public function alterForm(array &$form, FormStateInterface $form_state, array $fields): void {
    $form[$this->getPluginId()] = $this->getAlterFormTemplate($fields);
    $form[$this->getPluginId()][$this->getPluginId() . '_submit']['#value'] = $this->t('Suggest SEO Description');
  }

  /**
   * {@inheritdoc}
   */
  public function buildSettingsForm(&$form): void {
    parent::buildSettingsForm($form);
    $prompt = $this->promptConfig->get($this->getPluginId());
    $form[$this->getPluginId()][$this->getPluginId() . '_prompt'] = [
      '#title' => $this->t('Suggest SEO Description prompt', []),
      '#type' => 'textarea',
      '#required' => TRUE,
      '#default_value' => $prompt ?? $this->defaultPrompt . PHP_EOL,
      '#parents' => ['plugins', $this->getPluginId(), $this->getPluginId() . '_prompt'],
      '#states' => [
        'visible' => [
          ':input[name="' . $this->getPluginId() . '[' . $this->getPluginId() . '_enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function saveSettingsForm(array &$form, FormStateInterface $form_state): void {
    $value = $form_state->getValue(['plugins', $this->getPluginId()]);
    $prompt = $value[$this->getPluginId() . '_prompt'];
    $this->promptConfig->set($this->getPluginId(), $prompt)->save();
  }

  /**
   * {@inheritdoc}
   */
  public function updateFormWithResponse(array &$form, FormStateInterface $form_state): void {
    $seo_prompt = $this->promptConfig->get($this->getPluginId());
    $prompt = !empty($seo_prompt) ? $seo_prompt : $this->defaultPrompt;

    if ($value = $this->getTargetFieldValue($form_state)) {
      $message = $this->sendChat($prompt . "\n\n" . $value);
    }
    else {
      $message = $this->t('The selected field has no text. Please supply content to the field.');
    }

    $form[$this->getPluginId()]['response']['response']['#context']['response']['response'] = [
      '#markup' => $message,
      '#weight' => 100,
    ];
  }

  /**
   * {@inheritdoc}
   *
   * Collects text from all relevant fields for full-page SEO description.
   */
  public function getTargetFieldValue(FormStateInterface $form_state): mixed {
    $entity = $form_state->getFormObject()->getEntity();
    $text = '';

    // Include title
    if ($entity->hasField('title')) {
      $text .= $entity->get('title')->value . "\n";
    }

    // Include body and summary if they exist
    foreach (['body', 'summary'] as $field_name) {
      if ($entity->hasField($field_name)) {
        $text .= $entity->get($field_name)->value . "\n";
      }
    }

    // Include all text-like fields for robust full-page coverage
    foreach ($entity->getFieldDefinitions() as $field_name => $definition) {
      $type = $definition->getType();
      if (in_array($type, ['string', 'string_long', 'text', 'text_long'])) {
        if ($entity->hasField($field_name) && $entity->get($field_name)->value) {
          $text .= $entity->get($field_name)->value . "\n";
        }
      }
    }

    return trim($text);
  }

}
