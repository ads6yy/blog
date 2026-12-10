<?php

declare(strict_types=1);

namespace Drupal\football\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\football\MatchRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Pages publiques du module Football.
 */
final class FootballController extends ControllerBase {

  /**
   * Construit le contrôleur.
   *
   * @param \Drupal\football\MatchRepository $repository
   *   Dépôt de lecture des matchs.
   * @param \Symfony\Component\HttpFoundation\RequestStack $requestStack
   *   Pile de requêtes.
   */
  public function __construct(
    private readonly MatchRepository $repository,
    private readonly RequestStack $requestStack,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('football.repository'),
      $container->get('request_stack'),
    );
  }

  /**
   * Affiche le tableau des matchs d'une saison.
   *
   * @return array<string,mixed>
   *   Tableau de rendu.
   */
  public function overview(): array {
    $seasons = $this->repository->getSeasons();
    $request = $this->requestStack->getCurrentRequest();
    $selected = $request?->query->get('saison');
    $labels = array_column($seasons, 'label');
    if (!is_string($selected) || !in_array($selected, $labels, TRUE)) {
      $selected = $this->repository->getCurrentSeason();
    }
    $matches = $selected !== NULL ? $this->repository->getMatches($selected) : [];

    return [
      '#theme' => 'football_table',
      '#seasons' => $seasons,
      '#current_season' => $selected,
      '#matches' => $matches,
      '#attached' => [
        'library' => ['football/table'],
      ],
      '#cache' => [
        'contexts' => ['url.query_args:saison'],
        'tags' => ['football_match_list'],
      ],
    ];
  }

}
