<?php

namespace Modules\Website\Tests\Feature;

use Modules\AccessControl\Models\User;
use Modules\AccessControl\Services\AdminAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Projects\Database\Seeders\ProjectsDatabaseSeeder;
use Tests\TestCase;

class ProjectShowcaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_details_and_images_share_the_publication_rules(): void
    {
        Storage::fake('local');
        $this->seed(ProjectsDatabaseSeeder::class);
        $project = DB::table('projects')->where('code', 'DEMO-OASIS')->first();
        $image = DB::table('project_images')->where('project_id', $project->id)->where('is_cover', true)->first();
        $details = route('website.projects.show', $project->slug);
        $photo = route('website.projects.image', [$project->slug, $image->id]);
        $listing = route('website.projects.index');

        $this->get('/')->assertOk()->assertSee('The Urban Oasis')->assertSee('Shobuj Terraces')->assertSee($photo)->assertSee($listing);
        $this->get($listing)->assertOk()->assertSee('Our Projects')->assertSee($details);
        $this->get($listing.'?status=ongoing')->assertOk()->assertSee($details)->assertSee('Ongoing (2)');
        $this->get($listing.'?status=upcoming')->assertOk()->assertDontSee('href="'.$details.'"', false)->assertSee('Upcoming (0)');
        $this->get($listing.'?status=invalid')->assertNotFound();
        $this->get($details)->assertOk()->assertSee('Gallery')->assertSee($photo)->assertSee($listing);
        $imageResponse = $this->get($photo)->assertOk()->assertHeader('ETag');
        $this->get($photo, ['If-None-Match' => $imageResponse->headers->get('ETag')])->assertStatus(304);
        DB::table('projects')->where('id', $project->id)->update(['public_details' => json_encode([
            'headline' => 'A considered residential concept',
            'concept' => true,
            'overview' => ['An overview stored in the database.'],
            'highlights' => ['Planted balcony concept'],
        ])]);
        $this->get($details)->assertOk()->assertSee('A considered residential concept')
            ->assertSee('An overview stored in the database.')->assertSee('Project specifications')
            ->assertSee('Planted balcony concept')->assertSee('Sample project information')
            ->assertSee('Send an enquiry');

        DB::table('projects')->where('id', $project->id)->update(['published_at' => null]);

        $this->get('/')->assertOk()->assertDontSee('The Urban Oasis');
        $this->get($listing)->assertOk()->assertDontSee('The Urban Oasis')->assertSee('Shobuj Terraces');
        $this->get($details)->assertNotFound();
        $this->get($photo)->assertNotFound();
    }

    public function test_all_projects_paginates_beyond_the_homepage_selection(): void
    {
        foreach (range(1, 13) as $number) {
            $id = DB::table('projects')->insertGetId([
                'code' => 'PUBLIC-'.$number,
                'name' => 'Showcase Development '.$number,
                'slug' => 'showcase-development-'.$number,
                'status' => 'active',
                'published_at' => now()->utc(),
            ]);
            DB::table('project_images')->insert([
                'project_id' => $id,
                'path' => 'projects/example-'.$number.'.jpg',
                'is_cover' => true,
            ]);
        }

        $lastProjectLink = 'href="'.route('website.projects.show', 'showcase-development-1').'"';
        $this->get('/')->assertOk()->assertDontSee($lastProjectLink, false);
        $this->get('/projects')->assertOk()->assertDontSee($lastProjectLink, false)->assertSee('/projects?page=2');
        $this->get('/projects?page=2')->assertOk()->assertSee($lastProjectLink, false);
    }

    public function test_publish_requires_a_cover_and_rejected_uploads_are_rolled_back(): void
    {
        Storage::fake('local');
        Gate::before(fn (User $user) => true);
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->foreignId('actor_user_id');
            $table->foreignId('project_id');
            $table->string('action');
            $table->string('subject_type');
            $table->foreignId('subject_id');
        });
        $this->actingAs(User::factory()->create());

        $fields = [
            'code' => 'UPLOAD-DEMO',
            'name' => 'Upload Demo',
            'slug' => 'upload-demo',
            'status' => 'active',
            'publish' => '1',
        ];
        $photo = fn () => UploadedFile::fake()->createWithContent(
            'project.jpg',
            file_get_contents(base_path('Modules/Projects/database/seeders/images/urban-oasis-exterior.jpg')),
        );

        $this->post(route('admin.projects.store'), $fields + ['images' => [$photo()]], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('cover');
        $this->assertDatabaseMissing('projects', ['code' => 'UPLOAD-DEMO']);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->post(route('admin.projects.store'), $fields + [
            'images' => [$photo(), $photo()],
            'cover' => 'new:1',
        ], ['Accept' => 'application/json'])->assertCreated();

        $project = DB::table('projects')->where('code', 'UPLOAD-DEMO')->first();
        $cover = DB::table('project_images')->where('project_id', $project->id)->where('is_cover', true)->first();
        $this->assertSame(2, (int) $cover->sort_order);
        $this->assertCount(2, Storage::disk('local')->allFiles());
        $this->get(route('website.projects.show', $project->slug))->assertOk();

        $this->mock(AdminAccess::class)
            ->shouldReceive('visibleProjects')->twice()
            ->andReturnUsing(fn () => DB::table('projects'));
        $edit = $this->getJson(route('admin.projects.edit', $project->id))->assertOk()->json();
        $first = $edit['images'][0]['id'];

        $this->post(route('admin.projects.update', $project->id), $fields + [
            '_method' => 'PATCH',
            'version' => $edit['version'],
            'cover' => 'existing:'.$first,
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertDatabaseHas('project_images', ['id' => $first, 'is_cover' => true]);
        $this->assertDatabaseHas('project_images', ['id' => $cover->id, 'is_cover' => null]);
    }
}
