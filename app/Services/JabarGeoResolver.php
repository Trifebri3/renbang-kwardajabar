<?php

namespace App\Services;

class JabarGeoResolver
{
    /**
     * Canonical 27 Kabupaten/Kota (Kwarcab) in Jawa Barat with coordinates and aliases/abbreviations.
     * Ordered from most specific / multi-word aliases to shorter ones during matching.
     *
     * @return array<string, array{regency: string, district: string, lat: float, lng: float, aliases: list<string>}>
     */
    public function catalog(): array
    {
        return [
            'Kabupaten Bandung Barat' => [
                'regency' => 'Kabupaten Bandung Barat',
                'district' => 'Ngamprah / Lembang / Padalarang',
                'lat' => -6.8652,
                'lng' => 107.4922,
                'aliases' => ['kabupaten bandung barat', 'kab bandung barat', 'bandung barat', 'kbb', 'ngamprah', 'lembang', 'padalarang'],
            ],
            'Kota Bandung' => [
                'regency' => 'Kota Bandung',
                'district' => 'Kota Bandung',
                'lat' => -6.9175,
                'lng' => 107.6191,
                'aliases' => ['kota bandung', 'bandung kota', 'gedung pakuan', 'cikutra', 'sekretariat kwarda', 'kwarda jabar', 'kwarda jawa barat', 'bandung raya'],
            ],
            'Kabupaten Bandung' => [
                'regency' => 'Kabupaten Bandung',
                'district' => 'Soreang / Baleendah',
                'lat' => -7.0253,
                'lng' => 107.5198,
                'aliases' => ['kabupaten bandung', 'kab bandung', 'soreang', 'baleendah', 'bandung'],
            ],
            'Kota Bekasi' => [
                'regency' => 'Kota Bekasi',
                'district' => 'Kota Bekasi',
                'lat' => -6.2383,
                'lng' => 106.9756,
                'aliases' => ['kota bekasi', 'bekasi kota'],
            ],
            'Kabupaten Bekasi' => [
                'regency' => 'Kabupaten Bekasi',
                'district' => 'Cikarang',
                'lat' => -6.2615,
                'lng' => 107.1528,
                'aliases' => ['kabupaten bekasi', 'kab bekasi', 'cikarang', 'bekasi'],
            ],
            'Kota Bogor' => [
                'regency' => 'Kota Bogor',
                'district' => 'Kota Bogor',
                'lat' => -6.5971,
                'lng' => 106.8060,
                'aliases' => ['kota bogor', 'bogor kota'],
            ],
            'Kabupaten Bogor' => [
                'regency' => 'Kabupaten Bogor',
                'district' => 'Cibinong',
                'lat' => -6.4816,
                'lng' => 106.8540,
                'aliases' => ['kabupaten bogor', 'kab bogor', 'cibinong', 'bogor'],
            ],
            'Kota Cirebon' => [
                'regency' => 'Kota Cirebon',
                'district' => 'Kota Cirebon',
                'lat' => -6.7063,
                'lng' => 108.5570,
                'aliases' => ['kota cirebon', 'cirebon kota'],
            ],
            'Kabupaten Cirebon' => [
                'regency' => 'Kabupaten Cirebon',
                'district' => 'Sumber',
                'lat' => -6.7604,
                'lng' => 108.4789,
                'aliases' => ['kabupaten cirebon', 'kab cirebon', 'sumber', 'cirebon'],
            ],
            'Kota Sukabumi' => [
                'regency' => 'Kota Sukabumi',
                'district' => 'Kota Sukabumi',
                'lat' => -6.9175,
                'lng' => 106.9271,
                'aliases' => ['kota sukabumi', 'sukabumi kota'],
            ],
            'Kabupaten Sukabumi' => [
                'regency' => 'Kabupaten Sukabumi',
                'district' => 'Palabuhanratu',
                'lat' => -6.9875,
                'lng' => 106.5514,
                'aliases' => ['kabupaten sukabumi', 'kab sukabumi', 'pelabuhanratu', 'palabuhanratu', 'sukabumi'],
            ],
            'Kota Tasikmalaya' => [
                'regency' => 'Kota Tasikmalaya',
                'district' => 'Kota Tasikmalaya',
                'lat' => -7.3274,
                'lng' => 108.2207,
                'aliases' => ['kota tasikmalaya', 'kota tasik', 'tasikmalaya kota'],
            ],
            'Kabupaten Tasikmalaya' => [
                'regency' => 'Kabupaten Tasikmalaya',
                'district' => 'Singaparna',
                'lat' => -7.3506,
                'lng' => 108.1112,
                'aliases' => ['kabupaten tasikmalaya', 'kab tasikmalaya', 'kab tasik', 'singaparna', 'tasikmalaya', 'tasik'],
            ],
            'Kota Banjar' => [
                'regency' => 'Kota Banjar',
                'district' => 'Kota Banjar',
                'lat' => -7.3698,
                'lng' => 108.5321,
                'aliases' => ['kota banjar', 'banjar patroman', 'banjar'],
            ],
            'Kota Cimahi' => [
                'regency' => 'Kota Cimahi',
                'district' => 'Kota Cimahi',
                'lat' => -6.8722,
                'lng' => 107.5425,
                'aliases' => ['kota cimahi', 'cimahi'],
            ],
            'Kota Depok' => [
                'regency' => 'Kota Depok',
                'district' => 'Kota Depok',
                'lat' => -6.4025,
                'lng' => 106.7942,
                'aliases' => ['kota depok', 'depok'],
            ],
            'Kabupaten Ciamis' => [
                'regency' => 'Kabupaten Ciamis',
                'district' => 'Ciamis',
                'lat' => -7.3257,
                'lng' => 108.3530,
                'aliases' => ['kabupaten ciamis', 'kab ciamis', 'ciamis'],
            ],
            'Kabupaten Cianjur' => [
                'regency' => 'Kabupaten Cianjur',
                'district' => 'Cianjur',
                'lat' => -6.8168,
                'lng' => 107.1425,
                'aliases' => ['kabupaten cianjur', 'kab cianjur', 'cianjur'],
            ],
            'Kabupaten Garut' => [
                'regency' => 'Kabupaten Garut',
                'district' => 'Garut',
                'lat' => -7.2165,
                'lng' => 107.9087,
                'aliases' => ['kabupaten garut', 'kab garut', 'garut'],
            ],
            'Kabupaten Indramayu' => [
                'regency' => 'Kabupaten Indramayu',
                'district' => 'Indramayu',
                'lat' => -6.3276,
                'lng' => 108.3249,
                'aliases' => ['kabupaten indramayu', 'kab indramayu', 'indramayu'],
            ],
            'Kabupaten Karawang' => [
                'regency' => 'Kabupaten Karawang',
                'district' => 'Karawang',
                'lat' => -6.3227,
                'lng' => 107.3376,
                'aliases' => ['kabupaten karawang', 'kab karawang', 'karawang'],
            ],
            'Kabupaten Kuningan' => [
                'regency' => 'Kabupaten Kuningan',
                'district' => 'Kuningan',
                'lat' => -6.9759,
                'lng' => 108.4831,
                'aliases' => ['kabupaten kuningan', 'kab kuningan', 'kuningan'],
            ],
            'Kabupaten Majalengka' => [
                'regency' => 'Kabupaten Majalengka',
                'district' => 'Majalengka',
                'lat' => -6.8364,
                'lng' => 108.2279,
                'aliases' => ['kabupaten majalengka', 'kab majalengka', 'majalengka'],
            ],
            'Kabupaten Pangandaran' => [
                'regency' => 'Kabupaten Pangandaran',
                'district' => 'Parigi / Pangandaran',
                'lat' => -7.6868,
                'lng' => 108.6500,
                'aliases' => ['kabupaten pangandaran', 'kab pangandaran', 'pangandaran'],
            ],
            'Kabupaten Purwakarta' => [
                'regency' => 'Kabupaten Purwakarta',
                'district' => 'Purwakarta',
                'lat' => -6.5569,
                'lng' => 107.4439,
                'aliases' => ['kabupaten purwakarta', 'kab purwakarta', 'purwakarta', 'pwk'],
            ],
            'Kabupaten Subang' => [
                'regency' => 'Kabupaten Subang',
                'district' => 'Subang',
                'lat' => -6.5716,
                'lng' => 107.7587,
                'aliases' => ['kabupaten subang', 'kab subang', 'subang'],
            ],
            'Kabupaten Sumedang' => [
                'regency' => 'Kabupaten Sumedang',
                'district' => 'Sumedang / Jatinangor / Kiara Payung',
                'lat' => -6.8586,
                'lng' => 107.9201,
                'aliases' => ['kabupaten sumedang', 'kab sumedang', 'sumedang', 'jatinangor', 'kiara payung', 'kiarapayung'],
            ],
        ];
    }

