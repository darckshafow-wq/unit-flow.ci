<?php

class Validator
{
    private static ?array $operatorsCache = null;

    /**
     * Charge la configuration des opérateurs et de leurs préfixes.
     */
    public static function operatorConfig(): array
    {
        if (self::$operatorsCache === null) {
            $loaded = require __DIR__ . '/../config/operators.php';
            self::$operatorsCache = is_array($loaded) ? $loaded : [];
        }
        return self::$operatorsCache;
    }

    /**
     * Normalise un libellé d'opérateur (ex: "MTN CI", "Moov Africa") vers la clé canonique.
     */
    public static function normalizeOperatorKey(?string $operator): ?string
    {
        $raw = strtolower(trim((string)$operator));
        if ($raw === '') {
            return null;
        }
        foreach (self::operatorConfig() as $key => $info) {
            if ($raw === strtolower($key) || str_contains($raw, strtolower($key))) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Extrait les chiffres locaux Côte d'Ivoire (sans l'indicatif +225 / 225 / 00225).
     */
    public static function extractCiLocalDigits(string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', $rawPhone);
        if ($digits === '' || $digits === null) {
            return '';
        }
        if (str_starts_with($digits, '00225') && strlen($digits) >= 13) {
            return substr($digits, 5);
        }
        if (str_starts_with($digits, '225') && strlen($digits) >= 11) {
            return substr($digits, 3);
        }
        return $digits;
    }

    /**
     * Vérifie le format général du numéro (8 à 15 chiffres, optionnellement préfixé par +).
     */
    public static function isValidPhoneFormat(string $rawPhone): bool
    {
        $clean = preg_replace('/\s+/', '', trim($rawPhone));
        return $clean !== '' && (bool)preg_match('/^\+?[0-9]{8,15}$/', $clean);
    }

    /**
     * Vérifie un numéro ivoirien local ou préfixé par +225, 225 ou 00225.
     */
    public static function isValidCiPhoneFormat(string $rawPhone): bool
    {
        $clean = preg_replace('/[\s-]+/', '', trim($rawPhone));
        return $clean !== ''
            && (bool)preg_match('/^(?:(?:\+225|00225|225))?[0-9]{10}$/', $clean);
    }

    /**
     * Détecte l'opérateur à partir des 2 premiers chiffres locaux du numéro.
     */
    public static function detectOperatorFromPhone(string $rawPhone): ?string
    {
        $local = self::extractCiLocalDigits($rawPhone);
        if (strlen($local) < 2) {
            return null;
        }
        $prefix = substr($local, 0, 2);
        foreach (self::operatorConfig() as $key => $info) {
            $prefixes = $info['prefixes'] ?? [];
            if (in_array($prefix, $prefixes, true)) {
                return $key;
            }
        }
        return null;
    }

    /**
     * Vérifie que le numéro saisi correspond bien à l'opérateur de l'offre choisie.
     *
     * @return array{valid:bool, operator:string, detected_operator:?string, message:?string}
     */
    public static function validatePhoneMatchesOperator(string $rawPhone, string $offerOperator): array
    {
        $canonicalOp = self::normalizeOperatorKey($offerOperator);
        $detected = self::detectOperatorFromPhone($rawPhone);

        if ($canonicalOp === null) {
            return [
                'valid' => true,
                'operator' => trim($offerOperator),
                'detected_operator' => $detected,
                'message' => null,
            ];
        }

        $label = self::operatorConfig()[$canonicalOp]['label'] ?? $canonicalOp;
        if ($detected !== $canonicalOp) {
            return [
                'valid' => false,
                'operator' => $label,
                'detected_operator' => $detected,
                'message' => "Ce numéro ne correspond pas à l’opérateur {$label}.\nVeuillez vérifier le numéro ou changer d’opérateur.",
            ];
        }

        return [
            'valid' => true,
            'operator' => $label,
            'detected_operator' => $detected,
            'message' => null,
        ];
    }

    /**
     * Exporte la configuration minimale pour la validation JS côté navigateur.
     */
    public static function operatorClientConfig(): array
    {
        $out = [];
        foreach (self::operatorConfig() as $key => $info) {
            $out[$key] = [
                'label' => $info['label'] ?? $key,
                'short' => $info['short'] ?? strtoupper(substr($key, 0, 4)),
                'class' => $info['class'] ?? 'other',
                'prefixes' => array_values($info['prefixes'] ?? []),
            ];
        }
        return $out;
    }
}
