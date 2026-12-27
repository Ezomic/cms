<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Profile;
use App\Support\PageViewToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The public blog (CMS-169): a list of published posts, newest first, and a
 * page per post. Server-rendered Blade like the rest of the public site.
 */
class BlogController extends Controller
{
    public function index(): View
    {
        return view('blog', [
            'profile' => Profile::current(),
            'posts' => Post::published()->latest('published_at')->latest('id')->get(),
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $post = Post::published()->where('slug', $slug)->first();

        if ($post === null) {
            // The July 2026 posts were taken down for good. Their addresses are
            // still out there, so they lead to the list instead of a dead end.
            abort_unless(in_array($slug, Post::RETIRED_SLUGS, true), 404);

            return redirect(localized_route('blog.index'), 301);
        }

        return view('blog-post', [
            'profile' => Profile::current(),
            'post' => $post,
            'pageViewToken' => PageViewToken::forRequest(request()),
        ]);
    }
}
