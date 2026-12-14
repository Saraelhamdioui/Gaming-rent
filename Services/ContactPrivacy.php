<?php
declare(strict_types=1);

// Règle unique de confidentialité : les coordonnées ne sont partagées qu'après confirmation.
final class ContactPrivacy
{
    public const RELEASED_STATUSES = ['confirmee', 'en_cours', 'terminee'];

    private const PRIVATE_FIELDS = [
        'client_prenom', 'client_nom', 'client_email', 'client_telephone', 'adresse_livraison',
    ];
    private const SEP = '(?:[\s._\-\/\\\\,*()|:;·•]|puis|ensuite)*';
    private const PROVIDERS = '(?:gmail|hotmail|outlook|yahoo|icloud|protonmail)';
    private const NUMBER_WORD = '(?:z[ée]ro|une?|deux|trois|quatre|cinq|six|sept|huit|neuf|dix|onze|douze|treize|'
        . 'quatorze|quinze|seize|vingts?|trente|quarante|cinquante|soixante|\d+)';
    // Dates complètes retirées avant la recherche d'un numéro.
    private const DATE_PATTERN = '~(?<!\d)(?<!\d[./ -])(?:20\d\d-\d\d-\d\d'
        . '|(?:0?[1-9]|[12]\d|3[01])(?:([./ -])(?:0?[1-9]|1[0-2])\1 ?20\d\d|([./-])(?:0?[1-9]|1[0-2])\2\d\d))'
        . '(?![./-]?\d)~u';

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
        $s = self::SEP;
        $provider = self::PROVIDERS;
        $patterns = [
            // E-mail, y compris écrit « (at) », « arobase » ou sans @.
            '/[\p{L}\p{N}._%+-]+\s*(?:@|[(\[]\s*at\s*[)\]]|\barobase\b)\s*[\p{L}\p{N}-]+'
                . '(?:\s*(?:\.|[(\[]\s*dot\s*[)\]]|\bpoint\b)\s*\p{L}{2,})+/iu',
            "/(?:@|\\barobase\\b)\\s*{$provider}\\b/iu",
            "/\\b{$provider}\\s*(?:\\.|\\bpoint\\b|\\bdot\\b|\\s)\\s*(?:com|fr|ma)\\b/iu",
            // Réseaux sociaux et identifiants.
            '/\b(?:instagram|insta|whatsapp|telegram|snapchat|snap|facebook|discord)\s*[:=]\s*[\p{L}\p{N}_.@#+-]{3,}/iu',
            '~\b(?:wa\.me|t\.me|instagram\.com|facebook\.com)/\S+~iu',
            '/(?<![\p{L}\p{N}_.])@[\p{L}\p{N}_][\p{L}\p{N}_.]{2,}/u',
            // Numéro dicté en toutes lettres.
            '/\bz[ée]ro[\s,.\-]+(?:cinq|six|sept)\b(?:[\s,.\-]+(?:et[\s\-]+)?' . self::NUMBER_WORD . '\b){3,}/iu',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return true;
            }
        }

        // Seules les formes de numéros de téléphone sont refusées, pas les prix ni les références.
        $withoutDates = preg_replace(self::DATE_PATTERN, ' x ', $text);
        $phones = [
            "0{$s}[5-7](?:{$s}\\d){8}",
            "(?:\\+|00)?{$s}212{$s}(?:0{$s})?[5-7](?:{$s}\\d){8}",
            "\\+{$s}[1-9](?:{$s}\\d){7,}",
            "00{$s}[1-9](?:{$s}\\d){8,}",
        ];
        return preg_match('/(?<!\d)(?:' . implode('|', $phones) . ')/iu', $withoutDates) === 1;
    }

    public static function redact(string $text): string
    {
        return self::containsContactDetails($text)
            ? '[Message masqué : coordonnées non partageables avant confirmation]'
            : $text;
    }
}
