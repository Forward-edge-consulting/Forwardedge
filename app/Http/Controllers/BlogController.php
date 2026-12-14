<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogController extends Controller
{
    private const DISPLAY_DATE = 'COALESCE(published_at, created_at)';

    public function index(Request $request)
    {
        $blogs = Blog::with(['author', 'details'])->published()
            ->orderByRaw(self::DISPLAY_DATE . ' DESC')->orderByDesc('id')->paginate(6);

        $categories = Blog::published()->whereNotNull('category')->where('category', '!=', '')->select('category', DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->pluck('count', 'category');

        $latestPosts = Blog::published()->orderByRaw(self::DISPLAY_DATE . ' DESC')->orderByDesc('id')->take(3)->get();
        $data = compact('blogs', 'categories', 'latestPosts');

        if ($request->ajax()) {
            return response()->json([
                'blogs' => view('user.pages.blog', $data)->render(),
                'pagination' => (string) $blogs->links('pagination::bootstrap-4'),
            ]);
        }

        return view('user.pages.blog', $data);
    }

    public function show($slug)
    {
        $blog = Blog::with(['author', 'details'])->where('slug', $slug)->firstOrFail();

        // Drafts and scheduled posts are visible only to a signed-in admin, as a preview.
        $isPreview = !$blog->isLive();
        if ($isPreview && auth()->user()?->role !== 'admin') {
            abort(404);
        }

        // Related posts: same category, excluding current blog
        $relatedBlogs = Blog::published()->where('category', $blog->category)
            ->where('id', '!=', $blog->id)
            ->latest()
            ->take(3)
            ->get();

        if ($blog->details->isEmpty() && !$isPreview) {
            return redirect()->route('blog')->with('error', 'No details available for this post yet.');
        }
        // Blog categories with counts
        $categories = Blog::published()->whereNotNull('category')->where('category', '!=', '')->select('category', DB::raw('COUNT(*) as count'))
            ->groupBy('category')
            ->pluck('count', 'category');

        $firstSection = $blog->details->first();
        $excerpt = Str::limit(strip_tags($blog->meta_description ?: ($blog->excerpt ?: ($firstSection->content ?? $blog->title))), 160);

        seo()->set([
            'title'       => ($blog->meta_title ?: $blog->title) . ' | ' . config('seo.site_name', config('app.name')),
            'description' => $excerpt,
            'image'       => $blog->thumbnail ? asset('storage/' . $blog->thumbnail) : null,
        ], true);

        $comments = \App\Models\BlogComment::with(['replies', 'user'])
            ->where('blog_id', $blog->id)
            ->whereNull('parent_id')
            ->latest()
            ->paginate(10)->fragment('comments');

        $previousPostSlug = $isPreview ? null : $this->adjacentPostSlug($blog, newer: true);
        $nextPostSlug = $isPreview ? null : $this->adjacentPostSlug($blog, newer: false);

        return view('user.pages.blog_details', compact('blog', 'relatedBlogs', 'categories', 'comments', 'isPreview', 'previousPostSlug', 'nextPostSlug'));
    }

    private function adjacentPostSlug(Blog $blog, bool $newer): ?string
    {
        $date = $blog->getRawOriginal('published_at') ?? $blog->getRawOriginal('created_at');
        $direction = $newer ? 'asc' : 'desc';
        $operator = $newer ? '>' : '<';

        return Blog::published()->whereHas('details')
            ->where(function (Builder $query) use ($blog, $date, $operator) {
                $query->whereRaw(self::DISPLAY_DATE . " {$operator} ?", [$date])
                    ->orWhere(fn (Builder $query) => $query->whereRaw(self::DISPLAY_DATE . ' = ?', [$date])->where('id', $operator, $blog->id));
            })
            ->orderByRaw(self::DISPLAY_DATE . ' ' . $direction)->orderBy('id', $direction)
            ->value('slug');
    }
}
