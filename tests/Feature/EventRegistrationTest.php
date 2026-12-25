<?php

namespace Tests\Feature;

use App\Mail\EventOrderMail;
use App\Mail\EventPaymentReceived;
use App\Mail\EventSeatConfirmed;
use App\Models\Event;
use App\Models\EventOrder;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'sk_test_secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paystack.secret' => self::SECRET]);
        Mail::clearResolvedInstance('mail.manager');
        Mail::fake();
    }

    private function event(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Cybersecurity for Business', 'slug' => 'cyber-biz', 'location' => 'Lagos', 'venue' => 'Our office',
            'start_date' => now()->addDays(10)->setTime(10, 0), 'end_date' => now()->addDays(12)->setTime(16, 0),
            'status' => 'published', 'type' => 'training', 'short_description' => 'Hands-on.',
            'cta_type' => 'register', 'price' => 75000,
        ], $overrides));
    }

    private function answers(array $over = []): array
    {
        return [
            'answers' => array_merge(['name' => 'Ada Obi', 'email' => 'ada@gmail.com', 'phone' => '08031234567', 'organisation' => 'Acme'], $over),
            'consent' => '1',
        ];
    }

    private function fakeInitialize(): void
    {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::response([
            'status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc123', 'reference' => 'x'],
        ])]);
    }

    private function register(Event $event, array $over = [], array $extra = [])
    {
        return $this->from('/events/' . $event->slug)->post(route('events.register.submit', $event->slug), $this->answers($over) + $extra);
    }

    private function order(Event $event, array $over = []): EventOrder
    {
        return EventOrder::create(array_merge([
            'event_id' => $event->id, 'reference' => 'FE-TEST1', 'name' => 'Ada Obi', 'email' => 'ada@gmail.com',
            'amount_kobo' => 7500000, 'currency' => 'NGN', 'status' => 'pending',
        ], $over));
    }

    private function webhook(array $payload, ?string $secret = self::SECRET)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/paystack', [], [], [], [
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $secret ?? ''),
            'CONTENT_TYPE' => 'application/json',
        ], $body);
    }

    private function success(EventOrder $order, array $over = []): array
    {
        return ['event' => 'charge.success', 'data' => array_merge([
            'reference' => $order->reference, 'status' => 'success', 'amount' => $order->amount_kobo,
            'currency' => 'NGN', 'channel' => 'bank_transfer', 'paid_at' => now()->toIso8601String(),
        ], $over)];
    }

    // ---- starting the payment ----------------------------------------------------------------

    public function test_registering_starts_a_bank_transfer_only_checkout_at_the_server_set_fee(): void
    {
        $this->fakeInitialize();
        $event = $this->event();

        $this->register($event, [], ['amount' => 1, 'price' => 1])->assertRedirect('https://checkout.paystack.com/abc123');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/transaction/initialize')
            && $r['channels'] === ['bank_transfer']
            && $r['amount'] === 7500000
            && $r['currency'] === 'NGN'
            && $r['email'] === 'ada@gmail.com'
            && $r->hasHeader('Authorization', 'Bearer ' . self::SECRET));

        $order = EventOrder::firstOrFail();
        $this->assertSame('pending', $order->status);
        $this->assertNotNull($order->form_submission_id);
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_a_retry_reuses_the_same_seat_instead_of_holding_two(): void
    {
        $this->fakeInitialize();
        $event = $this->event(['max_attendees' => 1]);

        $this->register($event)->assertRedirect('https://checkout.paystack.com/abc123');
        $order = EventOrder::sole();
        $this->register($event)->assertRedirect('https://checkout.paystack.com/abc123');

        $this->assertSame(1, EventOrder::count());
        $this->assertSame(1, FormSubmission::count());
        $this->assertSame($order->reference, $order->fresh()->reference);
        Http::assertSentCount(1);
        $this->webhook($this->success($order))->assertOk();
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_a_failed_checkout_allows_a_new_attempt_and_keeps_its_old_reference(): void
    {
        Http::fake(['api.paystack.co/transaction/initialize' => Http::sequence()->pushStatus(503)->push([
            'status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/second'],
        ])]);
        $event = $this->event(['max_attendees' => 1]);

        $this->register($event)->assertSessionHas('error');
        $failed = EventOrder::sole();
        $this->assertSame('failed', $failed->status);

        $this->register($event)->assertRedirect('https://checkout.paystack.com/second');

        $this->assertSame($failed->reference, $failed->fresh()->reference);
        $this->assertNotSame($failed->reference, EventOrder::where('status', 'pending')->sole()->reference);
    }

    public function test_it_refuses_when_sold_out_closed_unconfigured_or_already_paid(): void
    {
        $this->fakeInitialize();

        $full = $this->event(['slug' => 'full', 'max_attendees' => 1]);
        $this->order($full, ['reference' => 'FE-PAID', 'email' => 'other@gmail.com', 'status' => 'paid']);
        $this->register($full)->assertSessionHas('error', 'Sorry, this event is fully booked.');

        $past = $this->event(['slug' => 'past', 'start_date' => now()->subDays(5), 'end_date' => now()->subDays(3)]);
        $this->register($past)->assertSessionHas('error');

        $open = $this->event(['slug' => 'open']);
        $this->order($open, ['reference' => 'FE-ME', 'status' => 'paid']);
        $this->register($open)->assertSessionHas('error');

        config(['services.paystack.secret' => '']);
        $other = $this->event(['slug' => 'nokeys']);
        $this->register($other)->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertSame(0, EventOrder::where('event_id', $other->id)->count());
    }

    public function test_invalid_details_save_nothing_and_do_not_reach_paystack(): void
    {
        $this->fakeInitialize();
        $event = $this->event();

        $this->register($event, ['email' => 'not-an-email'])->assertSessionHasErrors('answers.email');
        $this->from('/events/cyber-biz')->post(route('events.register.submit', 'cyber-biz'), ['answers' => ['name' => 'A', 'email' => 'ada@gmail.com', 'phone' => '08031234567']])
            ->assertSessionHasErrors('consent');

        Http::assertNothingSent();
        $this->assertSame(0, EventOrder::count());
    }

    public function test_events_that_are_not_set_to_register_and_pay_have_no_endpoint(): void
    {
        $event = $this->event(['cta_type' => 'none']);

        $this->post(route('events.register.submit', $event->slug), $this->answers())->assertNotFound();
    }

    // ---- confirming the payment --------------------------------------------------------------

    public function test_a_signed_webhook_confirms_the_seat_once_and_sends_one_receipt(): void
    {
        $event = $this->event();
        $order = $this->order($event);

        $this->webhook($this->success($order))->assertOk();
        $this->webhook($this->success($order))->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertSame('bank_transfer', $order->channel);
        $this->assertNotNull($order->paid_at);
        $this->assertCount(1, Mail::sent(EventPaymentReceived::class));
        $this->assertCount(1, Mail::sent(EventSeatConfirmed::class));
        $this->assertCount(1, Mail::sent(EventOrderMail::class));
    }

    public function test_an_unsigned_or_wrongly_signed_webhook_changes_nothing(): void
    {
        $order = $this->order($this->event());

        $this->webhook($this->success($order), 'someone-elses-secret')->assertUnauthorized();
        $this->postJson('/webhooks/paystack', $this->success($order))->assertUnauthorized();

        $this->assertSame('pending', $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_a_payment_for_the_wrong_amount_never_confirms_a_seat(): void
    {
        $order = $this->order($this->event());

        $this->webhook($this->success($order, ['amount' => 100]))->assertOk();

        $order->refresh();
        $this->assertSame('failed', $order->status);
        $this->assertStringContainsString('Check this payment', $order->gateway_response);
        Mail::assertNothingSent();
    }

    public function test_an_unknown_reference_and_other_events_are_ignored_safely(): void
    {
        $order = $this->order($this->event());

        $this->webhook(['event' => 'charge.success', 'data' => ['reference' => 'FE-NOPE', 'status' => 'success', 'amount' => 1, 'currency' => 'NGN']])->assertOk();
        $this->webhook(['event' => 'transfer.success', 'data' => ['reference' => $order->reference]])->assertOk();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_a_refund_notice_marks_the_order_refunded(): void
    {
        $order = $this->order($this->event(), ['status' => 'paid']);

        $this->webhook(['event' => 'refund.processed', 'data' => ['transaction_reference' => $order->reference, 'amount' => 10000, 'currency' => 'NGN']])->assertOk();
        $this->assertSame('paid', $order->fresh()->status);

        $this->webhook(['event' => 'refund.processed', 'data' => ['transaction_reference' => $order->reference, 'amount' => (string) $order->amount_kobo, 'currency' => 'NGN']])->assertOk();

        $this->assertSame('refunded', $order->fresh()->status);
    }

    public function test_the_return_page_checks_with_paystack_before_saying_paid(): void
    {
        $event = $this->event();
        $order = $this->order($event);

        $tx = fn (string $status) => ['status' => true, 'data' => [
            'reference' => $order->reference, 'status' => $status, 'amount' => 7500000, 'currency' => 'NGN', 'channel' => 'bank_transfer',
        ]];
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()->push($tx('abandoned'))->push($tx('success'))]);
        $this->get(route('events.payment.return', ['reference' => $order->reference]))
            ->assertOk()->assertSee('Waiting for your transfer')->assertDontSee('You are registered');
        $this->assertSame('pending', $order->fresh()->status);

        $this->get(route('events.payment.return', ['reference' => $order->reference]))
            ->assertOk()->assertSee('You are registered');
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_just_visiting_the_return_address_with_a_made_up_reference_confirms_nothing(): void
    {
        $order = $this->order($this->event());
        Http::fake(['api.paystack.co/*' => Http::response(['status' => false], 400)]);

        $this->get(route('events.payment.return', ['reference' => $order->reference]))->assertOk()->assertSee('Waiting for your transfer');
        $this->get(route('events.payment.return', ['reference' => 'FE-MADEUP']))->assertNotFound();

        $this->assertSame('pending', $order->fresh()->status);
    }

    // ---- showing it and managing it ----------------------------------------------------------

    public function test_the_event_page_shows_the_registration_form_and_the_fee(): void
    {
        $event = $this->event();

        $this->get('/events/cyber-biz')->assertOk()
            ->assertSee('id="register"', false)
            ->assertSee('₦75,000')
            ->assertSee('Continue to pay by bank transfer')
            ->assertSee('name="answers[email]"', false);

        config(['services.paystack.secret' => '']);
        $this->get('/events/cyber-biz')->assertOk()->assertSee('Online payment is not available')->assertDontSee('name="answers[email]"', false);
    }

    public function test_registrants_reach_the_marketing_export_only_if_they_tick_the_separate_opt_in(): void
    {
        $this->fakeInitialize();
        $event = $this->event();

        $this->register($event)->assertRedirect();
        $this->assertSame(1, FormSubmission::where('consent_given', true)->count());
        $this->assertFalse(EventOrder::firstOrFail()->marketing_opt_in);
        $this->assertSame(0, FormSubmission::readyToExport()->count());

        $this->register($event, ['email' => 'chidi@gmail.com', 'name' => 'Chidi Eze'], ['marketing_optin' => '1'])->assertRedirect();
        $optedIn = EventOrder::where('email', 'chidi@gmail.com')->firstOrFail();
        $this->assertTrue($optedIn->marketing_opt_in);
        $this->assertSame(1, FormSubmission::readyToExport()->count());
        $this->assertSame($optedIn->form_submission_id, FormSubmission::readyToExport()->value('id'));
        $this->assertSame(\App\Models\EventOrder::MARKETING_TEXT, $optedIn->submission->consent_text);
    }

    public function test_the_registrants_details_are_saved_in_full(): void
    {
        $this->fakeInitialize();
        $event = $this->event();

        $this->register($event, ['name' => 'Ada Obi', 'email' => 'ada@gmail.com', 'phone' => '08031234567', 'organisation' => 'Acme Ltd'])->assertRedirect();

        $order = EventOrder::firstOrFail();
        $this->assertSame('Ada Obi', $order->name);
        $this->assertSame('ada@gmail.com', $order->email);
        $rows = collect($order->submission->data)->pluck('value', 'key');
        $this->assertSame('Ada Obi', $rows['name']);
        $this->assertSame('08031234567', $rows['phone']);
        $this->assertSame('Acme Ltd', $rows['organisation']);
        $this->assertTrue($order->submission->consent_given);
        $this->assertNotNull($order->submission->ip_hash);
        $this->assertSame($event->id, $order->event_id);
        $this->assertSame(7500000, $order->amount_kobo);
    }

    public function test_the_two_emails_carry_the_receipt_and_the_event_summary(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('events/thumbnails/pic.jpg', 'fake-image-bytes');
        $event = $this->event(['thumbnail' => 'events/thumbnails/pic.jpg']);
        $order = $this->order($event, ['status' => 'paid', 'paid_at' => now()]);

        (new EventPaymentReceived($order))
            ->assertSeeInHtml('Your payment was successful')->assertSeeInHtml('FE-TEST1')->assertSeeInHtml('75,000.00')->assertSeeInText('Bank transfer');

        $mail = new EventSeatConfirmed($order);
        $mail->assertSeeInHtml('Congratulations, Ada')
            ->assertSeeInHtml('You are in!')
            ->assertSeeInHtml('Our office, Lagos')
            ->assertSeeInText('10:00am to 4:00pm each day')
            ->assertSeeInHtml(config('contact.phone'))
            ->assertSeeInHtml(config('contact.email'))
            ->assertSeeInHtml('Cybersecurity for Business')
            ->assertSeeInHtml('<img', false)
            ->assertSeeInText('Your reference: FE-TEST1');
    }

    public function test_a_mail_failure_never_undoes_a_confirmed_payment_and_is_retried_by_the_next_notice(): void
    {
        $order = $this->order($this->event());
        // A real mailer that cannot connect: sending throws, as it would when the mail server is down.
        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');
        config(['mail.default' => 'smtp', 'mail.mailers.smtp' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2]]);

        $this->webhook($this->success($order))->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNull($order->receipt_sent_at);
        $this->assertNull($order->welcome_sent_at);
        $this->assertNull($order->team_notified_at);
        $this->get(route('events.payment.return', ['reference' => $order->reference]))
            ->assertSee('our team will follow up with you directly')->assertDontSee('A receipt has been sent');

        app()->forgetInstance('mail.manager');
        Mail::clearResolvedInstance('mail.manager');
        config(['mail.default' => 'array']);
        Mail::fake();
        $this->webhook($this->success($order))->assertOk();

        $order->refresh();
        $this->assertNotNull($order->receipt_sent_at);
        $this->assertNotNull($order->welcome_sent_at);
        $this->assertNotNull($order->team_notified_at);
        $this->assertCount(1, Mail::sent(EventPaymentReceived::class));
        $this->assertCount(1, Mail::sent(EventSeatConfirmed::class));
        $this->assertCount(1, Mail::sent(EventOrderMail::class));
    }

    public function test_admins_can_set_an_event_to_register_and_pay_and_see_payments(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->event(['cta_type' => 'none', 'price' => null]);

        $payload = [
            'title' => $event->title, 'status' => 'published', 'location' => 'Lagos',
            'start_date' => now()->addDays(10)->format('Y-m-d H:i'), 'cta_type' => 'register',
        ];

        $this->actingAs($admin)->put(route('admin.events.update', $event), $payload)->assertSessionHasErrors('price');
        $this->actingAs($admin)->put(route('admin.events.update', $event), $payload + ['price' => 75000, 'max_attendees' => 40])->assertSessionHasNoErrors();

        $event->refresh();
        $this->assertSame('register', $event->cta_type);
        $this->assertSame(7500000, $event->feeKobo());
        $this->assertSame(40, (int) $event->max_attendees);

        $this->order($event, ['status' => 'paid', 'name' => '=HYPERLINK("x")']);
        $this->actingAs($admin)->get(route('admin.events.orders', $event))->assertOk()->assertSee('ada@gmail.com');
        $csv = $this->actingAs($admin)->get(route('admin.events.orders.export', $event))->assertOk()->streamedContent();
        $this->assertStringContainsString('FE-TEST1', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->get(route('logout'));
    }
}
