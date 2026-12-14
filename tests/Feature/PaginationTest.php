<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Booking;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Form;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Service;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_responses_bookings_and_event_payments_keep_their_filters_when_paginating(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $form = Form::create(['name' => 'Training enquiries', 'status' => 'open']);
        $event = $this->event(1);

        for ($index = 1; $index <= 26; $index++) {
            $form->submissions()->create(['status' => 'new', 'data' => [], 'name' => "Respondent {$index}"]);
            Booking::create([
                'name' => "Visitor {$index}", 'uid' => "booking-{$index}", 'status' => 'pending',
                'starts_at' => now()->addDays($index), 'ends_at' => now()->addDays($index)->addHour(),
            ]);
            $event->orders()->create([
                'reference' => "FE-{$index}", 'email' => "attendee{$index}@example.com", 'amount_kobo' => 7500000,
                'status' => 'paid',
            ]);
        }

        $this->assertPager(route('admin.responses.index'), ['status' => 'new', 'form' => (string) $form->id], admin: true);
        $this->assertPager(route('admin.bookings.index'), ['tab' => 'pending'], admin: true);
        $this->assertPager(route('admin.events.orders', $event), ['status' => 'paid'], admin: true);

        $calendar = route('admin.bookings.index', ['view' => 'calendar', 'month' => '2027-01']);
        $nextMonth = '/ctrl-panel-v2/bookings?view=calendar&month=2027-02';
        $this->get($calendar)->assertOk()->assertSee(e($nextMonth), false);
        $this->get($nextMonth)->assertOk()->assertSee('Bookings in February 2027')->assertSee(e('/ctrl-panel-v2/bookings?view=calendar&month=2027-01'), false);
    }

    public function test_page_builder_and_both_galleries_paginate(): void
    {
        for ($index = 1; $index <= 21; $index++) {
            Gallery::create(['title' => "Photo {$index}", 'image' => 'gallery/test.jpg', 'category' => 'Training']);
            Page::create(['title' => "Page {$index}", 'slug' => "page-{$index}", 'status' => 'published']);
        }

        $this->assertPager(route('gallery'), ['category' => 'Training']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->assertPager(route('admin.gallery.index'), ['category' => 'Training'], admin: true);
        $this->assertPager(route('pb.pages'), admin: true);
    }

    public function test_public_events_and_services_page_links_work(): void
    {
        $category = EventCategory::create(['slug' => 'training', 'name' => 'Training']);
        for ($index = 1; $index <= 13; $index++) {
            $this->event($index, $category);
        }
        for ($index = 1; $index <= 7; $index++) {
            Service::create(['title' => "Service {$index}", 'slug' => "service-{$index}"]);
        }

        $this->assertPager(route('events.index'), ['when' => 'upcoming', 'category' => 'training']);
        $this->assertPager(route('services'));
        $service = $this->get(route('services.show', 'service-2'))->assertOk();
        $service->assertSee(route('services.show', 'service-1'))->assertSee(route('services.show', 'service-3'));
    }

    public function test_blog_index_comments_and_article_navigation_follow_their_links(): void
    {
        for ($index = 1; $index <= 7; $index++) {
            $post = Blog::create([
                'title' => "Article {$index}", 'slug' => "article-{$index}", 'category' => 'Training',
                'is_published' => true, 'published_at' => now()->subDays($index),
            ]);
            $post->details()->create(['type' => 'paragraph', 'content' => 'Article body.']);
        }
        $post = Blog::where('slug', 'article-3')->firstOrFail();
        Blog::create([
            'title' => 'Unpublished article', 'slug' => 'unpublished-article',
            'is_published' => false, 'published_at' => $post->published_at,
        ])->details()->create(['type' => 'paragraph', 'content' => 'Draft body.']);
        for ($index = 1; $index <= 11; $index++) {
            $post->comments()->create(['name' => "Reader {$index}", 'email' => "reader{$index}@example.com", 'body' => "Comment {$index}"]);
        }

        $this->assertPager(route('blog'));
        $this->assertPager(route('blogs.show', $post->slug), fragment: 'comments');
        $article = $this->get(route('blogs.show', $post->slug))->assertOk();
        $this->assertSame(route('blogs.show', 'article-2'), $this->xpath($article)->evaluate('string(//a[@aria-label="Previous article"]/@href)'));
        $this->assertSame(route('blogs.show', 'article-4'), $this->xpath($article)->evaluate('string(//a[@aria-label="Next article"]/@href)'));
        $this->get(route('blogs.show', 'article-1'))->assertOk()->assertDontSee('aria-label="Previous article"', false);
        $this->get(route('blogs.show', 'article-7'))->assertOk()->assertDontSee('aria-label="Next article"', false);
        $this->get(route('blog', ['page' => 2]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonStructure(['blogs', 'pagination']);
    }

    private function assertPager(string $url, array $filters = [], bool $admin = false, ?string $fragment = null): void
    {
        $pager = '//nav[@aria-label="Pagination Navigation"]';
        $first = $this->get($url . ($filters ? '?' . http_build_query($filters) : ''))->assertOk();
        $firstPage = $this->xpath($first);
        $next = $firstPage->evaluate("string({$pager}//a[@rel='next']/@href)");
        $this->assertSame(1.0, $firstPage->evaluate("count({$pager}//a[@rel='next' and @aria-label='Next page'])"), $url);
        $this->assertSame(0.0, $firstPage->evaluate("count({$pager}//svg | {$pager}//a[@rel='prev'])"), $url);
        $this->assertStringContainsString($admin ? 'page-link' : 'page-numbers', $firstPage->evaluate("string({$pager}//a[@rel='next']/@class)"));
        parse_str(parse_url($next, PHP_URL_QUERY) ?? '', $nextQuery);
        $this->assertEquals($filters + ['page' => '2'], $nextQuery, $next);
        $this->assertSame($fragment, parse_url($next, PHP_URL_FRAGMENT));

        $lastPage = $this->xpath($this->get($next)->assertOk());
        $this->assertSame('2', trim($lastPage->evaluate("string({$pager}//*[@aria-current='page'])")), $url);
        $this->assertSame(0.0, $lastPage->evaluate("count({$pager}//a[@rel='next'])"), $url);
        $previous = $lastPage->evaluate("string({$pager}//a[@rel='prev' and @aria-label='Previous page']/@href)");
        parse_str(parse_url($previous, PHP_URL_QUERY) ?? '', $previousQuery);
        $this->assertEquals($filters + ['page' => '1'], $previousQuery, $previous);
    }

    private function xpath(TestResponse $response): DOMXPath
    {
        $document = new DOMDocument();
        @$document->loadHTML($response->getContent());

        return new DOMXPath($document);
    }

    private function event(int $index, ?EventCategory $category = null): Event
    {
        return Event::create([
            'title' => "Training {$index}", 'slug' => "training-{$index}", 'type' => 'training',
            'start_date' => now()->addDays($index), 'end_date' => now()->addDays($index)->addHour(),
            'location' => 'Lagos', 'short_description' => 'Training event.',
            'category_id' => $category?->id, 'status' => 'published',
        ]);
    }
}
