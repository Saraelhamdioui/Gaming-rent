<?php
declare(strict_types=1);

// Règle unique de confidentialité : les coordonnées ne sont partagées qu'après confirmation.
final class ContactPrivacy
{
    public const RELEASED_STATUSES = ['confirmee', 'en_cours', 'terminee'];

    private const PRIVATE_FIELDS = [
        'client_prenom', 'client_nom', 'client_email', 'client_telephone', 'adresse_livraison',
    ];
    private const EMAIL_PATTERN = '/[\p{L}\p{N}._%+-]+\s*(?:@|[(\[]\s*at\s*[)\]]|\barobase\b)\s*[\p{L}\p{N}-]+'
        . '(?:\s*(?:\.|[(\[]\s*dot\s*[)\]]|\bpoint\b)\s*\p{L}{2,})+/iu';
    private const DATE_PATTERN = '~\b(?:\d{4}-\d{2}-\d{2}|\d{1,2}([./-])\d{1,2}\1\d{4})\b~u';
    private const PHONE_PATTERN = '/(?:\+\s*)?\d(?:[\s().-]*\d){7,}/u';

    // Masquer les données du client d'une réservation destinée au partenaire.
    public static function forPartner(array $reservation): array
    {
        $visible = in_array($reservation['statut'], self::RELEASED_STATUSES, true);
        if (!$visible) {
            foreach (self::PRIVATE_FIELDS as $field) {
                $reservation[$field] = null;
            }
        }
        $reservation['coordonnees_visibles'] = $visible;
        return $reservation;
    }

    public static function containsContactDetails(string $text): bool
    {
        // Les dates de location ne doivent pas être prises pour des numéros.
        $withoutDates = preg_replace(self::DATE_PATTERN, ' | ', $text);
        return preg_match(self::EMAIL_PATTERN, $text) === 1
            || preg_match(self::PHONE_PATTERN, $withoutDates) === 1;
    }
}
