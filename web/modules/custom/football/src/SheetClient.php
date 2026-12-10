<?php

declare(strict_types=1);

namespace Drupal\football;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;

/**
 * Récupère le CSV d'un onglet du classeur Google Sheets public.
 */
final class SheetClient {

  /**
   * Construit le client.
   *
   * @param \GuzzleHttp\ClientInterface $httpClient
   *   Client HTTP Drupal.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Fabrique de configuration.
   */
  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Télécharge un onglet au format CSV.
   *
   * @param int $gid
   *   Identifiant de l'onglet.
   *
   * @return string
   *   Contenu CSV brut.
   */
  public function fetchCsv(int $gid): string {
    $config = $this->configFactory->get('football.settings');
    $base = rtrim((string) $config->get('export_base_url'), '/');
    $id = (string) $config->get('spreadsheet_id');
    if ($base === '' || $id === '') {
      throw new \RuntimeException('La configuration du classeur Football est incomplète.');
    }

    $url = sprintf('%s/%s/export?format=csv&gid=%d', $base, $id, $gid);
    $response = $this->httpClient->request('GET', $url, [
      'timeout' => 30,
      'headers' => ['Accept' => 'text/csv'],
    ]);

    return (string) $response->getBody();
  }

}
