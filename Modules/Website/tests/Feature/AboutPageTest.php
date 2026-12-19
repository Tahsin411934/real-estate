<?php

namespace Modules\Website\Tests\Feature;

use Tests\TestCase;

class AboutPageTest extends TestCase
{
    public function test_about_page_renders_public_navigation_and_contact_details(): void
    {
        $this->get(route('website.about'))
            ->assertOk()
            ->assertSee('About BuildSelf | Financial Transparency and Smart Technology')
            ->assertSee('Our Commitment')
            ->assertSee('lpzEd8gpWVM')
            ->assertSee('01711-796046')
            ->assertSee('buildselfbd@gmail.com')
            ->assertSee(route('website.projects.index'))
            ->assertDontSee('1,200+');
    }
}
