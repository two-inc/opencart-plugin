<?php

declare(strict_types=1);

use Opencart\System\Library\Extension\Two\Core\Client;
use Opencart\System\Library\Extension\Two\Core\CompanyLookup;
use Opencart\System\Library\Extension\Two\Core\CustomHeaders;
use Opencart\System\Library\Extension\Two\Core\Environment;
use Opencart\System\Library\Extension\Two\Core\HttpResponse;
use Opencart\System\Library\Extension\Two\Core\RegionResolver;
use Opencart\System\Library\Extension\Two\Core\SettingsProvider;

/**
 * A registry region matched to the shop's zone (TWO-27634): the whole ISO
 * 3166-2 code, the part after the prefix, a unique bare code, then a unique
 * name; and the zone id the company lookup relay adds to each address.
 */
final class RegionResolverSpec
{
    public static function runAll(): void
    {
        self::testResolve();
        self::testDetails();
    }

    private static function testResolve(): void
    {
        $cases = [
            ['ES', 'ES-B', [[1, 'ES-B', 'Barcelona'], [2, 'ES-M', 'Madrid']], 1, 'ES: the whole ISO code'],
            ['ES', 'ES-B', [[1, 'B', 'Barcelona'], [2, 'BU', 'Burgos']], 1, 'ES: the part after ES-'],
            ['IT', 'ES-B', [[1, 'B', 'Barcelona']], null, 'another country\'s code matches nothing'],
            ['IT', 'RM', [[1, 'RM', 'Roma'], [2, 'MI', 'Milano']], 1, 'IT: a unique bare code'],
            ['IT', 'RM', [[1, 'IT-RM', 'Roma'], [2, 'IT-MI', 'Milano']], 1, 'IT: a bare code meets a prefixed shop code'],
            ['IT', 'RM', [[1, 'RM', 'Roma'], [2, 'RM', 'Rome']], null, 'a code two zones share selects neither'],
            ['FR', 'ILE DE FRANCE', [[1, 'IDF', 'Île-de-France'], [2, 'NOR', 'Normandie']], 1, 'FR: a unique name, accents and hyphens folded'],
            ['FR', 'ILE DE FRANCE', [[1, 'IDF', 'Île-de-France'], [2, 'IF', 'Ile de France']], null, 'a name two zones share selects neither'],
            ['FR', 'Normandie', [[2, 'NOR', 'Normandie &amp; co'], [3, 'X', 'Normandie']], 3, 'a stored name is HTML-decoded before it is compared'],
            ['BG', 'BG-01', [[1, 'BG-01', 'Blagoevgrad'], [2, 'BG-02', 'Burgas']], 1, 'BG: a prefixed shop id, whole'],
            ['BG', 'BG-01', [[1, '1', 'Blagoevgrad'], [2, '2', 'Burgas']], 1, 'BG: a numeric suffix compared as a number'],
            ['GB', 'Nowhere Shire', [[1, 'KEN', 'Kent']], null, 'nothing matches'],
            ['GB', '', [[1, 'KEN', 'Kent']], null, 'no region'],
        ];
        foreach ($cases as [$country, $region, $zones, $expected, $description]) {
            $rows = array_map(static fn (array $zone): array => ['zone_id' => $zone[0], 'code' => $zone[1], 'name' => $zone[2]], $zones);
            TinyAssert::same($expected, RegionResolver::resolve($country, $region, $rows), 'resolve: ' . $description);
        }
    }

    private static function testDetails(): void
    {
        $body = ['country' => 'ES', 'organization_number' => 'B123', 'addresses' => [
            ['type' => 'REGISTERED', 'city' => 'Barcelona', 'region' => 'ES-B'],
            ['type' => 'POSTAL', 'city' => 'Roma', 'region' => 'RM', 'country' => 'IT'],
            ['type' => 'OTHER', 'city' => 'Nowhere', 'region' => 'Nowhere'],
        ]];
        $zones = ['ES' => [['zone_id' => 7, 'code' => 'B', 'name' => 'Barcelona']], 'IT' => [['zone_id' => 9, 'code' => 'RM', 'name' => 'Roma']]];
        $cases = [
            [static fn (string $iso): array => $zones[$iso] ?? [], [7, 9, null], 'each address gets the zone of its own country, none where nothing matches'],
            [null, [null, null, null], 'without the shop\'s zones no address carries one'],
        ];
        foreach ($cases as [$zonesFor, $expected, $description]) {
            $settings = new SettingsProvider(new MemoryStore(['api_key' => 'key-0123456789', 'environment' => 'sandbox']));
            $transport = new ScriptedTransport([new HttpResponse(200, (string) json_encode($body))]);
            $client = new Client(new Environment(false), $settings, new CustomHeaders(), $transport, new RecordingLogger(), '1.0.0');
            $details = (new CompanyLookup($client, new Environment(false), $settings))->details('lookup-1', $zonesFor);
            $got = array_map(static fn (array $address) => $address['zone_id'] ?? null, $details['addresses'] ?? []);
            TinyAssert::same($expected, $got, 'details: ' . $description);
        }
    }
}
