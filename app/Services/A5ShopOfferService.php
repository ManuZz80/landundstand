<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use PDO;

final class A5ShopOfferService
{
    public const CAMPAIGN = 'a5_aufsteller_25';
    public const TOKEN_TTL = 180;
    public const PRODUCT_URL = 'https://www.mertineit.org/produkt/a5-aufsteller-wechselrahmen/';

    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function issue(?int $now = null): string
    {
        $now ??= time();
        $token = (new ShopOfferTokenStore($this->pdo))->issue(self::CAMPAIGN, self::TOKEN_TTL, $now);
        return self::PRODUCT_URL . '?ls_a5_token=' . rawurlencode($token);
    }

    public function consume(string $token, ?int $now = null): ?int
    {
        $now ??= time();
        return (new ShopOfferTokenStore($this->pdo))->consume(self::CAMPAIGN, $token, $now);
    }
}
