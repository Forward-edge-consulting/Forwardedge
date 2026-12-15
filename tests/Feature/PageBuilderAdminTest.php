<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\Form;
use App\Models\Page;
use App\Models\User;
use App\Support\PageBlueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageBuilderAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function page(array $overrides = []): Page
    {
        return Page::create(array_merge(['title' => 'Test page', 'slug' => 'test-page', 'status' => 'published'], $overrides));
    }

    public function test_a_page_cannot_take_a_slug_the_site_already_uses(): void
    {
        $this->actingAs($this->admin())
            ->post(route('pb.pages.store'), ['title' => 'Events', 'slug' => 'events', 'status' => 'draft', 'template' => 'blank'])
            ->assertSessionHasErrors('slug');

        $this->assertSame(0, Page::count());
    }

    public function test_every_block_type_has_a_style_list_and_none_is_dead(): void
    {
        $variants = PageBlueprint::variants();

        foreach (PageBlueprint::allowedTypes() as $type) {
            $this->assertNotEmpty($variants[$type] ?? [], "{$type} has no styles");
            $this->assertNotEmpty(PageBlueprint::rulesFor($type), "{$type} has no rules");
        }
        $this->assertSame(['_' => ['prohibited']], PageBlueprint::rulesFor('how_it_works'));
    }

    public function test_the_editor_and_pages_list_open_and_link_drafts_to_the_admin_preview(): void
    {
        $draft = $this->page(['status' => 'draft']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('pb.blocks', $draft))->assertOk()
            ->assertSee('Preview draft')->assertSee(route('pb.blocks.preview', $draft), false);
        $this->actingAs($admin)->get(route('pb.pages'))->assertOk()
            ->assertSee(route('pb.blocks.preview', $draft), false);
    }

    public function test_duplicating_a_block_copies_its_image_so_deleting_one_keeps_the_other(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('blocks/page_header/original.jpg', 'img');
        $page = $this->page();
        $block = $page->blocks()->create([
            'type' => 'page_header', 'data' => ['title' => 'Hi', 'image' => 'blocks/page_header/original.jpg'],
            'order' => 10, 'is_published' => true,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('pb.blocks.clone', $block))->assertOk();

        $copy = Block::where('page_id', $page->id)->where('id', '!=', $block->id)->firstOrFail();
        $this->assertNotSame($block->data['image'], $copy->data['image']);
        Storage::disk('public')->assertExists($copy->data['image']);

        $this->actingAs($admin)->deleteJson(route('pb.blocks.destroy', $copy))->assertOk();
        Storage::disk('public')->assertExists('blocks/page_header/original.jpg');
    }

    public function test_deleting_a_page_removes_its_uploaded_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('blocks/page_header/a.jpg', 'img');
        $page = $this->page();
        $page->blocks()->create(['type' => 'page_header', 'data' => ['title' => 'Hi', 'image' => 'blocks/page_header/a.jpg'], 'order' => 10, 'is_published' => true]);

        $this->actingAs($this->admin())->delete(route('pb.pages.destroy', $page))->assertRedirect();

        Storage::disk('public')->assertMissing('blocks/page_header/a.jpg');
    }

    public function test_toggling_publication_returns_the_updated_block_to_the_editor(): void
    {
        $block = $this->page()->blocks()->create([
            'type' => 'page_header', 'data' => ['title' => 'Heading'], 'order' => 10, 'is_published' => true,
        ]);

        $this->actingAs($this->admin())->postJson(route('pb.blocks.publish', $block), ['is_published' => false])
            ->assertOk()->assertJsonPath('block.id', $block->id)->assertJsonPath('block.is_published', false);
        $this->assertFalse($block->fresh()->is_published);
    }

    public function test_a_form_block_saves_its_uploaded_photo_and_keeps_it_when_text_is_edited(): void
    {
        $disk = Storage::fake('public');
        $form = Form::create(['name' => 'Request a corporate invoice', 'status' => 'open']);
        $block = $this->page()->blocks()->create([
            'type' => 'form', 'data' => ['form_id' => $form->id, 'anchor' => 'corporate'],
            'order' => 10, 'is_published' => true,
        ]);
        $this->actingAs($this->admin());
        $data = ['form_id' => $form->id, 'anchor' => 'corporate', 'image_alt' => 'Colleagues reviewing paperwork', 'image_side' => 'left'];
        $route = route('pb.blocks.update', $block);

        $this->withHeader('Accept', 'application/json')->put($route, [
            'type' => 'form', 'data' => $data + ['image' => UploadedFile::fake()->create('invalid.txt')],
        ])->assertUnprocessable()->assertJsonValidationErrors('data.image');

        $this->put($route, [
            'type' => 'form',
            'data' => $data + ['image' => new UploadedFile(database_path('seeders/images/cybersecurity-for-business/corporate.jpg'), 'corporate.jpg', test: true)],
        ])->assertOk();

        $image = $block->fresh()->data['image'];
        $disk->assertExists($image);

        $this->putJson($route, ['type' => 'form', 'data' => $data + ['title' => 'Invoice request']])->assertOk();
        $this->assertSame($image, $block->fresh()->data['image']);
        $this->assertSame('corporate', $block->fresh()->data['anchor']);
        $disk->assertExists($image);
    }
}
