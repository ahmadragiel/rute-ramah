<?php

namespace Tests\Feature;

use Tests\TestCase;

class MapPageTest extends TestCase
{
    public function test_map_configuration_defaults_to_depok_and_official_osm_tiles(): void
    {
        $config = config('map');

        $this->assertSame(-6.405031, $config['center']['lat']);
        $this->assertSame(106.817308, $config['center']['lng']);
        $this->assertTrue($config['center']['lat'] > -6.47 && $config['center']['lat'] < -6.28);
        $this->assertTrue($config['center']['lng'] > 106.70 && $config['center']['lng'] < 106.93);
        $this->assertSame(12, $config['zoom']);
        $this->assertSame(3, $config['min_zoom']);
        $this->assertSame('https://tile.openstreetmap.org/{z}/{x}/{y}.png', $config['tile']['url']);
        $this->assertStringContainsString('OpenStreetMap', $config['tile']['attribution']);
        $this->assertStringContainsString('https://www.openstreetmap.org/copyright', $config['tile']['attribution']);
        $this->assertSame(19, $config['tile']['max_zoom']);
    }

    public function test_map_page_renders_controls_loading_and_error_states(): void
    {
        $response = $this->get('/peta');

        $response->assertOk();
        $response->assertSee('data-map-root', false);
        $response->assertSee('data-map-canvas', false);
        $response->assertSee('data-map-loading', false);
        $response->assertSee('data-map-error', false);
        $response->assertSee('data-map-retry', false);
        $response->assertSee('data-map-control="zoom-out"', false);
        $response->assertSee('data-map-control="zoom-in"', false);
        $response->assertSee('data-map-control="reset"', false);
        $response->assertSee('data-map-control="location"', false);
        $response->assertSee('Memuat peta dasar...');
        $response->assertSee('Peta belum dapat dimuat.');
        $response->assertSee('Coba muat ulang peta');
        $response->assertSee('id="map-config"', false);
        $response->assertSee('https://www.openstreetmap.org/copyright', false);
        $response->assertSee('role="application"', false);
        $response->assertSee('aria-describedby="map-instructions"', false);
        $response->assertSee('id="map-instructions"', false);
        $response->assertDontSee('name="referrer"', false);
        $response->assertSee('data-layer-panel', false);
        $response->assertSee('data-layer-loading', false);
        $response->assertSee('data-layer-ready', false);
        $response->assertSee('data-layer-empty', false);
        $response->assertSee('data-layer-error', false);
        $response->assertSee('data-layer-retry', false);
        $response->assertSee('Memuat layer jalur pedestrian OSM dari database RuteRamah...');
        $response->assertSee('Belum ada segmen jalur pedestrian OSM di database.');
        $response->assertSee('Coba muat layer');
        $response->assertSee('data-feature-detail', false);
        $response->assertSee('data-feature-close', false);
        $response->assertSee('data-feature-name', false);
        $response->assertSee('data-feature-tags', false);
        $response->assertSee('data-feature-unknown', false);
        $response->assertSee('Detail objek OSM');
        $response->assertSee('Tag yang kosong tidak berarti fasilitas tidak ada.');
        $response->assertSee('Legenda membedakan jenis objek OSM, bukan menilai keamanan atau aksesibilitas jalur.');
        $response->assertSee('Data jalur OSM: © kontributor OpenStreetMap');
        $response->assertSee('lisensi ODbL');
        $response->assertSee('Trotoar');
        $response->assertSee('Penyeberangan');
        $response->assertSee('Jalur pejalan kaki');
        $response->assertSee('Area pedestrian');
        $response->assertSee('Tangga');
        $response->assertSee('Path untuk pejalan kaki');

        $mapConfig = $this->mapConfigFrom($response->getContent());

        $this->assertSame(-6.405031, $mapConfig['center']['lat']);
        $this->assertSame(106.817308, $mapConfig['center']['lng']);
        $this->assertSame('https://tile.openstreetmap.org/{z}/{x}/{y}.png', $mapConfig['tile']['url']);
    }

