<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Models\Chapter;
use App\Models\ExamLevel;
use App\Models\LearningMaterial;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LearningMaterialTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected string $seeder = RolesAndPermissionsSeeder::class;

    private User $manager;

    private User $student;

    private Subject $subject;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->manager = User::factory()->create()->assignRole(RoleName::ContentManager->value);
        $this->student = User::factory()->create()->assignRole(RoleName::Student->value);
        $this->subject = Subject::factory()->create(['name' => 'Public Affairs']);
        $this->subject->examLevels()->attach(ExamLevel::factory()->create());
        $this->topic = Topic::factory()->for(Chapter::factory()->for($this->subject))->create(['name' => 'Federalism']);
    }

    public function test_a_manager_uploads_publishes_and_a_student_reads_it(): void
    {
        $this->actingAs($this->manager)->post('/admin/learning-materials', [
            'title' => 'संघीयता नोट', 'placement' => "topic:{$this->topic->id}", 'content' => 'Three tiers of government.',
            'file' => $this->pdf('नोट.pdf'),
        ])->assertSessionHasNoErrors();

        $material = LearningMaterial::sole();
        $this->assertSame([$this->subject->id, $this->topic->chapter_id, $this->topic->id], [$material->subject_id, $material->chapter_id, $material->topic_id]);
        $this->assertSame('नोट.pdf', $material->file_name);
        $this->assertNotSame('', $material->slug);
        Storage::disk('local')->assertExists($material->file_path);
        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}")->assertNotFound();

        $this->actingAs($this->manager)->post("/admin/learning-materials/{$material->id}/publication")->assertSessionHasNoErrors();

        $this->actingAs($this->student)->get('/student/learning-materials')->assertSee('संघीयता नोट');
        $this->actingAs($this->student)->get("/student/topics/{$this->topic->id}")->assertSee('संघीयता नोट');
        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}")
            ->assertSee('Three tiers of government.')->assertDontSee($material->file_path);
        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}/file")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff');
        $response = $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}/file?download=1");
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_only_real_pdf_files_are_accepted(): void
    {
        $data = ['title' => 'Note', 'placement' => "subject:{$this->subject->id}"];

        $this->actingAs($this->manager)->post('/admin/learning-materials', $data + ['file' => UploadedFile::fake()->createWithContent('page.html', '<script></script>')])
            ->assertSessionHasErrors('file');
        $this->actingAs($this->manager)->post('/admin/learning-materials', $data + ['file' => UploadedFile::fake()->createWithContent('fake.pdf', '<script></script>')])
            ->assertSessionHasErrors('file');
        $this->actingAs($this->manager)->post('/admin/learning-materials', ['title' => 'Note', 'placement' => 'topic:999999'])
            ->assertSessionHasErrors('placement');

        $this->assertSame(0, LearningMaterial::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_published_material_must_be_unpublished_before_it_changes(): void
    {
        $material = $this->material(ContentStatus::Published);
        $data = ['title' => 'Changed', 'placement' => "subject:{$this->subject->id}"];

        $this->actingAs($this->manager)->put("/admin/learning-materials/{$material->id}", $data)->assertSessionHasErrors('status');
        $this->assertSame($material->title, $material->fresh()->title);

        $this->actingAs($this->manager)->delete("/admin/learning-materials/{$material->id}/publication");
        $this->actingAs($this->manager)->put("/admin/learning-materials/{$material->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame('Changed', $material->fresh()->title);
    }

    public function test_replacing_a_file_removes_the_old_one(): void
    {
        $data = ['title' => 'Note', 'placement' => "subject:{$this->subject->id}"];
        $this->actingAs($this->manager)->post('/admin/learning-materials', $data + ['file' => $this->pdf('first.pdf')]);
        $material = LearningMaterial::sole();
        $old = $material->file_path;

        $this->actingAs($this->manager)->put("/admin/learning-materials/{$material->id}", $data + ['file' => $this->pdf('second.pdf')]);

        $this->assertSame('second.pdf', $material->fresh()->file_name);
        Storage::disk('local')->assertMissing($old);
    }

    public function test_an_empty_material_cannot_be_published(): void
    {
        $material = $this->material(ContentStatus::Draft, ['content' => null]);

        $this->actingAs($this->manager)->post("/admin/learning-materials/{$material->id}/publication")->assertSessionHasErrors('status');

        $this->assertSame(ContentStatus::Draft, $material->fresh()->status);
    }

    public function test_archiving_hides_it_and_restoring_brings_back_a_draft(): void
    {
        $material = $this->material(ContentStatus::Published);

        $this->actingAs($this->manager)->post("/admin/learning-materials/{$material->id}/archive");

        $this->assertSoftDeleted($material);
        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}")->assertNotFound();
        $this->actingAs($this->manager)->get('/admin/learning-materials?status=archived')->assertSee($material->title);

        $this->actingAs($this->manager)->delete("/admin/learning-materials/{$material->id}/archive");

        $this->assertNotSoftDeleted($material);
        $this->assertSame(ContentStatus::Draft, $material->fresh()->status);
    }

    /**
     * @return array<string, array{RoleName}>
     */
    public static function outsiders(): array
    {
        return ['student' => [RoleName::Student], 'question manager' => [RoleName::QuestionManager], 'reviewer' => [RoleName::Reviewer]];
    }

    #[DataProvider('outsiders')]
    public function test_others_cannot_manage_materials(RoleName $role): void
    {
        $user = User::factory()->create()->assignRole($role->value);
        $material = $this->material(ContentStatus::Draft);

        $this->actingAs($user)->get('/admin/learning-materials')->assertForbidden();
        $this->actingAs($user)->post('/admin/learning-materials', ['title' => 'Note', 'placement' => "subject:{$this->subject->id}"])->assertForbidden();
        $this->actingAs($user)->put("/admin/learning-materials/{$material->id}", ['title' => 'Note', 'placement' => "subject:{$this->subject->id}"])->assertForbidden();
        $this->actingAs($user)->post("/admin/learning-materials/{$material->id}/publication")->assertForbidden();
        $this->actingAs($user)->get("/admin/learning-materials/{$material->id}/file")->assertForbidden();
    }

    public function test_an_inactive_topic_hides_its_material_and_a_bookmark_keeps_no_title(): void
    {
        $material = $this->material(ContentStatus::Published, ['title' => 'Hidden soon', 'topic_id' => $this->topic->id]);
        $this->actingAs($this->student)->post("/student/bookmarks/materials/{$material->id}");
        $this->actingAs($this->student)->get('/student/bookmarks')->assertSee('Hidden soon');

        $this->topic->forceFill(['status' => 'inactive'])->save();

        $this->actingAs($this->student)->get('/student/bookmarks')->assertSee('no longer available')->assertDontSee('Hidden soon');
        $this->actingAs($this->student)->get('/student/learning-materials')->assertDontSee('Hidden soon');
        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}/file")->assertNotFound();
        $this->actingAs($this->student)->post("/student/bookmarks/materials/{$material->id}")->assertNotFound();
        $this->actingAs($this->student)->delete("/student/bookmarks/materials/{$material->id}");
        $this->assertSame(0, $this->student->bookmarks()->count());
    }

    public function test_material_text_is_escaped(): void
    {
        $material = $this->material(ContentStatus::Published, ['content' => '<script>alert(1)</script>']);

        $this->actingAs($this->student)->get("/student/learning-materials/{$material->id}")
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function material(ContentStatus $status, array $attributes = []): LearningMaterial
    {
        $material = LearningMaterial::factory()->for($this->subject)->create($attributes);
        $material->forceFill(['status' => $status])->save();

        return $material;
    }
}
