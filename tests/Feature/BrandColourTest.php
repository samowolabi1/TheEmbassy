<?php

namespace Tests\Feature;

use App\Support\Colour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandColourTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_accent_gets_its_own_deep_and_light_gold_without_browser_maths(): void
    {
        $this->assertSame('#000000', Colour::mix('#ffffff', '#000000', 1));
        $this->assertSame('#808080', Colour::mix('#fff', '#000', 0.5));
        $this->assertSame('#not-a-colour', Colour::mix('#not-a-colour', '#000', 0.5));

        config(['church.brand.colors.gold' => '#3366cc']);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('--gold: #3366cc;', $html);
        $this->assertStringContainsString('--gold-deep: #2c58af;', $html);
        $this->assertStringNotContainsString('color-mix', $html);
    }
}