    public function test_map_configuration_exposes_read_only_data_endpoint_and_classification_styles(): void
    {
        $response = $this->get('/peta');

        $response->assertOk();

        $mapConfig = $this->mapConfigFrom($response->getContent());

        $this->assertSame('/api/segments', $mapConfig['data']['url']);
        $this->assertSame(500, $mapConfig['data']['default_limit']);
        $this->assertSame(2000, $mapConfig['data']['max_limit']);
        $this->assertSame('© kontributor OpenStreetMap', $mapConfig['data']['attribution']);
        $this->assertSame('ODbL 1.0', $mapConfig['data']['license']);
        $this->assertSame('https://www.openstreetmap.org/copyright', $mapConfig['data']['copyright_url']);
        $this->assertSame(
            ['sidewalk', 'crossing', 'footway', 'pedestrian', 'steps', 'path'],
            array_keys($mapConfig['data']['classifications'])
        );

        foreach ($mapConfig['data']['classifications'] as $classification) {
            $this->assertNotSame('', $classification['label']);
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $classification['color']);
            $this->assertGreaterThan(0, $classification['weight']);
            $this->assertArrayHasKey('dash_array', $classification);
        }
    }

    public function test_map_page_uses_configured_center_tile_provider_and_zoom_description(): void
    {
        config()->set('map.center.lat', -6.41);
        config()->set('map.center.lng', 106.81);
        config()->set('map.zoom', 13);
        config()->set('map.tile.url', 'https://tiles.example.test/{z}/{x}/{y}.png');
        config()->set('map.tile.attribution', '&copy; Example Maps');

        $response = $this->get('/peta');

        $response->assertOk();
        $response->assertSee('&copy; Example Maps', false);
        $response->assertSee('pada tingkat zoom 13');
        $response->assertDontSee('tile.openstreetmap.org', false);

        $mapConfig = $this->mapConfigFrom($response->getContent());

        $this->assertSame(-6.41, $mapConfig['center']['lat']);
        $this->assertSame(106.81, $mapConfig['center']['lng']);
        $this->assertSame(13, $mapConfig['zoom']);
        $this->assertSame('https://tiles.example.test/{z}/{x}/{y}.png', $mapConfig['tile']['url']);
    }

    public function test_map_page_renders_anonymous_report_form_and_configuration(): void
    {
        $response = $this->get('/peta');

        $response->assertOk();
        $response->assertSee('Laporkan Kondisi Jalur');
        $response->assertSee('data-report-root', false);
        $response->assertSee('data-report-open', false);
        $response->assertSee('data-report-dialog', false);
        $response->assertSee('data-report-form', false);
        $response->assertSee('data-report-success', false);
        $response->assertSee('data-report-discard', false);
        $response->assertSee('data-report-pick-bar', false);
        $response->assertSee('data-report-pick-map', false);
        $response->assertSee('data-report-use-location', false);
        $response->assertSee('data-report-latitude', false);
        $response->assertSee('data-report-longitude', false);
        $response->assertSee('data-report-segment-id', false);
        $response->assertSee('data-report-photo-list', false);
        $response->assertSee('name="website"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('name="category"', false);
        $response->assertSee('name="description"', false);
        $response->assertSee('name="observed_at"', false);
        $response->assertSee('name="photos[]"', false);
        $response->assertSee('name="consent"', false);
        $response->assertSee('id="report-config"', false);
        $response->assertSee('Pilih kategori');
        $response->assertSee('Trotoar terhalang');
        $response->assertSee('Permukaan jalur rusak');
        $response->assertSee('Ramp tidak ada');
        $response->assertSee('Penyeberangan berbahaya');
        $response->assertSee('Ubin pemandu tidak ada');
        $response->assertSee('Kondisi lain');
        $response->assertSee('Tanggal observasi');
        $response->assertSee('Maksimal 3 foto');
        $response->assertSee('tidak otomatis menjadi verifikasi resmi');

        $reportConfig = $this->reportConfigFrom($response->getContent());

        $this->assertSame('/laporan', $reportConfig['endpoint']);
        $this->assertSame(3, $reportConfig['max_photos']);
        $this->assertSame(5 * 1024 * 1024, $reportConfig['max_photo_bytes']);
        $this->assertSame(
            ['blocked_sidewalk', 'damaged_surface', 'missing_ramp', 'dangerous_crossing', 'missing_tactile_paving', 'other'],
            array_column($reportConfig['categories'], 'value')
        );
        $this->assertSame(now()->toDateString(), $reportConfig['today']);

        foreach ($reportConfig['categories'] as $category) {
            $this->assertNotSame('', $category['label']);
            $this->assertNotSame('', $category['description']);
        }
    }

    private function mapConfigFrom(string $html): array
    {
        $matched = preg_match('/<script type="application\/json" id="map-config">(.*?)<\/script>/s', $html, $matches);

        $this->assertSame(1, $matched, 'Map configuration script was not found.');
        $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($decoded);

        return $decoded;
    }

    private function reportConfigFrom(string $html): array
    {
        $matched = preg_match('/<script type="application\/json" id="report-config">(.*?)<\/script>/s', $html, $matches);

        $this->assertSame(1, $matched, 'Report configuration script was not found.');
        $decoded = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);

        $this->assertIsArray($decoded);

        return $decoded;
    }
}
