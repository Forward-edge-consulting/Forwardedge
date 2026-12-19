<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Form;
use App\Models\Page;
use App\Support\RichText;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * "Cybersecurity for Business", 12-14 January 2027: the event, its sales page and its two registration forms.
 *
 * Run on the server:   php artisan db:seed --class=CybersecurityForBusinessPageSeeder --force
 *
 * - Safe to run twice. Existing event, forms and page are reused. Earlier versions receive the
 *   updated hero, programme photo, hybrid wording and missing invoice media and navigation in place.
 *   To rebuild the sections from scratch:  REBUILD_SALES_PAGE=1 php artisan db:seed --class=... --force
 * - The event and page are created as DRAFTS. Publish both once management has approved the commercial terms.
 * - Needs `php artisan storage:link` (the README setup already asks for it).
 * - Photos: the files in database/seeders/images/cybersecurity-for-business/ (see the README there). Nothing already on the site is reused.
 * - Paid registration uses Paystack bank transfer. Set PAYSTACK_SECRET_KEY in .env and add
 *   https://YOUR-DOMAIN/webhooks/paystack as the webhook URL in the Paystack dashboard.
 *
 * Add trainer profiles, the WhatsApp link, inclusions and the certificate in the page builder once confirmed.
 */
class CybersecurityForBusinessPageSeeder extends Seeder
{
    private const SLUG = 'cybersecurity-for-business';

    private const CORPORATE_ANCHOR = 'corporate';

    private const CORPORATE_PHOTO_DIR = 'blocks/form';

    private const CORPORATE_INTRO = 'Request an invoice for your organisation or register a team. The three-day programme costs ₦50,000 per participant. We’ll confirm your seats once payment is received.';

    private const LEGACY_CORPORATE_INTRO = 'Request an invoice for your organisation or register a team. The three-day programme costs ₦75,000 per participant. We’ll confirm your seats once payment is received.';

    private const FEE = 50000;

    private const LEGACY_LOCATION = 'Iwaya Road, 58 Iwaya Rd, Yaba, Lagos State or online';

    private const EVENT_DESCRIPTION = 'Three days of practical, instructor-led cybersecurity training for business teams, covering AI-enabled fraud, protecting accounts and information, human risk and incident response.';

    private const ATTENDANCE = 'Attend physically in Lagos or virtually on Zoom.';

    private const LOCATION = 'Forward Edge Consulting Ltd., 58 Iwaya Road, Onike, Yaba, Lagos 100213, or live on Zoom';

    private const HERO_TITLE = 'Cybersecurity for Business';

    private const HERO_KICKER = 'Forward Edge Consulting · 3-day corporate workshop';

    private const HERO_INTRO = "Build a cyber-resilient organization in the age of AI.\n\nEquip your people to recognize modern threats, prevent avoidable losses and respond confidently when incidents occur. No specialist cybersecurity background required.";

    private const LEGACY_HERO_TITLE = 'Cyber Threats Are Evolving. Is Your Organisation Keeping Up?';

    private const LEGACY_HERO_KICKER = 'Cybersecurity for Business · 12–14 January 2027';

    private const LEGACY_HERO_LEAD = 'Building cyber-resilient organisations in the age of AI.';

    private const LEGACY_HERO_BODY = 'While businesses use AI to improve productivity and automate operations, cybercriminals can use the same technology to scale attacks and make fraudulent communications more convincing. From AI-enabled impersonation and payment fraud to ransomware and data breaches, organisations cannot afford to wait for an incident before strengthening their defences. Prepare your team for the threats of 2027 with Forward Edge Consulting Limited’s three-day corporate cybersecurity training.';

    private const FORMAT_NOTE = 'Hybrid, instructor-led training.';

    private const PAGE_DESCRIPTION = 'Three-day, instructor-led corporate cybersecurity training for business teams: AI-enabled fraud, protecting accounts and information, human risk and incident response.';

    private const HYBRID_PAGE_DESCRIPTION = 'Three-day hybrid, instructor-led corporate cybersecurity training for business teams: AI-enabled fraud, protecting accounts and information, human risk and incident response.';

    private const ONLINE_FAQ = ['q' => 'How can I attend?', 'a' => 'The programme is hybrid. ' . self::ATTENDANCE];

    /** Photo names already reported as missing, so each is mentioned once. */
    private array $missing = [];

