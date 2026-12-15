<?php
declare(strict_types=1);

// Responsabilité unique : valider et nettoyer les données d'une annonce et les filtres de recherche.
// Chaque méthode retourne ['data' ou 'filters' => valeurs propres, 'errors' => messages par champ].
final class AnnonceValidator
{
    private const SORTS = ['recent', 'prix_asc', 'prix_desc'];

    public function annonce(array $input, array $categoryIds): array
    {
        $data = [];
        $errors = [];

        $objet = $this->value($input, 'objet');
        if (!Validator::text($objet ?? '', 2, 120)) {
            $errors['objet'] = 'Le nom de l\'objet doit contenir 2 à 120 caractères.';
        }
        $data['objet'] = $objet;

        $description = $this->value($input, 'description');
        if ($description !== null && !Validator::text($description, 1, 2000)) {
            $errors['description'] = 'La description est limitée à 2000 caractères.';
        }
        $data['description'] = $description;

        $categorie = $this->value($input, 'categorie_id');
        if ($categorie === null || !ctype_digit($categorie) || !in_array((int) $categorie, $categoryIds, true)) {
            $errors['categorie_id'] = 'Choisissez une catégorie valide.';
        }
        $data['categorie_id'] = (int) $categorie;

        $ville = $this->value($input, 'ville');
        if ($ville === null || !Ville::exists($ville)) {
            $errors['ville'] = 'Choisissez une ville de la liste.';
        }
        $data['ville'] = $ville;

        $prix = $this->value($input, 'prix_jour');
        if ($prix === null || !$this->isAmount($prix) || (float) $prix <= 0) {
            $errors['prix_jour'] = 'Le prix par jour doit être un montant supérieur à 0.';
        }
        $data['prix_jour'] = $prix;

        $deliveryFee = $this->value($input, 'frais_livraison') ?? '0';
        if (!$this->isAmount($deliveryFee)) {
            $errors['frais_livraison'] = 'Le tarif de livraison doit être un montant positif ou nul.';
        }
        $data['frais_livraison'] = $deliveryFee;

        $debut = $this->value($input, 'date_disponibilite');
        if ($debut === null || !Validator::date($debut)) {
            $errors['date_disponibilite'] = 'Date de début de disponibilité invalide.';
        }
        $data['date_disponibilite'] = $debut;

        $heureDebut = $this->value($input, 'heure_disponibilite');
        if ($heureDebut !== null && !Validator::time($heureDebut)) {
            $errors['heure_disponibilite'] = 'Heure de début de disponibilité invalide.';
        }
        $data['heure_disponibilite'] = $this->normalizeTime($heureDebut);

        $fin = $this->value($input, 'date_fin_disponibilite');
        if ($fin !== null && (!Validator::date($fin) || ($debut !== null && $fin < $debut))) {
            $errors['date_fin_disponibilite'] = 'La date de fin doit être valide et postérieure au début.';
        }
        $data['date_fin_disponibilite'] = $fin;

        $heureFin = $this->value($input, 'heure_fin_disponibilite');
        if ($heureFin !== null && (!Validator::time($heureFin) || $fin === null)) {
            $errors['heure_fin_disponibilite'] = 'Ajoutez une date de fin valide pour préciser son heure.';
        }
        $data['heure_fin_disponibilite'] = $this->normalizeTime($heureFin);

        if ($fin !== null && $debut !== null && Validator::date($debut) && Validator::date($fin)
            && $fin === $debut && $heureDebut !== null && Validator::time($heureDebut)
            && $heureFin !== null && Validator::time($heureFin)
            && $this->normalizeTime($heureFin) <= $this->normalizeTime($heureDebut)) {
            $errors['heure_fin_disponibilite'] = 'L’heure de fin doit être postérieure à l’heure de début.';
        }

        return ['data' => $data, 'errors' => $errors];
    }

    // Filtres de recherche (tous facultatifs).
    public function filters(array $query): array
    {
        $filters = [];
        $errors = [];

        $q = $this->value($query, 'q');
        if ($q !== null) {
            Validator::text($q, 1, 100) ? $filters['q'] = $q : $errors['q'] = 'Recherche trop longue.';
        }

        $categorie = $this->value($query, 'categorie_id');
        if ($categorie !== null) {
            ctype_digit($categorie) ? $filters['categorie_id'] = (int) $categorie
                                    : $errors['categorie_id'] = 'Catégorie invalide.';
        }

        $ville = $this->value($query, 'ville');
        if ($ville !== null) {
            Ville::exists($ville) ? $filters['ville'] = $ville : $errors['ville'] = 'Ville inconnue.';
        }

        foreach (['prix_min', 'prix_max'] as $field) {
            $amount = $this->value($query, $field);
            if ($amount !== null) {
                $this->isAmount($amount) ? $filters[$field] = $amount : $errors[$field] = 'Montant invalide.';
            }
        }
        if (isset($filters['prix_min'], $filters['prix_max']) && (float) $filters['prix_min'] > (float) $filters['prix_max']) {
            $errors['prix_max'] = 'Le prix maximum doit dépasser le prix minimum.';
        }

        $debut = $this->value($query, 'date_debut');
        $fin = $this->value($query, 'date_fin');
        if ($debut !== null && !Validator::date($debut)) {
            $errors['date_debut'] = 'Date de début invalide.';
        } elseif ($debut !== null) {
            $filters['date_debut'] = $debut;
        }
        if ($fin !== null && ($debut === null || !Validator::date($fin) || $fin < $debut)) {
            $errors['date_fin'] = 'La date de fin doit suivre une date de début valide.';
        } elseif ($fin !== null) {
            $filters['date_fin'] = $fin;
        }

        $sort = $this->value($query, 'tri') ?? 'recent';
        if (!in_array($sort, self::SORTS, true)) {
            $errors['tri'] = 'Tri inconnu.';
        }

        $page = $this->value($query, 'page') ?? '1';
        if (!ctype_digit($page) || (int) $page < 1) {
            $errors['page'] = 'Page invalide.';
        }

        return ['filters' => $filters, 'sort' => $sort, 'page' => (int) $page, 'errors' => $errors];
    }

    // Valeur texte nettoyée, ou null si absente / vide / non scalaire.
    private function value(array $source, string $key): ?string
    {
        $value = $source[$key] ?? null;
        if (!is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function normalizeTime(?string $value): ?string
    {
        if ($value === null || !Validator::time($value)) {
            return null;
        }

        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    // Montant positif ou nul avec au plus 2 décimales (colonne DECIMAL(8,2)).
    private function isAmount(string $value): bool
    {
        return preg_match('/^\d{1,6}(\.\d{1,2})?$/', $value) === 1;
    }
}