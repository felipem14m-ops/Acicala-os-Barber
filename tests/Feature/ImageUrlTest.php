<?php

namespace Tests\Feature;

use App\Services\ImageStorage;
use Tests\TestCase;

class ImageUrlTest extends TestCase
{
    public function test_image_url_uses_the_current_request_host_instead_of_app_url(): void
    {
        config(['app.url' => 'https://tunel-viejo.example.com']);

        $this->get('http://barberia.test/');

        $this->assertSame('http://barberia.test/storage/barbers/foto.png', ImageStorage::url('barbers/foto.png'));
    }

    public function test_image_url_is_null_without_a_path(): void
    {
        $this->assertNull(ImageStorage::url(null));
    }
}
