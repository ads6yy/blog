<?php

declare(strict_types=1);

namespace Drupal\football\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Formulaire de configuration du module Football.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['football.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'football_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('football.settings');

    $form['spreadsheet_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Identifiant du classeur Google Sheets'),
      '#description' => $this->t("La partie /d/<strong>ID</strong>/edit de l'URL du classeur."),
      '#default_value' => $config->get('spreadsheet_id'),
      '#required' => TRUE,
    ];

    $form['export_base_url'] = [
      '#type' => 'url',
      '#title' => $this->t("URL de base d'export"),
      '#description' => $this->t("URL de base du service d'export CSV du classeur, sans barre oblique finale."),
      '#default_value' => $config->get('export_base_url'),
      '#required' => TRUE,
    ];

    $lines = [];
    foreach (($config->get('seasons') ?? []) as $season) {
      $lines[] = sprintf(
        '%s|%s|%s',
        $season['gid'] ?? '',
        $season['label'] ?? '',
        empty($season['current']) ? '0' : '1',
      );
    }

    $form['seasons'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Saisons'),
      '#description' => $this->t('Une saison par ligne, au format <code>gid|libellé|courante</code> (courante vaut 1 ou 0). Exemple : <code>1736977414|2026-2027|1</code>.'),
      '#default_value' => implode("\n", $lines),
      '#rows' => 6,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $seasons = [];
    $raw = (string) $form_state->getValue('seasons');
    $rows = preg_split('/\r\n|\r|\n/', $raw) ?: [];
    foreach ($rows as $line) {
      $line = trim($line);
      if ($line === '') {
        continue;
      }
      $parts = array_map('trim', explode('|', $line));
      if (($parts[1] ?? '') === '') {
        continue;
      }
      $seasons[] = [
        'gid' => (int) ($parts[0] ?? 0),
        'label' => $parts[1],
        'current' => ($parts[2] ?? '0') === '1',
      ];
    }

    $this->config('football.settings')
      ->set('spreadsheet_id', trim((string) $form_state->getValue('spreadsheet_id')))
      ->set('export_base_url', rtrim(trim((string) $form_state->getValue('export_base_url')), '/'))
      ->set('seasons', $seasons)
      ->save();

    parent::submitForm($form, $form_state);
  }

}
