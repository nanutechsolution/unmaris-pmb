<?php

namespace App\Services;

use App\Models\WilayahDistrict;
use App\Models\WilayahProvince;
use App\Models\WilayahRegency;
use App\Models\WilayahVillage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Master data wilayah Indonesia (provinsi -> kabupaten/kota -> kecamatan ->
 * desa/kelurahan) yang disinkronisasi dari sumber API eksternal.
 *
 * Sumber utama adalah wilayah.id (https://wilayah.id/api) dan fallback-nya
 * adalah emsifa (https://www.emsifa.com/api-wilayah-indonesia/v2). Semua data
 * ditampung di database lokal agar dropdown form tidak pernah memanggil API
 * dari browser.
 */
class WilayahService
{
    public const SOURCE_WILAYAH = 'wilayah';

    public const SOURCE_EMSIFA = 'emsifa';

    protected const SOURCES = [
        self::SOURCE_WILAYAH => 'https://wilayah.id/api',
        self::SOURCE_EMSIFA => 'https://www.emsifa.com/api-wilayah-indonesia/v2',
    ];

    public function __construct() {}

    /**
     * @return array<int, string>
     */
    public function sources(): array
    {
        return array_keys(self::SOURCES);
    }

    public function source(?string $source = null): string
    {
        $resolved = strtolower(trim((string) ($source ?? config('pmb.wilayah.source', self::SOURCE_WILAYAH))));

        if (! in_array($resolved, array_keys(self::SOURCES), true)) {
            throw new RuntimeException('Sumber data wilayah tidak valid. Gunakan wilayah atau emsifa.');
        }

        return $resolved;
    }

    public function fallbackSource(): string
    {
        return (string) config('pmb.wilayah.fallback_source', self::SOURCE_EMSIFA);
    }

    protected function timeoutSeconds(): int
    {
        return (int) config('pmb.wilayah.timeout_seconds', 30);
    }

    public function baseUrl(string $source = self::SOURCE_WILAYAH): string
    {
        return self::SOURCES[$this->source($source)];
    }

    /**
     * @return array<int, array{code: string|null, name: string|null, postal_code: string|null}>
     */
    public function provinces(string $source = self::SOURCE_WILAYAH): array
    {
        return $this->fetch($source, '/provinces.json', ['code', 'name']);
    }

    /**
     * @return array<int, array{code: string|null, name: string|null}>
     */
    public function regencies(string $provinceCode, string $source = self::SOURCE_WILAYAH): array
    {
        return $this->fetch($source, '/regencies/'.$provinceCode.'.json', ['code', 'name']);
    }

    /**
     * @return array<int, array{code: string|null, name: string|null}>
     */
    public function districts(string $regencyCode, string $source = self::SOURCE_WILAYAH): array
    {
        return $this->fetch($source, '/districts/'.$regencyCode.'.json', ['code', 'name']);
    }

    /**
     * @return array<int, array{code: string, name: string, postal_code: ?string}>
     */
    public function villages(string $districtCode, string $source = self::SOURCE_WILAYAH): array
    {
        $rows = $this->fetch($source, '/villages/'.$districtCode.'.json', ['code', 'name', 'postal_code']);

        return collect($rows)->map(function (array $row) {
            $postalCode = $row['postal_code'] ?? null;

            return [
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'postal_code' => ($postalCode === null || $postalCode === '') ? null : (string) $postalCode,
            ];
        })->all();
    }

    /**
     * Full master data sync: provinsi -> kabupaten/kota -> kecamatan ->
     * desa/kelurahan (termasuk kode pos). Idempotent, aman dijalankan berulang.
     *
     * @return array{provinces: int, regencies: int, districts: int, villages: int}
     */
    public function sync(string $source = self::SOURCE_WILAYAH): array
    {
        $source = $this->source($source);

        $provinces = $this->provinces($source);
        foreach ($provinces as $row) {
            WilayahProvince::query()->updateOrCreate(['code' => $row['code']], ['name' => $row['name']]);
        }

        $regencies = 0;
        foreach (WilayahProvince::query()->orderBy('code')->get() as $province) {
            foreach ($this->regencies($province->code, $source) as $row) {
                WilayahRegency::query()->updateOrCreate(
                    ['code' => $row['code']],
                    ['province_code' => $province->code, 'name' => $row['name']],
                );
                $regencies++;
            }
        }

        $districts = 0;
        foreach (WilayahRegency::query()->orderBy('code')->get() as $regency) {
            foreach ($this->districts($regency->code, $source) as $row) {
                WilayahDistrict::query()->updateOrCreate(
                    ['code' => $row['code']],
                    ['regency_code' => $regency->code, 'name' => $row['name']],
                );
                $districts++;
            }
        }

        $villages = 0;
        foreach (WilayahDistrict::query()->orderBy('code')->get() as $district) {
            foreach ($this->villages($district->code, $source) as $row) {
                WilayahVillage::query()->updateOrCreate(
                    ['code' => $row['code']],
                    [
                        'district_code' => $district->code,
                        'name' => $row['name'],
                        'postal_code' => $row['postal_code'],
                    ],
                );
                $villages++;
            }
        }

        return [
            'provinces' => count($provinces),
            'regencies' => $regencies,
            'districts' => $districts,
            'villages' => $villages,
        ];
    }

    /**
     * Refresh the kode pos pada desa/kelurahan yang sudah ada di data lokal.
     */
    public function syncPostalCodes(string $source = self::SOURCE_WILAYAH): int
    {
        $source = $this->source($source);
        $updated = 0;

        foreach (WilayahDistrict::query()->orderBy('code')->get() as $district) {
            foreach ($this->villages($district->code, $source) as $row) {
                $village = WilayahVillage::query()->where('code', $row['code'])->first();

                if ($village === null) {
                    continue;
                }

                if ((string) ($village->postal_code ?? '') !== (string) ($row['postal_code'] ?? '')) {
                    $village->forceFill(['postal_code' => $row['postal_code']])->save();
                    $updated++;
                }
            }
        }

        return $updated;
    }

    public function findVillageByName(?string $name): ?WilayahVillage
    {
        if ($name === null || $name === '') {
            return null;
        }

        return WilayahVillage::query()->where('name', $name)->first();
    }

    public function resolvePostalCode(?string $villageName): ?string
    {
        return $this->findVillageByName($villageName)?->postal_code;
    }

    /**
     * @param  array<int|string, string>  $columns
     * @return array<int, array<string, string|null>>
     */
    protected function fetch(string $source, string $path, array $columns): array
    {
        $response = Http::baseUrl($this->baseUrl($source))
            ->timeout($this->timeoutSeconds())
            ->get($path);

        if ($response->failed()) {
            return $this->fetchWithFallback($source, $path, $columns);
        }

        $data = $response->json('data');

        if (! is_array($data)) {
            throw new RuntimeException('Respons dari sumber data wilayah tidak valid.');
        }

        return collect($data)
            ->map(function (array $row) use ($columns) {
                $item = [];

                foreach ($columns as $column) {
                    $item[$column] = $row[$column] ?? null;
                }

                return $item;
            })
            ->all();
    }

    protected function fetchWithFallback(string $source, string $path, array $columns): array
    {
        $fallback = $this->fallbackSource();

        if ($source === $fallback) {
            throw new RuntimeException('Data wilayah gagal dimuat dari sumber '.$source.' ('.$path.').');
        }

        return $this->fetch($fallback, $path, $columns);
    }
}
