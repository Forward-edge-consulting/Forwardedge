<?php

namespace Tests\Feature;

use App\Mail\BuilderFormAutoReply;
use App\Mail\EventSeatConfirmed;
use App\Mail\FormSubmissionNotification;
use App\Models\Event;
use App\Models\EventOrder;
use App\Models\Form;
use App\Models\Page;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CybersecurityForBusinessPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CybersecurityForBusinessSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $photoDir;

    protected function setUp(): void
    {
        parent::setUp();
        // A private, empty photo folder, so the real one (with the approved photo) is never touched.
        $this->photoDir = sys_get_temp_dir() . '/fe-seed-' . uniqid();
        mkdir($this->photoDir);
        config(['seeders.cybersecurity_photo_dir' => $this->photoDir]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->photoDir . '/*') ?: []);
        @rmdir($this->photoDir);
        parent::tearDown();
    }

    public function test_it_builds_a_linked_draft_event_and_page_that_render_once_published(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00'));
        config(['services.paystack.secret' => 'sk_test_x']);
        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $event = Event::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();

        $this->assertSame('draft', $event->status);
        $this->assertSame('draft', $page->status);
        $this->assertSame($event->id, $page->pageable_id);
        $this->assertSame('register', $event->cta_type);
        $this->assertSame(7500000, $event->feeKobo());
        $this->assertSame($event->cta_form_id, Form::where('slug', 'cybersecurity-training-registration')->value('id'));
        $this->assertSame('2027-01-12', $event->start_date->toDateString());
        $this->assertSame('2027-01-14', $event->end_date->toDateString());
        $this->assertSame(15, $page->blocks()->count());
        $this->assertSame(['page_header', 'event_facts', 'feature_grid', 'rich_text', 'feature_grid', 'rich_text', 'rich_text', 'rich_text', 'cta_band', 'feature_grid', 'event_registration', 'form', 'faq_list', 'contact_info', 'cta_band'], $page->blocks()->pluck('type')->all());
        $this->get('/cybersecurity-for-business')->assertNotFound();

        $page->update(['status' => 'published']);
        $this->get('/cybersecurity-for-business')->assertOk()
            ->assertSee('Registration for this event is not open yet.')
            ->assertDontSee('data-event-countdown', false)
            ->assertDontSee(route('events.register.submit', $event->slug));
        $event->update(['status' => 'published']);
        $this->get('/cybersecurity-for-business')->assertOk()
            ->assertSee('fe-page-builder fe-training-sales', false)
            ->assertSee('frontend/assets/css/cybersecurity-training.css', false)
            ->assertSee('frontend/assets/js/cybersecurity-training.js', false)
            ->assertSee('<h1>Cybersecurity for Business</h1>', false)
            ->assertSee('12–14 January 2027 · Lagos and online')
            ->assertSee('Three days of practical training to help your team spot AI-enabled fraud')
            ->assertSee('data-event-countdown="2027-01-12T10:00:00+01:00"', false)
            ->assertSee('Request Corporate Invoice')
            ->assertSee('id="register"', false)
            ->assertSee('id="corporate"', false)
            ->assertSeeInOrder(['id="register"', 'href="#corporate"', 'id="corporate"'], false)
            ->assertSee('₦75,000')
            ->assertSee('Iwaya Road, 58 Iwaya Rd, Yaba, Lagos State or online')
            ->assertSee('Hybrid, instructor-led training.')
            ->assertSee('Attend in person in Lagos or join online.')
            ->assertSee('Continue to pay by bank transfer')
            ->assertSee('name="answers[email]"', false)
            ->assertDontSee('[Insert');

        $this->assertNull($event->thumbnail, 'no site image is reused when no photo is supplied');
        $this->assertSame(0, $page->blocks()->get()->filter(fn ($b) => !empty($b->data['image']))->count());

        $this->travelTo(Carbon::parse('2027-01-12 08:59:59', 'UTC'));
        $this->get($page->url)->assertOk()->assertSee('<dd data-countdown-seconds="1">01</dd>', false);
        $this->travelTo(Carbon::parse('2027-01-12 09:00:00', 'UTC'));
        $this->get($page->url)->assertOk()->assertDontSee('data-event-countdown', false);
    }

    public function test_supplied_photos_are_used_in_the_page_and_event(): void
    {
        Storage::fake('public');
        $dir = $this->photoDir;
        file_put_contents($dir . '/hero.jpg', 'fake-jpg-bytes');
        file_put_contents($dir . '/hero-lagos-workshop.jpg', 'hero-lagos-workshop-bytes');
        file_put_contents($dir . '/day2.png', 'fake-png-bytes');
        file_put_contents($dir . '/corporate.jpg', 'corporate-photo-bytes');
        file_put_contents($dir . '/photos.json', json_encode(['hero' => 'Trainer speaking to a group', 'hero-lagos-workshop' => 'A Lagos team reviewing a laptop', 'day2' => 'A server room']));

        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $event = Event::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $hero = Page::where('slug', 'cybersecurity-for-business')->firstOrFail()->blocks()->first()->data;

        $this->assertSame('blocks/page_header/cybersecurity-for-business-hero-2027.jpg', $hero['image']);
        $this->assertSame('blocks/page_header/slides/cybersecurity-for-business-hero-lagos-workshop-2027.jpg', $hero['slide_image']);
        $this->assertSame('Trainer speaking to a group', $hero['image_alt']);
        $this->assertSame('A Lagos team reviewing a laptop', $hero['slide_image_alt']);
        $this->assertSame('events/thumbnails/cybersecurity-for-business-hero-2027.jpg', $event->thumbnail);
        Storage::disk('public')->assertExists($hero['image']);
        Storage::disk('public')->assertExists($hero['slide_image']);
        Storage::disk('public')->assertExists($event->thumbnail);

        $day2 = Page::where('slug', 'cybersecurity-for-business')->firstOrFail()->blocks()->get()->first(fn ($b) => str_starts_with($b->data['title'] ?? '', 'Day 2'))->data;
        $this->assertSame('blocks/rich_text/cybersecurity-for-business-day2-2027.png', $day2['image']);
        $this->assertSame('A server room', $day2['image_alt']);
        $this->assertSame('left', $day2['image_side']);
        $invoice = Page::where('slug', 'cybersecurity-for-business')->firstOrFail()->blocks()->where('type', 'form')->firstOrFail();
        $this->assertSame('blocks/form/cybersecurity-for-business-corporate-2027.jpg', $invoice->data['image']);
        Storage::disk('public')->assertExists($invoice->data['image']);
    }

    public function test_publishing_the_seeded_page_replaces_the_event_summary_and_lists_the_training(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-12-14 12:00:00'));
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $event = Event::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $event->update(['status' => 'published']);

        $this->get('/events?when=upcoming')->assertOk()->assertDontSee($event->title);
        $this->get(route('events.show', $event->slug))->assertOk()
            ->assertSee('aria-label="Event highlights"', false)
            ->assertDontSee('At a glance');
        $this->get($page->url)->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.events.dashboard', $event))->assertOk()
            ->assertSee('The event is published and currently shows a basic summary.')
            ->assertSee(route('pb.pages.edit', $page), false)
            ->assertSee(route('pb.blocks.preview', $page), false);
        $this->put(route('pb.pages.update', $page), [
            'title' => $page->title, 'slug' => $page->slug, 'status' => 'published',
            'owner_type' => 'event', 'owner_id' => $event->id, 'show_on_events' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/events?when=upcoming')->assertOk()->assertSee($event->title);
        $this->get(route('events.show', $event->slug))->assertRedirect($page->url);
        $this->get($page->url)->assertOk()->assertSee('Programme overview')->assertSee('id="corporate"', false);
    }

    public function test_running_it_twice_changes_nothing_and_keeps_admin_edits(): void
    {
        Storage::fake('public');
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $page->blocks()->first()->update(['data' => ['title' => 'Edited by an admin']]);
        $page->update(['status' => 'published']);

        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $this->assertSame(1, Event::where('slug', 'cybersecurity-for-business')->count());
        $this->assertSame(1, Page::where('slug', 'cybersecurity-for-business')->count());
        $this->assertSame(2, Form::whereIn('slug', ['cybersecurity-training-registration', 'cybersecurity-training-corporate-invoice'])->count());
        $this->assertSame('published', $page->fresh()->status);
        $this->assertSame('Edited by an admin', $page->blocks()->first()->data['title']);
    }

    public function test_reseeding_updates_earlier_attendance_copy_in_place(): void
    {
        Storage::fake('public');
        $this->travelTo(Carbon::parse('2026-12-15 12:00:00'));
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $event = Event::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $event->update([
            'status' => 'published', 'location' => 'Lagos, Nigeria or online', 'venue' => 'Forward Edge Consulting Limited office',
            'highlights' => [['value' => 'In person', 'label' => 'Instructor-led'], ['value' => '3 days', 'label' => 'Custom label']],
        ]);
        $page->update(['status' => 'published']);
        $facts = $page->blocks()->where('type', 'event_facts')->sole();
        $facts->update(['data' => ['title' => 'Custom heading', 'note' => 'Physical, instructor-led training. Custom note.'] + $facts->data]);
        $faq = $page->blocks()->where('type', 'faq_list')->sole();
        $faq->update(['data' => ['items' => [
            ['q' => 'Is this an online programme?', 'a' => 'No. It is physical, instructor-led training.'],
            ['q' => 'Custom question?', 'a' => 'Custom answer.'],
        ]] + $faq->data]);
        $agenda = $page->blocks()->where('type', 'rich_text')->get()->last();
        $agenda->update(['data' => ['body' => '<p>Custom agenda. Morning refreshment break included.</p>'] + $agenda->data]);

        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $this->assertSame('published', $page->fresh()->status);
        $this->assertSame('published', $event->fresh()->status);
        $location = 'Iwaya Road, 58 Iwaya Rd, Yaba, Lagos State or online';
        $this->assertSame($location, $event->fresh()->location);
        $this->assertNull($event->fresh()->venue);
        $this->assertSame(['Hybrid', '3 days'], array_column($event->fresh()->highlights, 'value'));
        $this->assertSame('Hybrid, instructor-led training. Custom note.', $facts->fresh()->data['note']);
        $this->assertSame('Custom heading', $facts->fresh()->data['title']);
        $this->assertSame('Custom answer.', $faq->fresh()->data['items'][1]['a']);
        $this->assertSame('<p>Custom agenda. A morning break is also scheduled.</p>', $agenda->fresh()->data['body']);

        $this->get('/cybersecurity-for-business')->assertOk()
            ->assertSee($location)->assertSee('The programme is hybrid.')
            ->assertDontSee('Forward Edge Consulting Limited office')
            ->assertDontSee('Physical, instructor-led training.')
            ->assertDontSee('It is physical, instructor-led training.');
        $this->get('/events?when=upcoming')->assertOk()->assertSee($location);

        $order = new EventOrder(['name' => 'Ada Obi', 'reference' => 'FE-HYBRID']);
        $order->setRelation('event', $event->fresh());
        (new EventSeatConfirmed($order))->assertSeeInHtml($location)->assertSeeInText($location);
    }

    public function test_the_admin_editor_can_save_every_seeded_training_block(): void
    {
        Storage::fake('public');
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('pb.blocks', $page))->assertOk()->assertSee('Edit the linked event');
        foreach ($page->blocks()->get() as $block) {
            $data = $block->data;
            unset($data['image']);
            if ($block->type === 'page_header') {
                $data['title'] = 'Updated training headline';
                $data['subtitle'] = str_repeat('Practical training for business teams. ', 15);
            }

            $this->putJson(route('pb.blocks.update', $block), [
                'type' => $block->type, 'variant' => $block->variant, 'is_published' => $block->is_published, 'data' => $data,
            ])->assertOk()->assertJsonPath('block.id', $block->id);
        }

        $this->get(route('pb.blocks.preview', [$page, 'pb_edit' => 1]))->assertOk()
            ->assertSee('Updated training headline')
            ->assertSee(trim(str_repeat('Practical training for business teams. ', 15)));
    }

    public function test_reseeding_refreshes_the_published_hero_and_overview_in_place(): void
    {
        $disk = Storage::fake('public');
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $page->update(['status' => 'published']);
        $hero = $page->blocks()->where('type', 'page_header')->sole();
        $overview = $page->blocks()->where('type', 'rich_text')->get()->firstWhere('data.title', 'Programme overview');
        $hero->update(['data' => [
            'title' => 'Cyber Threats Are Evolving. Is Your Organisation Keeping Up?',
            'kicker' => 'Cybersecurity for Business · 12–14 January 2027',
            'subtitle' => "Building cyber-resilient organisations in the age of AI. Attend in person in Lagos or join online.\n\nWhile businesses use AI to improve productivity and automate operations, cybercriminals can use the same technology to scale attacks and make fraudulent communications more convincing. From AI-enabled impersonation and payment fraud to ransomware and data breaches, organisations cannot afford to wait for an incident before strengthening their defences. Prepare your team for the threats of 2027 with Forward Edge Consulting Limited’s three-day corporate cybersecurity training.",
            'image' => 'blocks/page_header/cybersecurity-for-business-hero-workshop-2027.jpg',
            'image_alt' => 'Colleagues in a workshop',
            'slide_image' => 'blocks/page_header/slides/cybersecurity-for-business-hero-workshop-2027.jpg',
            'slide_image_alt' => 'Colleagues in a workshop',
        ] + $hero->data]);
        $overview->update(['data' => [
            'image' => 'blocks/rich_text/cybersecurity-for-business-overview-2027.jpg',
            'image_side' => 'left',
            'body' => '<p>Edited programme overview.</p>',
        ] + $overview->data]);
        file_put_contents($this->photoDir . '/hero.jpg', 'original-hero-bytes');
        file_put_contents($this->photoDir . '/hero-lagos-workshop.jpg', 'hero-lagos-workshop-bytes');
        file_put_contents($this->photoDir . '/overview-workshop.jpg', 'overview-workshop-bytes');
        file_put_contents($this->photoDir . '/photos.json', json_encode(['hero' => 'Trainer speaking to a group', 'hero-lagos-workshop' => 'A Lagos team reviewing a laptop']));

        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $hero->refresh();
        $overview->refresh();
        $this->assertSame('blocks/page_header/cybersecurity-for-business-hero-2027.jpg', $hero->data['image']);
        $this->assertSame('Trainer speaking to a group', $hero->data['image_alt']);
        $this->assertSame('A Lagos team reviewing a laptop', $hero->data['slide_image_alt']);
        $this->assertSame('1', $hero->data['show_event_countdown']);
        $this->assertSame('blocks/rich_text/cybersecurity-for-business-overview-workshop-2027.jpg', $overview->data['image']);
        $this->assertSame('left', $overview->data['image_side']);
        $disk->assertExists([$hero->data['image'], $overview->data['image']]);
        $this->assertSame('original-hero-bytes', $disk->get($hero->data['image']));
        $this->assertSame('hero-lagos-workshop-bytes', $disk->get($hero->data['slide_image']));
        $this->get($page->url)->assertOk()
            ->assertSee('has-mobile-slideshow')
            ->assertSeeInOrder([$hero->data['image'], $hero->data['slide_image']], false)
            ->assertSeeInOrder(['12–14 January 2027 · Lagos and online', '<h1>Cybersecurity for Business</h1>', 'href="#register"', 'href="#corporate"'], false)
            ->assertSee('Edited programme overview.')
            ->assertDontSee('While businesses use AI to improve productivity');

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('pb.blocks.update', $hero), [
            '_method' => 'PUT',
            'type' => 'page_header',
            'data' => [
                'title' => $hero->data['title'],
                'slide_image' => UploadedFile::fake()->image('hero-slide.jpg'),
                'slide_image_alt' => 'Edited slide description',
                'show_event_countdown' => '0',
            ],
        ], ['Accept' => 'application/json'])->assertOk();
        $hero->refresh();
        $editedSlide = $hero->data['slide_image'];
        $disk->assertExists($editedSlide);

        $hero->update(['data' => ['subtitle' => 'Edited hero intro', 'image' => 'blocks/page_header/custom.jpg'] + $hero->data]);
        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $this->assertSame('Edited hero intro', $hero->fresh()->data['subtitle']);
        $this->assertSame('blocks/page_header/custom.jpg', $hero->fresh()->data['image']);
        $this->assertSame($editedSlide, $hero->fresh()->data['slide_image']);
        $this->assertSame('Edited slide description', $hero->fresh()->data['slide_image_alt']);
        $this->assertSame('0', $hero->fresh()->data['show_event_countdown']);
    }

    public function test_the_invoice_photo_is_backfilled_without_rebuilding_sections(): void
    {
        $disk = Storage::fake('public');
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $page = Page::where('slug', 'cybersecurity-for-business')->firstOrFail();
        $invoice = $page->blocks()->where('type', 'form')->firstOrFail();
        $registration = $page->blocks()->where('type', 'event_registration')->firstOrFail();
        $photo = 'blocks/form/cybersecurity-for-business-corporate-2027.jpg';
        $alt = 'Colleagues reviewing paperwork';

        // Simulate an existing page created before the photo and the secondary link were available.
        $invoice->update(['data' => ['title' => 'Edited invoice heading', 'intro' => 'Edited invoice intro'] + $invoice->data]);
        $registration->update(['data' => array_diff_key($registration->data, array_flip(['secondary_text', 'secondary_link']))]);
        file_put_contents($this->photoDir . '/corporate.jpg', 'corporate-photo-bytes');
        file_put_contents($this->photoDir . '/photos.json', json_encode(['corporate' => $alt]));
        $page->update(['status' => 'published']);

        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $this->assertSame('Edited invoice heading', $invoice->fresh()->data['title']);
        $this->assertSame('Edited invoice intro', $invoice->fresh()->data['intro']);
        $this->assertSame($photo, $invoice->fresh()->data['image']);
        $this->assertSame($alt, $invoice->fresh()->data['image_alt']);
        $this->assertSame('#corporate', $registration->fresh()->data['secondary_link']);
        $disk->assertExists($photo);
        $this->get('/cybersecurity-for-business')->assertOk()
            ->assertSeeInOrder(['id="corporate"', 'Edited invoice heading', 'storage/' . $photo, 'alt="' . $alt . '"', 'name="answers[participants]"'], false);

        $disk->delete($photo);
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $disk->assertExists($photo);

        $invoice->refresh();
        $invoice->update(['data' => ['image' => 'blocks/form/custom.jpg'] + $invoice->data]);
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $this->assertSame('blocks/form/custom.jpg', $invoice->fresh()->data['image']);
        $this->assertSame('published', $page->fresh()->status);
    }

    public function test_an_invoice_request_saves_the_lead_and_sends_the_configured_acknowledgement(): void
    {
        Storage::fake('public');
        Mail::fake();
        config(['contact.email' => 'training@example.com']);
        $this->seed(CybersecurityForBusinessPageSeeder::class);
        $form = Form::where('slug', 'cybersecurity-training-corporate-invoice')->firstOrFail();
        $route = route('forms.submit', $form->slug);
        $answers = ['organisation' => 'Example Ltd', 'name' => 'Ada Obi', 'email' => 'ada@gmail.com', 'phone' => '08031234567'];

        foreach (['0', '-2', '1.5'] as $count) {
            $this->postJson($route, ['consent' => '1', 'answers' => $answers + ['participants' => $count]])
                ->assertUnprocessable()->assertJsonValidationErrors('answers.participants');
        }
        $this->assertSame(0, $form->submissions()->count());

        $this->from('/cybersecurity-for-business')->postJson($route, ['consent' => '1', 'answers' => $answers + ['participants' => '3']])
            ->assertOk()->assertJsonPath('message', $form->setting('success_message'));

        $submission = $form->submissions()->sole();
        $this->assertSame('3', collect($submission->data)->firstWhere('key', 'participants')['value']);
        $this->assertSame('/cybersecurity-for-business', $submission->source_url);
        $this->assertSame(0, EventOrder::count());
        Mail::assertSent(FormSubmissionNotification::class, fn ($mail) => $mail->hasTo('training@example.com'));
        Mail::assertSent(BuilderFormAutoReply::class, function ($mail) use ($form) {
            $mail->assertHasSubject($form->setting('auto_reply_subject'));
            $mail->assertSeeInHtml($form->setting('auto_reply_body'));

            return $mail->hasTo('ada@gmail.com');
        });
    }

    public function test_both_registration_forms_have_the_fields_the_brief_asks_for(): void
    {
        Storage::fake('public');
        $this->seed(CybersecurityForBusinessPageSeeder::class);

        $form = Form::where('slug', 'cybersecurity-training-corporate-invoice')->firstOrFail();
        $this->assertSame(7, count($form->fields));
        $this->assertSame(
            ['name', 'email', 'phone', 'organisation', 'job_title'],
            array_column(Form::where('slug', 'cybersecurity-training-registration')->firstOrFail()->fields, 'key')
        );
    }
}
