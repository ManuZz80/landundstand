<?php

declare(strict_types=1);

namespace App\Services;

final class LocationService
{
    public static function normalizeAddressParts(string $street, string $houseNumber): array
    {
        $street = trim(preg_replace('/\s+/u', ' ', $street) ?? $street);
        $houseNumber = trim(preg_replace('/\s+/u', ' ', $houseNumber) ?? $houseNumber);

        if ($houseNumber === '' && preg_match('/^(.+?)\s+(\d+\s*[a-zA-Z]?(?:\s*[-\/]\s*\d+\s*[a-zA-Z]?)?)$/u', $street, $matches)) {
            $street = trim($matches[1]);
            $houseNumber = trim($matches[2]);
        }

        return [$street, $houseNumber];
    }

    public static function addressFingerprint(string $street, string $houseNumber, string $postalCode, string $locality): string
    {
        $parts = array_map(static fn (string $part): string => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $part) ?? $part)), [$street, $houseNumber, $postalCode, $locality]);
        return hash('sha256', implode('|', $parts));
    }

    public static function publicCoordinates(float $latitude, float $longitude, string $precision): array
    {
        return $precision === 'approximate'
            ? [round($latitude, 2), round($longitude, 2)]
            : [$latitude, $longitude];
    }

    public static function inBrandenburgBounds(float $latitude, float $longitude): bool
    {
        return $latitude >= 51.3 && $latitude <= 53.6 && $longitude >= 11.2 && $longitude <= 14.8;
    }
}
