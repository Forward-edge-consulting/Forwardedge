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

    private const CORPORATE_INTRO = 'Request an invoice for your organisation or register a team. The three-day programme costs ₦75,000 per participant. We’ll confirm your seats once payment is received.';

    private const EVENT_DESCRIPTION = 'Three days of practical, instructor-led cybersecurity training for business teams, covering AI-enabled fraud, protecting accounts and information, human risk and incident response.';

    private const ATTENDANCE = 'Attend in person in Lagos or join online.';

    private const LOCATION = 'Iwaya Road, 58 Iwaya Rd, Yaba, Lagos State or online';

    private const HERO_TITLE = 'Cybersecurity for Business';

    private const HERO_KICKER = '12–14 January 2027 · Lagos and online';

    private const HERO_INTRO = 'Three days of practical training to help your team spot AI-enabled fraud, protect sensitive information, and respond to incidents.';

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
                        $data = $this->refreshWorkshopPhoto($data, 'overview', 'blocks/rich_text');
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
        $legacyIntro = self::LEGACY_HERO_LEAD . ' ' . self::ATTENDANCE;
        $subtitle = $data['subtitle'] ?? null;
        if (in_array($subtitle, [self::LEGACY_HERO_LEAD . $legacyBody, $legacyIntro . $legacyBody], true)) {
            $data['subtitle'] = self::HERO_INTRO;
        } elseif ($subtitle !== null) {
            $data['subtitle'] = str_replace(self::LEGACY_HERO_LEAD . "\n\n", $legacyIntro . "\n\n", $subtitle);
        }

        if (($data['title'] ?? null) === self::HERO_TITLE || filled($data['image'] ?? null)) {
            $data = $this->refreshWorkshopPhoto($data, 'hero', 'blocks/page_header');
        }

        $data['show_event_countdown'] ??= '1';

        return $this->addHeroSlide($data);
    }

    private function addHeroSlide(array $data): array
    {
        if (filled($data['image'] ?? null) && !array_key_exists('slide_image', $data)) {
            $slide = $this->photo('hero', 'blocks/page_header/slides');
            if ($slide) {
                $data['slide_image'] = $slide;
                $data['slide_image_alt'] = $this->alt('hero');
            }
        }

        return $data;
    }

    private function refreshWorkshopPhoto(array $data, string $previous, string $dir): array
    {
        $image = $data['image'] ?? '';
        $name = $previous . '-workshop';
        $legacyPrefix = "{$dir}/cybersecurity-for-business-{$previous}-2027.";
        $newPrefix = "{$dir}/cybersecurity-for-business-{$name}-2027.";

        if (blank($image) || str_starts_with($image, $legacyPrefix)
            || (str_starts_with($image, $newPrefix) && Storage::disk('public')->missing($image))) {
            $path = $this->photo($name, $dir);
            if ($path) {
                $data['image'] = $path;
                if ($path !== $image) {
                    $data['image_alt'] = $this->alt($name);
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
                ['value' => '₦75,000', 'label' => 'Per participant'],
            ],
            'cta_type' => 'register',
            'cta_label' => 'Register for Training',
            'cta_form_id' => $individual->id,
            'price' => 75000,
            'organizer_name' => 'Forward Edge Consulting Limited',
            'organizer_email' => config('contact.email'),
            'meta_description' => 'Three-day hybrid corporate cybersecurity training, 12-14 January 2027. Practical, instructor-led and built for business teams.',
        ]);
    }

    private function updateEventAttendance(Event $event): void
    {
        if (in_array($event->location, ['Lagos, Nigeria', 'Lagos, Nigeria or online'], true)) {
            $event->location = self::LOCATION;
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
                'submit_label' => 'Request Corporate Invoice',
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
        return ['secondary_text' => 'Request Corporate Invoice', 'secondary_link' => '#' . $anchor];
    }

    private function sections(Form $corporate): array
    {
        $cta = [
            'primary_text' => 'Register for Training',
            'primary_link' => '#register',
        ] + $this->corporateLink(self::CORPORATE_ANCHOR);

        return [
            ['page_header', $this->addHeroSlide(array_filter([
                'kicker' => self::HERO_KICKER,
                'title' => self::HERO_TITLE,
                'subtitle' => self::HERO_INTRO,
                'primary_text' => $cta['primary_text'],
                'primary_link' => $cta['primary_link'],
                'secondary_text' => $cta['secondary_text'],
                'secondary_link' => $cta['secondary_link'],
                'show_event_countdown' => '1',
                'image' => $this->photo('hero-workshop', 'blocks/page_header'),
                'image_alt' => $this->alt('hero-workshop') ?: null,
            ]))],
            ['event_facts', [
                'title' => '12–14 January 2027',
                'note' => 'Daily, 10 am–4 pm. ' . self::FORMAT_NOTE . ' ₦75,000 per participant for all three days.',
                'button_text' => 'Register for Training',
                'button_link' => '#register',
            ]],
            ['feature_grid', [
                'title' => 'How prepared is your organisation for 2027?',
                'subtitle' => 'Do not wait for an incident to discover where your organisation is exposed.',
                'tone' => 'white',
                'columns' => '3',
                'items' => [
                    ['icon' => 'bi-mic', 'title' => 'Voice impersonation', 'text' => 'Would your finance team recognise a convincing voice impersonation of your CEO or supplier?'],
                    ['icon' => 'bi-robot', 'title' => 'AI tools and secrets', 'text' => 'Can employees use AI tools without exposing confidential information?'],
                    ['icon' => 'bi-hdd-network', 'title' => 'Keeping the business running', 'text' => 'Could your business continue operating if critical systems became inaccessible?'],
                    ['icon' => 'bi-people', 'title' => 'The human side of risk', 'text' => 'Can management identify and reduce human cyber risks beyond annual awareness training?'],
                    ['icon' => 'bi-exclamation-triangle', 'title' => 'When something goes wrong', 'text' => 'Would employees know what to do if they discovered a security incident?'],
                ],
            ]],
            ['rich_text', array_merge([
                'title' => 'Programme overview',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument('<p>Cybersecurity is a business responsibility, not just an IT responsibility. As AI changes the way organisations work and attackers operate, security practices must keep pace.</p>'
                    . '<p>This practical programme helps teams identify emerging risks, protect business information and systems, strengthen everyday decisions and prepare for incidents. Participants develop concrete improvement plans through case studies, demonstrations and exercises.</p>'
                    . '<h3>Who should attend</h3>'
                    . '<p>Business owners, executives, managers, HR, finance, operations, administration, IT, information security, risk, audit and compliance professionals. Suitable for SMEs and large organisations. No specialist cybersecurity background is required.</p>'),
            ], $this->pic('overview-workshop', 'blocks/rich_text', 'right'))],
            ['feature_grid', [
                'title' => 'What participants will gain',
                'tone' => 'white',
                'columns' => '3',
                'items' => [
                    ['icon' => 'bi-bullseye', 'title' => 'Know your risks', 'text' => 'Identify and prioritise organisational cybersecurity risks, including those introduced by AI adoption.'],
                    ['icon' => 'bi-eye', 'title' => 'Spot the deception', 'text' => 'Recognise phishing, AI-enabled impersonation and payment fraud, and practise independent verification.'],
                    ['icon' => 'bi-shield-lock', 'title' => 'Protect what matters', 'text' => 'Protect accounts, devices, sensitive information and business processes, including the responsible use of AI tools.'],
                    ['icon' => 'bi-person-gear', 'title' => 'Manage human risk', 'text' => 'Build continuous human cyber risk management practices that go beyond one-time awareness training.'],
                    ['icon' => 'bi-life-preserver', 'title' => 'Be ready to respond', 'text' => 'Respond to incidents and create a 90-day improvement plan.'],
                ],
            ]],
            ['rich_text', array_merge([
                'title' => 'Day 1 · Tuesday, 12 January',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument($this->day('Understanding business risks', [
                    ['10 am–1 pm: Understanding Cybersecurity Threats and Business Exposure', 'Cybersecurity as a business responsibility; confidentiality, integrity and availability; business impact; malware, ransomware, account compromise, data breaches, insider and third-party threats; phishing, business email compromise and payment fraud; AI-assisted deception, voice cloning, deepfakes and attack automation.'],
                    ['2–4 pm: Identifying and Assessing Organisational Cybersecurity Risks', 'Critical assets; threats, vulnerabilities and risk; existing controls; likelihood and impact; prioritisation, risk ownership and risk registers. Consider AI adoption, sensitive data exposure and third-party AI services when assessing risks.'],
                ], 'Preliminary risk register.')),
            ], $this->pic('day1', 'blocks/rich_text', 'right'))],
            ['rich_text', array_merge([
                'title' => 'Day 2 · Wednesday, 13 January',
                'width' => 'narrow',
                'tone' => 'white',
                'body' => RichText::cleanDocument($this->day('Preventive controls', [
                    ['10 am–1 pm: Protecting Business Accounts, Devices and Systems', 'Passwords, password managers, passkeys, MFA and limitations; least privilege; onboarding and offboarding; privileged accounts; endpoint protection, patching, authorised software, remote work, Wi-Fi and cloud security; permissions for AI-connected apps; 3-2-1 backups and recovery testing.'],
                    ['2–4 pm: Securing Business Information and Operations', 'Information classification, secure storage, sharing and disposal, encryption, privacy responsibilities and safe AI use; confidential data in AI tools, approved tools and human review; independent payment verification, segregation of duties, vendor security and essential access; acceptable-use, remote-work, AI and reporting policies.'],
                ], 'Cybersecurity improvement checklist.')),
            ], $this->pic('day2', 'blocks/rich_text', 'left'))],
            ['rich_text', array_merge([
                'title' => 'Day 3 · Thursday, 14 January',
                'width' => 'narrow',
                'tone' => 'tint',
                'body' => RichText::cleanDocument($this->day('Human risk and resilience', [
                    ['10 am–1 pm: Managing Human Cyber Risk and Building a Security Culture', 'Accidental, negligent and malicious behaviour; pressure, trust and convenience; role and process risks; AI-enabled deception and workplace AI use; knowledge versus behaviour; continuous role-specific learning, scenario assessments, targeted interventions, measurement, leadership accountability and a positive reporting culture.'],
                    ['2–4 pm: Cybersecurity Incident Response and Organisational Resilience', 'Recognition, reporting, escalation, roles, containment, evidence preservation, communication, recovery, continuity and lessons learned; responding to suspected AI-enabled fraud; 90-day improvement planning with internal capability and support requirements.'],
                ], '90-day cybersecurity improvement action plan.') . '<p>Daily lunch break: 1–2 pm. A morning break is also scheduled.</p>'),
            ], $this->pic('day3', 'blocks/rich_text', 'right'))],
            ['cta_band', array_merge([
                'title' => 'Prepare your organisation before an incident forces you to act',
                'subtitle' => '12–14 January 2027 · 10 am–4 pm daily · ₦75,000 per participant',
            ], $cta, array_filter(['image' => $this->photo('band', 'blocks/cta_band'), 'image_alt' => $this->alt('band') ?: null]))],
            ['feature_grid', [
                'title' => 'Participation fee',
                'tone' => 'tint',
                'columns' => '3',
                'items' => [
                    ['icon' => 'bi-cash-coin', 'title' => '₦75,000 per participant', 'text' => 'For all three days.'],
                    ['icon' => 'bi-person-check', 'title' => 'Register yourself', 'text' => 'Pay by bank transfer. Your seat is confirmed once the transfer is received.'],
                    ['icon' => 'bi-building', 'title' => 'Register your team', 'text' => 'For several participants, or an organisation that needs an invoice, use the corporate registration below.'],
                ],
            ]],
            ['event_registration', array_merge([
                'anchor' => 'register',
                'title' => 'Register for Training',
                'intro' => 'Register yourself. Pay by bank transfer; your seat is confirmed once the transfer is received.',
                'button_text' => 'Continue to pay by bank transfer',
                'tone' => 'white',
            ], $this->corporateLink(self::CORPORATE_ANCHOR), $this->pic('register', 'blocks/event_registration', 'right'))],
            ['form', array_merge([
                'form_id' => $corporate->id,
                'anchor' => self::CORPORATE_ANCHOR,
                'title' => 'Request a corporate invoice',
                'intro' => self::CORPORATE_INTRO,
                'tone' => 'tint',
            ], $this->pic('corporate', self::CORPORATE_PHOTO_DIR, 'left'))],
            ['faq_list', [
                'title' => 'Frequently asked questions',
                'items' => [
                    ['q' => 'Is this suitable for non-technical professionals?', 'a' => 'Yes. The programme is designed for both technical and non-technical business functions.'],
                    ['q' => 'Can my organisation register multiple participants?', 'a' => 'Yes. Use corporate registration to request an invoice or register multiple attendees.'],
                    ['q' => 'Do I need previous cybersecurity experience?', 'a' => 'No specialist background is required.'],
                    ['q' => 'Is the fee for all three days?', 'a' => 'Yes. The participation fee is ₦75,000 per person for the full programme.'],
                    self::ONLINE_FAQ,
                    ['q' => 'Is this a specialist AI cybersecurity course?', 'a' => 'No. It is a comprehensive corporate cybersecurity programme that integrates AI-related threats and safe AI use into practical business security.'],
                    ['q' => 'How can I ask questions?', 'a' => 'Use the contact details below, or send us a message from the contact page.'],
                ],
            ]],
            ['contact_info', [
                'title' => 'Questions before you register?',
                'subtitle' => 'Speak to the Forward Edge team.',
                'tone' => 'tint',
                'email' => config('contact.email'),
                'phone' => config('contact.phone'),
            ]],
            ['cta_band', array_merge([
                'title' => 'Prepare your organisation before an incident forces you to act',
            ], $cta, array_filter(['image' => $this->photo('closing', 'blocks/cta_band'), 'image_alt' => $this->alt('closing') ?: null]))],
        ];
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
