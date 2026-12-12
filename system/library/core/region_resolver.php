<?php

declare(strict_types=1);

namespace Opencart\System\Library\Extension\Two\Core;

/**
 * Finds the shop's zone for a registry address's region (TWO-27634), so
 * company autofill selects the zone rather than matching option text.
 *
 * Registries answer in mixed forms: an ISO 3166-2 code ("ES-B"), a bare code
 * ("RM") or a name ("ILE DE FRANCE"), and some shops already store the prefix
 * ("BG-01"). Only the address's own country's zones are considered. Tried in
 * order, first hit wins:
 *
 *  1. for a "<country>-<code>" value, the zone whose code is the whole value;
 *  2. the zone whose code, with any "<country>-" prefix dropped, is the part
 *     after the prefix, numeric parts compared as numbers ("FR-01" meets "1"),
 *     or the stock OpenCart code LEGACY_CODES gives for it ("ES-PM" meets "IB");
 *  3. the one zone whose code, with or without its prefix, is the value;
 *  4. the one zone whose name is the value, ignoring case, accents, hyphens
 *     and repeated spaces ("ILE DE FRANCE" meets "Île-de-France").
 *
 * A "<country>-<code>" value for another country matches nothing. Steps 3 and
 * 4 need exactly one zone: a value two zones share selects neither, because a
 * wrong zone is worse than none.
 */
final class RegionResolver
{
    /** An ISO 3166-2 subdivision code. */
    private const ISO_CODE = '/^([A-Z]{2})-([A-Z0-9]{1,3})$/';

    /**
     * ISO suffix => the stock OpenCart zone code for it, wherever the two
     * differ, from OpenCart 4.1's own zone data. A code listed here is reached
     * only through the suffixes that name it, so "ES-CL" (Castilla y León, a
     * community) never selects the León province OpenCart codes "CL". "IB"
     * is listed for itself because the Balearic community and province are
     * one area.
     *
     * @var array<string, array<string, string>>
     */
    private const LEGACY_CODES = [
        'ES' => ['PM' => 'IB', 'IB' => 'IB', 'LE' => 'CL'],
    ];

    /**
     * @param string $country the address's ISO 3166-1 alpha-2 country
     * @param string $region the region as the registry gave it
     * @param list<array{zone_id: int, code: string, name: string}> $zones the country's zones
     * @return int|null the zone id, or null when no zone is a safe match
     */
    public static function resolve(string $country, string $region, array $zones): ?int
    {
        $country = strtoupper(trim($country));
        $value = mb_strtoupper(trim($region));
        if ($country === '' || $value === '') {
            return null;
        }
        $iso = preg_match(self::ISO_CODE, $value, $parts) === 1;
        if ($iso && $parts[1] !== $country) {
            return null;
        }
        $codes = [];
        foreach ($zones as $zone) {
            $codes[$zone['zone_id']] = mb_strtoupper(trim($zone['code']));
        }
        if ($iso) {
            foreach ($codes as $zoneId => $code) {
                if ($code === $value) {
                    return $zoneId;
                }
            }
            $legacy = self::LEGACY_CODES[$country] ?? [];
            $wanted = $legacy[$parts[2]] ?? $parts[2];
            $reserved = !isset($legacy[$parts[2]]) && in_array($wanted, $legacy, true);
            foreach ($reserved ? [] : $codes as $zoneId => $code) {
                if ($code !== '' && self::sameCode(self::unprefixed($code), $wanted)) {
                    return $zoneId;
                }
            }
        }
        $name = self::foldName($value);

        return self::only(array_keys(array_filter($codes, static fn (string $code): bool => $code !== '' && ($code === $value || self::unprefixed($code) === $value))))
            ?? self::only(array_map(static fn (array $zone): int => $zone['zone_id'], array_values(array_filter($zones, static fn (array $zone): bool => self::foldName($zone['name']) === $name))));
    }

    /** @param list<int> $zoneIds */
    private static function only(array $zoneIds): ?int
    {
        return count($zoneIds) === 1 ? $zoneIds[0] : null;
    }

    private static function unprefixed(string $code): string
    {
        return (string) preg_replace('/^[A-Z]{2}-/', '', $code);
    }

    private static function sameCode(string $a, string $b): bool
    {
        return $a === $b || (ctype_digit($a) && ctype_digit($b) && (int) $a === (int) $b);
    }

    /** Upper case, accents removed where intl is present, hyphens and spaces read as one space. */
    private static function foldName(string $name): string
    {
        $name = html_entity_decode(trim($name), ENT_QUOTES, 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $decomposed = \Normalizer::normalize($name, \Normalizer::FORM_D);
            if (is_string($decomposed)) {
                $name = (string) preg_replace('/\p{Mn}+/u', '', $decomposed);
            }
        }

        return mb_strtoupper(trim((string) preg_replace('/[\s-]+/u', ' ', $name)));
    }
}