    public function run(): void
    {
        $individual = $this->individualForm();
        $corporate = $this->corporateForm();
        $event = $this->event($individual);
        $page = $this->page($event);

        $rebuild = filter_var(env('REBUILD_SALES_PAGE', false), FILTER_VALIDATE_BOOLEAN);
        if ($page->blocks()->exists() && !$rebuild) {
            $this->updateSeededSections($page);
            $this->updateCorporateSection($page, $corporate);
            $this->command?->info("Existing sections kept for /{$page->slug}. Use REBUILD_SALES_PAGE=1 to rebuild.");
            $this->reportVisibility($event, $page);

            return;
        }

        $sections = $this->sections($corporate);
        DB::transaction(function () use ($page, $sections) {
            $page->blocks()->delete();
            foreach ($sections as $index => [$type, $data]) {
                $page->blocks()->create(['type' => $type, 'variant' => null, 'data' => $data, 'order' => ($index + 1) * 10, 'is_published' => true]);
            }
        });

        $this->reportVisibility($event, $page);
    }

    private function updateSeededSections(Page $page): void
    {
        foreach ($page->blocks()->whereIn('type', ['page_header', 'event_facts', 'rich_text', 'faq_list'])->get() as $block) {
            $data = $block->data;

            switch ($block->type) {
                case 'page_header':
                    $data = $this->updateHero($data);
                    break;
                case 'event_facts':
                    if (isset($data['note'])) {
                        $data['note'] = str_replace('Physical, instructor-led training.', self::FORMAT_NOTE, $data['note']);
                    }
                    break;
                case 'rich_text':
                    if (isset($data['body'])) {
                        $data['body'] = str_replace('Morning refreshment break included.', 'A morning break is also scheduled.', $data['body']);
                    }
                    if (($data['title'] ?? null) === 'Programme overview' || filled($data['image'] ?? null)) {
                        $data = $this->refreshPhoto($data, 'overview-workshop', 'blocks/rich_text', 'overview');
                    }
                    break;
                case 'faq_list':
                    foreach ($data['items'] ?? [] as $index => $item) {
                        if (($item['a'] ?? null) === 'No. It is physical, instructor-led training.') {
                            $data['items'][$index] = self::ONLINE_FAQ + $item;
                        }
                    }
                    break;
            }

            if ($data !== $block->data) {
                $block->update(['data' => $data]);
            }
        }
    }

    private function updateHero(array $data): array
    {
        if (($data['kicker'] ?? null) === self::LEGACY_HERO_KICKER) {
            $data['kicker'] = self::HERO_KICKER;
        }
        if (($data['title'] ?? null) === self::LEGACY_HERO_TITLE) {
            $data['title'] = self::HERO_TITLE;
        }
        $legacyBody = "\n\n" . self::LEGACY_HERO_BODY;
        $legacyIntro = self::LEGACY_HERO_LEAD . ' Attend in person in Lagos or join online.';
        $subtitle = $data['subtitle'] ?? null;
        if (in_array($subtitle, [self::LEGACY_HERO_LEAD . $legacyBody, $legacyIntro . $legacyBody], true)) {
            $data['subtitle'] = self::HERO_INTRO;
        } elseif ($subtitle !== null) {
            $data['subtitle'] = str_replace(self::LEGACY_HERO_LEAD . "\n\n", $legacyIntro . "\n\n", $subtitle);
        }

        $data['show_event_countdown'] ??= '1';

        return $this->heroPhotos($data);
    }

    private function heroPhotos(array $data): array
    {
        if (($data['title'] ?? null) === self::HERO_TITLE || filled($data['image'] ?? null)) {
            $data = $this->refreshPhoto($data, 'hero', 'blocks/page_header', 'hero-workshop');
        }
        if (filled($data['image'] ?? null)) {
            $data = $this->refreshPhoto($data, 'hero-lagos-workshop', 'blocks/page_header/slides', ['hero', 'hero-workshop'], 'slide_image');
        }

        return $data;
    }

    private function refreshPhoto(array $data, string $name, string $dir, string|array $previous, string $field = 'image'): array
    {
        $image = $data[$field] ?? '';
        $legacyPrefixes = array_map(fn ($old) => "{$dir}/cybersecurity-for-business-{$old}-2027.", (array) $previous);
        $newPrefix = "{$dir}/cybersecurity-for-business-{$name}-2027.";

        if (blank($image) || Str::startsWith($image, $legacyPrefixes)
            || (str_starts_with($image, $newPrefix) && Storage::disk('public')->missing($image))) {
            $path = $this->photo($name, $dir);
            if ($path) {
                $altField = $field . '_alt';
                $data[$field] = $path;
                if ($path !== $image || blank($data[$altField] ?? null)) {
                    $data[$altField] = $this->alt($name);
                }
            }
        }

        return $data;
    }

