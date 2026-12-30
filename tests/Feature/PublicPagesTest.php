<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_homepage_shows_identity_and_primary_call_to_action(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('RuteRamah');
        $response->assertSee('Jalur pedestrian yang lebih ramah untuk setiap langkah.');
        $response->assertSee('Buka halaman peta');
    }

    public function test_homepage_has_accessible_landmarks_and_mobile_navigation_controls(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('<html lang="id">', false);
        $response->assertSee('Lewati ke konten utama');
        $response->assertSee('id="konten"', false);
        $response->assertSee('aria-label="Navigasi utama"', false);
        $response->assertSee('aria-label="Navigasi mobile"', false);
        $response->assertSee('aria-controls="mobile-navigation"', false);
        $response->assertSee('aria-expanded="false"', false);
    }

    public function test_map_page_explains_osm_layer_and_unverified_accessibility_data(): void
    {
        $response = $this->get('/peta');

        $response->assertOk();
        $response->assertSee('Peta jalur pedestrian Kota Depok.');
        $response->assertSee('Peta dasar aktif. Data jalur OSM berasal dari komunitas.');
        $response->assertSee('belum diverifikasi RuteRamah');
        $response->assertSee('bukan penilaian aman atau ramah kursi roda');
        $response->assertSee('tidak dikirim atau disimpan di server');
        $response->assertSee('ODbL');
        $response->assertSee('https://www.openstreetmap.org/copyright', false);
        $response->assertSee('aria-current="page"', false);
    }

    public function test_named_routes_resolve_to_expected_paths(): void
    {
        $this->assertSame(url('/'), route('home'));
        $this->assertSame(url('/peta'), route('map.index'));
    }
}
