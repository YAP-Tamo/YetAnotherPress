<?php

namespace App\Services;

class IpMatcher
{
    /**
     * Parse newline/comma/semicolon-separated IP or CIDR entries (ignoring # comments).
     *
     * @return array<int, string>
     */
    public static function parseList(?string $raw): array
    {
        $raw = (string) $raw;
        if (trim($raw) === '') {
            return [];
        }

        $entries = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
            $line = preg_replace('/#.*$/', '', $line);
            foreach (preg_split('/[,;]+/', (string) $line) as $part) {
                $item = trim($part);
                if ($item !== '') {
                    $entries[] = $item;
                }
            }
        }

        return array_values(array_unique($entries));
    }

    /**
     * Validate a single IPv4, IPv6, or CIDR entry.
     */
    public static function isValidEntry(string $entry): bool
    {
        $entry = trim($entry);
        if ($entry === '') {
            return false;
        }

        if (!str_contains($entry, '/')) {
            return filter_var($entry, FILTER_VALIDATE_IP) !== false;
        }

        $parts = explode('/', $entry, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[1])) {
            return false;
        }

        [$subnet, $prefix] = $parts;
        $prefixInt = (int) $prefix;

        if (filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $prefixInt >= 0 && $prefixInt <= 32;
        }
        if (filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return $prefixInt >= 0 && $prefixInt <= 128;
        }

        return false;
    }

    /**
     * Check whether an IP address matches any IP or CIDR in the given list.
     *
     * @param array<int, string> $entries
     */
    public static function matches(string $ip, array $entries): bool
    {
        $ip = trim($ip);
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        foreach ($entries as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if (!str_contains($entry, '/')) {
                if (strcasecmp($ip, $entry) === 0) {
                    return true;
                }
                continue;
            }
            if (self::ipInCidr($ip, $entry)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether an IP falls inside a CIDR subnet (IPv4 or IPv6).
     */
    public static function ipInCidr(string $ip, string $cidr): bool
    {
        if (!str_contains($cidr, '/')) {
            return strcasecmp($ip, $cidr) === 0;
        }

        [$subnet, $prefix] = explode('/', $cidr, 2);
        if (!ctype_digit($prefix)) {
            return false;
        }

        $ipBin = @inet_pton($ip);
        $subBin = @inet_pton($subnet);
        if ($ipBin === false || $subBin === false || strlen($ipBin) !== strlen($subBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;
        $prefixInt = (int) $prefix;
        if ($prefixInt < 0 || $prefixInt > $maxBits) {
            return false;
        }
        if ($prefixInt === 0) {
            return true;
        }

        $fullBytes = intdiv($prefixInt, 8);
        $remBits = $prefixInt % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subBin, 0, $fullBytes)) {
            return false;
        }

        if ($remBits > 0) {
            $mask = (0xFF << (8 - $remBits)) & 0xFF;
            if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subBin[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check whether an IP is loopback, private, or reserved (should never be auto-banned).
     */
    public static function isPrivateOrLoopback(string $ip): bool
    {
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return true;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}
