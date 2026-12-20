<?php
declare(strict_types=1);

// Liste des villes proposées dans les annonces (pas de table : la ville reste un texte).
// Les coordonnées servent à placer l'annonce sur la carte sans géocodage externe.
final class Ville
{
    private const COORDONNEES = [
        'Agadir'       => [30.4278, -9.5981],
        'Al Hoceima'   => [35.2517, -3.9372],
        'Béni Mellal'  => [32.3373, -6.3498],
        'Casablanca'   => [33.5731, -7.5898],
        'Chefchaouen'  => [35.1688, -5.2636],
        'El Jadida'    => [33.2316, -8.5007],
        'Essaouira'    => [31.5085, -9.7595],
        'Fès'          => [34.0331, -5.0003],
        'Kénitra'      => [34.2610, -6.5802],
        'Khouribga'    => [32.8811, -6.9063],
        'Laâyoune'     => [27.1253, -13.1625],
        'Larache'      => [35.1932, -6.1557],
        'Marrakech'    => [31.6295, -7.9811],
        'Martil'       => [35.6167, -5.2750],
        'Meknès'       => [33.8935, -5.5473],
        'Mohammedia'   => [33.6866, -7.3830],
        'Nador'        => [35.1681, -2.9335],
        'Oujda'        => [34.6867, -1.9114],
        'Rabat'        => [34.0209, -6.8416],
        'Safi'         => [32.2994, -9.2372],
        'Salé'         => [34.0531, -6.7985],
        'Settat'       => [33.0010, -7.6166],
        'Tanger'       => [35.7595, -5.8340],
        'Témara'       => [33.9287, -6.9069],
        'Tétouan'      => [35.5785, -5.3684],
    ];

    private const CODES_POSTAUX = [
        'Agadir' => '80000',
        'Al Hoceima' => '32000',
        'Béni Mellal' => '23000',
        'Casablanca' => '20000',
        'Chefchaouen' => '91000',
        'El Jadida' => '24000',
        'Essaouira' => '44000',
        'Fès' => '30000',
        'Kénitra' => '14000',
        'Khouribga' => '25000',
        'Laâyoune' => '70000',
        'Larache' => '92000',
        'Marrakech' => '40000',
        'Martil' => '93100',
        'Meknès' => '50000',
        'Mohammedia' => '28800',
        'Nador' => '62000',
        'Oujda' => '60000',
        'Rabat' => '10000',
        'Safi' => '46000',
        'Salé' => '11000',
        'Settat' => '26000',
        'Tanger' => '90000',
        'Témara' => '12000',
        'Tétouan' => '93000',
    ];

    public static function names(): array
    {
        return array_keys(self::COORDONNEES);
    }

    public static function exists(string $nom): bool
    {
        return isset(self::COORDONNEES[$nom]);
    }

    public static function postalCode(string $nom): ?string
    {
        return self::CODES_POSTAUX[$nom] ?? null;
    }

    // Retourne [latitude, longitude] d'une ville existante.
    public static function coordinates(string $nom): array
    {
        return self::COORDONNEES[$nom];
    }
}