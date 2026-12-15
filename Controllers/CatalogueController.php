<?php
declare(strict_types=1);

final class CatalogueController extends Controller
{
    private Annonce $annonces;
    private AnnonceValidator $validator;
    private Categorie $categories;

    public function __construct(PDO $db)
    {
        parent::__construct($db);

        $this->annonces = new Annonce($db);
        $this->validator = new AnnonceValidator();
        $this->categories = new Categorie($db);
    }

    public function handle(
        string $resource,
        string $method,
        array $parts,
        ?int $id,
        array $data
    ): void {
        if ($resource !== 'catalogue' || $method !== 'GET') {
            Response::error('Route non prise en charge.', 405);
        }

        // GET /api/catalogue/filtres : choix disponibles pour les formulaires.
        if (($parts[1] ?? '') === 'filtres' && count($parts) === 2) {
            Response::ok([
                'categories' => $this->categories->all(),
                'villes' => array_map(
                    static fn(string $ville): array => ['nom' => $ville],
                    Ville::names()
                ),
            ]);
        }

        // GET /api/catalogue : recherche publique avec filtres validés.
        if (count($parts) !== 1) {
            Response::error('Route introuvable.', 404);
        }

        $result = $this->validator->filters($_GET);
        if ($result['errors'] !== []) {
            Response::error('Filtres invalides.', 422, $result['errors']);
        }

        $limit = 20;
        $offset = ($result['page'] - 1) * $limit;
        $total = $this->annonces->count($result['filters']);
        Response::ok([
            'annonces' => $this->annonces->search($result['filters'], $result['sort'], $limit, $offset),
            'carte' => $this->annonces->searchMap($result['filters']),
            'total' => $total,
            'page' => $result['page'],
            'pages' => (int) ceil($total / $limit),
        ]);
    }
}