    private function reportVisibility(Event $event, Page $page): void
    {
        $this->command?->info("Page /{$page->slug} is {$page->status}. The event is {$event->status}.");

        if ($page->status === 'draft') {
            $settings = route('pb.pages.edit', $page, false);
            $this->command?->warn("Review and publish the full training page in Page settings ({$settings}).");
        }
        if ($event->status === 'draft') {
            $settings = route('admin.events.dashboard', $event, false);
            $this->command?->warn("Publish the event in Admin > Events ({$settings}).");
        }
    }

    private function updateCorporateSection(Page $page, Form $corporate): void
    {
        $invoice = $page->blocks()->where('type', 'form')->get()
            ->first(fn ($block) => (int) ($block->data['form_id'] ?? 0) === $corporate->id);

        if (!$invoice) {
            return;
        }

        $data = $invoice->data;
        $data += ['anchor' => self::CORPORATE_ANCHOR];
        if (($data['intro'] ?? null) === self::LEGACY_CORPORATE_INTRO) {
            $data['intro'] = self::CORPORATE_INTRO;
        }
        if (($data['intro'] ?? null) === 'For several participants or an organisation that needs an invoice. The fee is ₦75,000 per participant, so the total is ₦75,000 multiplied by the number of people.') {
            $data['intro'] = self::CORPORATE_INTRO;
        }
        $image = $data['image'] ?? null;
        $seededImage = self::CORPORATE_PHOTO_DIR . '/cybersecurity-for-business-corporate-2027.';
        if (blank($image) || (str_starts_with($image, $seededImage) && Storage::disk('public')->missing($image))) {
            $picture = $this->pic('corporate', self::CORPORATE_PHOTO_DIR, 'left');
            if ($picture) {
                $data['image'] = $picture['image'];
                $data['image_alt'] ??= $picture['image_alt'];
                $data['image_side'] ??= $picture['image_side'];
            }
        }
        if ($data !== $invoice->data) {
            $invoice->update(['data' => $data]);
        }

        if ($invoice->is_published && filled($data['anchor'])) {
            foreach ($page->blocks()->where('type', 'event_registration')->get() as $registration) {
                $registrationData = $registration->data + $this->corporateLink($data['anchor']);
                if ($registrationData !== $registration->data) {
                    $registration->update(['data' => $registrationData]);
                }
            }
        }
    }

    // ---- event and page ------------------------------------------------------------------------

    private function event(Form $individual): Event
    {
        $existing = Event::where('slug', self::SLUG)->first();
        if ($existing) {
            $this->updateEventAttendance($existing);

            return $existing;
        }

        $category = EventCategory::firstOrCreate(['slug' => 'training'], ['name' => 'Training', 'sort_order' => 30]);
        $tz = config('app.timezone');

        return Event::create([
            'title' => 'Cybersecurity for Business',
            'slug' => self::SLUG,
            'short_description' => self::EVENT_DESCRIPTION . ' ' . self::ATTENDANCE,
            'thumbnail' => $this->photo('hero', 'events/thumbnails'),
            'location' => self::LOCATION,
            'start_date' => Carbon::create(2027, 1, 12, 10, 0, 0, $tz),
            'end_date' => Carbon::create(2027, 1, 14, 16, 0, 0, $tz),
            'timezone' => 'Africa/Lagos',
            'status' => 'draft',
            'type' => 'training',
            'category_id' => $category->id,
            'highlights' => [
                ['value' => '3 days', 'label' => 'Practical sessions'],
                ['value' => '10am to 4pm', 'label' => 'Daily'],
                ['value' => 'Hybrid', 'label' => 'Instructor-led'],
                ['value' => '₦' . number_format(self::FEE), 'label' => 'Per participant'],
            ],
            'cta_type' => 'register',
            'cta_label' => 'Register for Training',
            'cta_form_id' => $individual->id,
            'price' => self::FEE,
            'organizer_name' => 'Forward Edge Consulting Limited',
            'organizer_email' => config('contact.email'),
            'meta_description' => 'Three-day hybrid corporate cybersecurity training, 12-14 January 2027. Practical, instructor-led and built for business teams.',
        ]);
    }