    /**
     * Extract all matching Jawa Barat Kab/Kota entries from free-text wilayah + lokasi.
     *
     * @return list<array{regency: string, district: string, lat: float, lng: float}>
     */
    public function extractLocations(string $wilayah, string $lokasi = ''): array
    {
        $catalog = $this->catalog();
        $combined = trim($wilayah . ' ' . $lokasi);
        $normalized = $this->normalizeText($combined);

        if ($normalized === '') {
            return [[
                'regency' => 'Kota Bandung',
                'district' => 'Sekretariat Kwarda Jawa Barat',
                'lat' => -6.9025,
                'lng' => 107.6389,
            ]];
        }

        // Build flat list of [alias => regencyKey] sorted longest-first so specific phrases match before generic ones
        $aliasPairs = [];
        foreach ($catalog as $regencyKey => $info) {
            foreach ($info['aliases'] as $alias) {
                $aliasPairs[] = ['alias' => $alias, 'key' => $regencyKey];
            }
        }
        usort($aliasPairs, fn ($a, $b) => mb_strlen($b['alias']) <=> mb_strlen($a['alias']));

        $working = $normalized;
        $matchedKeys = [];

        foreach ($aliasPairs as $pair) {
            $pattern = '/(?<![a-z0-9])' . preg_quote($pair['alias'], '/') . '(?![a-z0-9])/u';
            if (preg_match($pattern, $working)) {
                $matchedKeys[$pair['key']] = true;
                // Mask matched span so e.g. "kab bandung barat" or "kota banjar" isn't matched again by "bandung" or "banjar"
                $working = (string) preg_replace($pattern, ' ', $working);
            }
        }

        if ($matchedKeys === [] && $this->isProvinceWide($normalized)) {
            return array_values(array_map(fn ($info) => [
                'regency' => $info['regency'],
                'district' => $info['district'],
                'lat' => $info['lat'],
                'lng' => $info['lng'],
            ], $catalog));
        }

        if ($matchedKeys === []) {
            return [[
                'regency' => 'Kota Bandung',
                'district' => 'Sekretariat Kwarda Jawa Barat',
                'lat' => -6.9025,
                'lng' => 107.6389,
            ]];
        }

        $results = [];
        foreach (array_keys($matchedKeys) as $key) {
            $info = $catalog[$key];
            $results[] = [
                'regency' => $info['regency'],
                'district' => $info['district'],
                'lat' => $info['lat'],
                'lng' => $info['lng'],
            ];
        }

        return $results;
    }

    private function normalizeText(string $text): string
    {
        $lower = mb_strtolower($text);
        $clean = preg_replace('/[.,;:()\[\]\/&|]+/u', ' ', $lower) ?? $lower;

        return trim((string) preg_replace('/\s+/u', ' ', $clean));
    }

    private function isProvinceWide(string $normalized): bool
    {
        foreach (['27 kwarcab', 'se jawa barat', 'se jabar', 'seluruh jawa barat', 'seluruh kwarcab'] as $phrase) {
            if (str_contains($normalized, $phrase)) {
                return true;
            }
        }

        return false;
    }
}