    private function updateEventAttendance(Event $event): void
    {
        if (in_array($event->location, ['Lagos, Nigeria', 'Lagos, Nigeria or online', self::LEGACY_LOCATION], true)) {
            $event->location = self::LOCATION;
        }
        if ((float) $event->price === 75000.0) {
            // The V2 brief sets the fee at ₦50,000. Seats already paid keep the amount they were charged.
            $event->price = self::FEE;
        }
        if ($event->venue === 'Forward Edge Consulting Limited office') {
            $event->venue = null;
        }
        if ($event->short_description === self::EVENT_DESCRIPTION) {
            $event->short_description .= ' ' . self::ATTENDANCE;
        }
        if ($event->meta_description) {
            $event->meta_description = str_replace('Three-day corporate cybersecurity training,', 'Three-day hybrid corporate cybersecurity training,', $event->meta_description);
        }

        $highlights = $event->highlights ?? [];
        foreach ($highlights as $index => $highlight) {
            if (($highlight['value'] ?? null) === '₦75,000') {
                $highlights[$index]['value'] = '₦' . number_format(self::FEE);
            }
            if (($highlight['value'] ?? null) === 'In person') {
                $highlights[$index]['value'] = 'Hybrid';
            }
        }
        if ($highlights !== ($event->highlights ?? [])) {
            $event->highlights = $highlights;
        }

        $event->save();
    }

    private function page(Event $event): Page
    {
        $page = Page::firstOrNew(['slug' => self::SLUG]);
        if (!$page->exists) {
            $page->fill([
                'title' => 'Cybersecurity for Business',
                'status' => 'draft',
                'template' => 'default',
                'show_on_events' => true,
                'meta' => [
                    'title' => 'Cybersecurity for Business | 12-14 January 2027 | Forward Edge Consulting',
                    'description' => self::HYBRID_PAGE_DESCRIPTION,
                    'keywords' => 'cybersecurity training, corporate cybersecurity training Lagos, cyber resilience, AI fraud awareness',
                ],
            ]);
        } elseif (($page->meta['description'] ?? null) === self::PAGE_DESCRIPTION) {
            $page->meta = array_replace($page->meta, ['description' => self::HYBRID_PAGE_DESCRIPTION]);
        }
        $page->pageable_type = Event::class;
        $page->pageable_id = $event->id;
        $page->save();

        return $page;
    }

    /**
     * Photos are read from database/seeders/images/cybersecurity-for-business/<name>.(jpg|jpeg|png|webp), with the alt
     * text for each in photos.json. No site image is reused: a missing file just means that section has no picture,
     * and one can be added later from the page builder or Admin > Events. Every use gets its own copy, so deleting
     * one never removes another's file.
     */
    private function photo(string $name, string $dir): ?string
    {
        $folder = $this->photoFolder();
        $source = collect(['jpg', 'jpeg', 'png', 'webp'])->map(fn ($ext) => "{$folder}/{$name}.{$ext}")->first(fn ($p) => File::exists($p));

        if (!$source) {
            if (!in_array($name, $this->missing, true)) {
                $this->missing[] = $name;
                $this->command?->warn("No photo '{$name}' in database/seeders/images/cybersecurity-for-business/. That section is created without a picture.");
            }

            return null;
        }

        $path = "{$dir}/cybersecurity-for-business-{$name}-2027." . strtolower(pathinfo($source, PATHINFO_EXTENSION));
        // These files belong to this seeder, so a swapped photo replaces the old copy instead of leaving it stale.
        if (!Storage::disk('public')->put($path, File::get($source))) {
            throw new \RuntimeException("Could not copy the seeded photo to {$path}.");
        }

        return $path;
    }

    /** Where the photos are read from. Tests point `seeders.cybersecurity_photo_dir` at a temporary folder. */
    private function photoFolder(): string
    {
        return rtrim((string) config('seeders.cybersecurity_photo_dir', database_path('seeders/images/cybersecurity-for-business')), '/\\');
    }

    private function alt(string $name): string
    {
        $file = $this->photoFolder() . '/photos.json';
        $alts = File::exists($file) ? (json_decode(File::get($file), true) ?: []) : [];

        return Str::limit(trim((string) ($alts[$name] ?? '')), 160, '');
    }

    /** A picture block field set: path and alt together, or nothing when there is no photo. */
    private function pic(string $name, string $dir, string $side = 'right'): array
    {
        $path = $this->photo($name, $dir);

        return $path ? ['image' => $path, 'image_alt' => $this->alt($name), 'image_side' => $side] : [];
    }

    // ---- forms ---------------------------------------------------------------------------------

    private function individualForm(): Form
    {
        return Form::firstOrCreate(['slug' => 'cybersecurity-training-registration'], [
            'name' => 'Cybersecurity for Business: register',
            'description' => 'Register yourself for the three-day training, 12-14 January 2027.',
            'status' => 'open',
            'is_system' => false,
            'fields' => [
                ['key' => 'name', 'label' => 'Full name', 'type' => 'text', 'required' => true, 'maps_to' => 'FULLNAME'],
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
                ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'maps_to' => 'SMS'],
                ['key' => 'organisation', 'label' => 'Organisation (if applicable)', 'type' => 'text', 'required' => false],
                ['key' => 'job_title', 'label' => 'Job title (if applicable)', 'type' => 'text', 'required' => false],
            ],
            'settings' => array_merge(Form::defaultSettings(), [
                'submit_label' => 'Continue to pay by bank transfer',
                'consent_required' => true,
                'consent_text' => 'I agree that Forward Edge may use my details to process this registration, and I accept the Privacy Policy.',
                'notify_email' => config('contact.email'),
                'auto_reply' => false, // the paid receipt is the confirmation
            ]),
        ]);
    }

    private function corporateForm(): Form
    {
        $form = Form::firstOrCreate(['slug' => 'cybersecurity-training-corporate-invoice'], [
            'name' => 'Cybersecurity for Business: corporate invoice request',
            'description' => 'Request an invoice for your organisation or register several participants at once.',
            'status' => 'open',
            'is_system' => false,
            'fields' => [
                ['key' => 'organisation', 'label' => 'Organisation', 'type' => 'text', 'required' => true],
                ['key' => 'name', 'label' => 'Contact name', 'type' => 'text', 'required' => true, 'maps_to' => 'FULLNAME'],
                ['key' => 'email', 'label' => 'Work email', 'type' => 'email', 'required' => true],
                ['key' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'required' => true, 'maps_to' => 'SMS'],
                ['key' => 'participants', 'label' => 'Number of participants', 'type' => 'count', 'required' => true],
                ['key' => 'participant_names', 'label' => 'Participant names and emails, if known', 'type' => 'textarea', 'required' => false],
                ['key' => 'billing', 'label' => 'Billing details, if required', 'type' => 'textarea', 'required' => false],
            ],
            'settings' => array_merge(Form::defaultSettings(), [
                'submit_label' => 'Request corporate invoice',
                'success_message' => 'Thank you. We have your request and will send an invoice after reviewing your details. We will confirm your seats once payment is received.',
                'consent_required' => true,
                'consent_text' => 'I agree that Forward Edge may use these details to prepare an invoice and confirm seats, and I accept the Privacy Policy.',
                'notify_email' => config('contact.email'),
                'auto_reply' => true,
                'auto_reply_subject' => 'We received your corporate invoice request',
                'auto_reply_body' => 'Thank you. We have received your invoice request for Cybersecurity for Business, 12-14 January 2027. We will check the details and send the invoice. Seats are confirmed once payment is received.',
            ]),
        ]);

        $fields = $form->fields;
        foreach ($fields as $index => $field) {
            if ($field['key'] === 'participants' && $field['type'] === 'number') {
                $fields[$index]['type'] = 'count';
                $form->update(['fields' => $fields]);
                break;
            }
        }

        return $form;
    }

    // ---- sections --------------------------------------------------------------------------------

    private function corporateLink(string $anchor): array
    {
        return ['secondary_text' => 'Request corporate invoice', 'secondary_link' => '#' . $anchor];
    }

    private function sections(Form $corporate): array
    {
        $register = ['primary_text' => 'Register for training →', 'primary_link' => '#register'];
        $invoice = ['secondary_text' => 'Request corporate invoice', 'secondary_link' => '#' . self::CORPORATE_ANCHOR];
        $phone = (string) config('contact.phone');

        return [
            ['page_header', $this->heroPhotos([
                'kicker' => self::HERO_KICKER,
                'title' => self::HERO_TITLE,
                'subtitle' => self::HERO_INTRO,
                'show_event_countdown' => '1',
            ] + $register + $invoice)],
            ['event_facts', [
                'title' => '12–14 January 2027',
                'note' => 'Daily, 10 AM–4 PM WAT. Physical in Yaba, Lagos or live on Zoom. ₦50,000 per participant for all three days. Limited places: applications close Monday 4 January 2027.',
                'button_text' => 'Register for training →',
                'button_link' => '#register',
            ]],
            ['feature_grid', [
                'title' => 'Learn with a team that has done this before.',
                'subtitle' => 'Forward Edge Consulting Ltd. delivers cybersecurity consulting and practical professional capacity building across public and private sector organizations. Hundreds trained over several years.',
                'tone' => 'white',
                'columns' => '3',
                'button_text' => 'Join the January workshop →',
                'button_link' => '#register',
                'items' => [
                    $this->card('card-international', 'International workshops', 'Professional capacity building beyond Nigeria.'),
                    $this->card('card-bootcamp', 'Local cybersecurity bootcamps', 'Hands-on skills development and professional training.'),
                    $this->card('card-training', 'Professional training', 'Practical learning with real workplace relevance.'),
                ],
            ]],
            ['rich_text', array_merge([
                'title' => 'Cyberattacks have changed. Has your workforce?',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument('<p>AI can make fraudulent messages, cloned voices and fake invoices more convincing. A rushed decision can cost your organization money, expose sensitive information or disrupt business operations.</p>'
                    . '<ul><li>Would your finance team verify a request that sounds like your CEO?</li>'
                    . '<li>Do employees know what information they must never share with AI tools?</li>'
                    . '<li>Would your team know what to do when a critical account or system is compromised?</li></ul>'),
                'button_text' => 'Prepare your team →',
                'button_link' => '#register',
            ], $this->pic('why', 'blocks/rich_text', 'left'))],
            ['feature_grid', [
                'title' => 'Practical business readiness. Not just another awareness session.',
                'subtitle' => 'Build the confidence to identify risks, strengthen business controls and plan meaningful improvements.',
                'tone' => 'navy',
                'columns' => '3',
                'button_text' => 'Register a participant →',
                'button_link' => '#register',
                'secondary_text' => 'Register your team',
                'secondary_link' => '#' . self::CORPORATE_ANCHOR,
                'items' => [
                    ['icon' => 'bi-bullseye', 'title' => 'Recognize modern threats', 'text' => 'Understand how fraud, AI-assisted deception and account compromise can affect real business processes.'],
                    ['icon' => 'bi-shield-lock', 'title' => 'Strengthen everyday controls', 'text' => 'Practice safer payment verification, access management, information handling and incident reporting.'],
                    ['icon' => 'bi-clipboard-check', 'title' => 'Act on what you learn', 'text' => 'Develop a preliminary risk register, improvement checklist and 90-day action plan.'],
                ],
            ]],
            ['rich_text', array_merge([
                'title' => 'Learn by doing. Bring the results back to work.',
                'width' => 'narrow',
                'tone' => 'white',
                'body' => RichText::cleanDocument('<p>Realistic case studies, instructor-led demonstrations and guided exercises help participants identify risks in their own work environments.</p>'
                    . '<ul><li>Work through realistic impersonation and fraud scenarios.</li>'
                    . '<li>Assess gaps in business security processes.</li>'
                    . '<li>Practice incident reporting and response.</li>'
                    . '<li>Explore continuous human risk management with a look at Forvention.</li></ul>'),
                'button_text' => 'See the three-day programme →',
                'button_link' => '#programme',
            ], $this->pic('practice', 'blocks/rich_text', 'right'))],
            ['cta_band', array_merge([
                'title' => 'Make cybersecurity a shared business responsibility.',
                'subtitle' => '12–14 January 2027 · ₦50,000 for all three days · Physical or virtual',
                'primary_text' => 'Register your team →',
                'primary_link' => '#' . self::CORPORATE_ANCHOR,
            ], array_filter(['image' => $this->photo('band', 'blocks/cta_band'), 'image_alt' => $this->alt('band') ?: null]))],
            ['rich_text', array_merge([
                'anchor' => 'programme',
                'title' => 'Day 1 · Tuesday, 12 January',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument($this->day('Know your risks. Understanding business risks in the AI era', [
                    ['10 AM–1 PM: Modern cyber threats and business exposure', 'Business security responsibilities; confidentiality, integrity and availability; ransomware, account compromise, insider and supplier risk; phishing, payment fraud, AI-assisted deception, cloned voices and deepfakes.'],
                    ['2–4 PM: Practical risk identification and assessment', 'Map critical assets, threats and vulnerabilities; evaluate likelihood and impact, existing controls and risk owners; consider AI adoption and sensitive data exposure.'],
                ], 'A preliminary cybersecurity risk register.')),
            ], $this->pic('day1', 'blocks/rich_text', 'right'))],
            ['rich_text', array_merge([
                'title' => 'Day 2 · Wednesday, 13 January',
                'width' => 'narrow',
                'tone' => 'white',
                'body' => RichText::cleanDocument($this->day('Close the gaps. Protecting your information, systems and operations', [
                    ['10 AM–1 PM: Business accounts, devices and systems', 'Passwords, passkeys, MFA, least privilege and account handover; device protection, updates, remote work, cloud access and backup recovery testing.'],
                    ['2–4 PM: Protect business information and operations', 'Information classification, secure storage and sharing, privacy, safe AI use, payment verification, supplier access, segregation of duties and essential workplace policies.'],
                ], 'A controls and cybersecurity improvement checklist.')),
            ], $this->pic('day2', 'blocks/rich_text', 'left'))],
            ['rich_text', array_merge([
                'title' => 'Day 3 · Thursday, 14 January',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument($this->day('Prepare your people. Human risk, incident response and resilience', [
                    ['10 AM–1 PM: Continuous human risk management', 'Role-specific risks, pressure and trust, security culture, ongoing learning and assessment, positive reporting and leadership accountability; a look at Forvention at work.'],
                    ['2–4 PM: Live fraud exercise and incident response', 'Practice recognizing and escalating an incident, preserving evidence, communication, business continuity and recovery; develop a 90-day improvement plan with owners, priorities and dates.'],
                ], 'A 90-day cybersecurity improvement action plan.') . '<p>Lunch break daily from 1 PM–2 PM. A morning break is also scheduled.</p>'),
                'button_text' => 'Register for the full programme →',
                'button_link' => '#register',
                'secondary_text' => 'Request corporate invoice',
                'secondary_link' => '#' . self::CORPORATE_ANCHOR,
            ], $this->pic('day3', 'blocks/rich_text', 'right'))],
            ['feature_grid', [
                'title' => 'For the people who make your business work.',
                'subtitle' => 'Suitable for small, medium and large organizations. No specialist cybersecurity expertise is required.',
                'tone' => 'white',
                'columns' => '3',
                'button_text' => 'Register colleagues across departments →',
                'button_link' => '#' . self::CORPORATE_ANCHOR,
                'items' => [
                    ['icon' => 'bi-briefcase', 'title' => 'Business owners & management', 'text' => 'Understand exposure and prioritize improvements.'],
                    ['icon' => 'bi-cash-coin', 'title' => 'Finance & procurement', 'text' => 'Strengthen verification and prevent avoidable fraud.'],
                    ['icon' => 'bi-people', 'title' => 'HR & administration', 'text' => 'Improve staff security and access handling.'],
                    ['icon' => 'bi-gear', 'title' => 'Operations', 'text' => 'Protect critical processes and continuity.'],
                    ['icon' => 'bi-hdd-network', 'title' => 'IT & information security', 'text' => 'Align technical controls with workplace needs.'],
                    ['icon' => 'bi-clipboard-data', 'title' => 'Risk, audit & compliance', 'text' => 'Identify and track security improvements.'],
                ],
            ]],
            ['resource_cards', [
                'eyebrow' => 'Useful after the workshop',
                'title' => 'Leave with resources you can put to work.',
                'subtitle' => 'Develop preliminary tools to take back, refine and implement in your organization.',
                'tone' => 'tint',
                'items' => [
                    ['style' => 'register', 'doc_title' => 'CYBERSECURITY RISK REGISTER', 'title' => 'Preliminary risk register', 'text' => 'Identify risks, priorities, potential impact and ownership.'],
                    ['style' => 'checklist', 'doc_title' => 'SECURITY IMPROVEMENT CHECKLIST', 'title' => 'Controls & improvement checklist', 'text' => 'Review practical gaps and make proposed improvements specific.'],
                    ['style' => 'plan', 'doc_title' => '90-DAY IMPROVEMENT PLAN', 'title' => '90-day action plan', 'text' => 'Set actionable priorities, owners and target dates.'],
                ],
                'note_title' => 'Also included: Certificate of Completion, participant handbook and templates.',
                'note_text' => 'Lunch and refreshments are provided for participants attending physically.',
                'button_text' => 'Register for the workshop →',
                'button_link' => '#register',
            ]],
            ['price_card', [
                'eyebrow' => 'Date, venue & participation fee',
                'title' => 'Make the investment in your team’s readiness.',
                'subtitle' => 'Join physically in Lagos or virtually on Zoom for the same participation fee. Limited places, by application.',
                'tone' => 'navy',
                'tiles' => [
                    ['title' => '12–14 Jan 2027', 'text' => 'Tuesday–Thursday'],
                    ['title' => '10 AM–4 PM', 'text' => 'Daily · WAT'],
                    ['title' => 'Physical or virtual', 'text' => 'Attend in Lagos or live on Zoom'],
                    ['title' => '4 Jan 2027', 'text' => 'Application deadline'],
                ],
                'venue_title' => 'Physical venue',
                'venue_text' => 'Forward Edge Consulting Ltd., 58 Iwaya Road, Onike, Yaba, Lagos 100213, Nigeria',
                'card_label' => 'All three days',
                'price' => '₦50,000',
                'price_note' => 'per participant',
                'points' => [
                    ['text' => 'Three days of practical instructor-led training'],
                    ['text' => 'Handbook and workshop templates'],
                    ['text' => 'Certificate of Completion'],
                    ['text' => 'Lunch and refreshments for physical attendees'],
                    ['text' => 'Same fee for physical or virtual participation'],
                ],
            ] + $register + $invoice],
            ['event_registration', array_merge([
                'anchor' => 'register',
                'title' => 'Register for training',
                'intro' => '₦50,000 per participant. Payment by bank transfer through Paystack. Your seat is confirmed once payment has been received, subject to availability.',
                'button_text' => 'Continue to pay ₦50,000',
                'tone' => 'white',
            ], $this->corporateLink(self::CORPORATE_ANCHOR), $this->pic('register', 'blocks/event_registration', 'right'))],
            ['form', array_merge([
                'form_id' => $corporate->id,
                'anchor' => self::CORPORATE_ANCHOR,
                'title' => 'Request a corporate invoice',
                'intro' => self::CORPORATE_INTRO,
                'tone' => 'tint',
            ], $this->pic('corporate', self::CORPORATE_PHOTO_DIR, 'left'))],
            ['cta_band', [
                'title' => 'Have questions before registering?',
                'subtitle' => 'Speak directly with the Forward Edge team about participation or payment.',
                'primary_text' => 'Call ' . $phone,
                'primary_link' => 'tel:' . preg_replace('/[^\d+]/', '', $phone),
            ]],
            ['faq_list', [
                'title' => 'Frequently asked questions',
                'items' => [
                    ['q' => 'Is this workshop for technical professionals only?', 'a' => 'No. It is intended for business and technical roles, with plain-language explanations and practical business exercises. No specialist cybersecurity knowledge is required.'],
                    ['q' => 'Is this an AI cybersecurity course?', 'a' => 'No. It is a comprehensive business cybersecurity programme that incorporates AI-enabled threats and responsible AI use alongside other security topics.'],
                    ['q' => 'Is ₦50,000 the total fee for all three days?', 'a' => 'Yes. It is the full participation fee for the three-day workshop, per participant, and is the same for physical and virtual attendance.'],
                    ['q' => 'Can my organization register several employees?', 'a' => 'Yes. Use the corporate invoice form to request an invoice for the team. Each participant pays ₦50,000.'],
                    ['q' => 'How can I attend?', 'a' => 'Attend physically at Forward Edge Consulting in Onike, Yaba, Lagos, or virtually through a live Zoom session.'],
                    ['q' => 'Will I receive a certificate and training materials?', 'a' => 'Yes. The fee includes the participant handbook, templates and a Certificate of Completion. Physical participants also receive lunch and refreshments.'],
                    ['q' => 'How do I confirm my seat?', 'a' => 'Complete the registration process and payment, or request a corporate invoice. Places are limited and seats are confirmed after payment, subject to availability. Applications close on 4 January 2027.'],
                    ['q' => 'Who can I contact with questions?', 'a' => 'Email ' . config('contact.email') . ' or call ' . $phone . '.'],
                ],
            ]],
            ['cta_band', array_merge([
                'title' => 'Don’t wait for a cyber incident to discover what your team wasn’t prepared for.',
                'subtitle' => 'Start 2027 with practical skills, stronger business security practices and a clear improvement plan. Applications close Monday 4 January 2027. Limited places.',
                'primary_text' => 'Register for ₦50,000 →',
                'primary_link' => '#register',
            ] + $invoice, array_filter(['image' => $this->photo('closing', 'blocks/cta_band'), 'image_alt' => $this->alt('closing') ?: null]))],
        ];
    }

    /** A feature card with a real photo on top. Without the photo file the card is created text-only. */
    private function card(string $photo, string $title, string $text): array
    {
        $path = $this->photo($photo, 'blocks/feature_grid');

        return ['title' => $title, 'text' => $text] + ($path ? ['image' => $path, 'image_alt' => $this->alt($photo)] : []);
    }
    /** One day of the agenda: its theme, the two sessions and the practical takeaway. */
    private function day(string $theme, array $sessions, string $takeaway): string
    {
        $html = '<h3>' . e($theme) . '</h3>';
        foreach ($sessions as [$title, $detail]) {
            $html .= '<p><b>' . e($title) . '</b><br>' . e($detail) . '</p>';
        }

        return $html . '<p><i>Practical takeaway: ' . e($takeaway) . '</i></p>';
    }
}
