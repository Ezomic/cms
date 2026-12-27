<?php

namespace App\Http\Controllers;

use App\Models\CtaClick;
use App\Support\AutomatedTraffic;
use App\Support\PageViewToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Takes the report the script in the public layout sends when a visitor
 * clicks one of the contact buttons (CMS-176). Same rules as a page view
 * (CMS-175): the page comes from the token the page was served with, and
 * declared crawlers are answered without a row.
 */
class CtaClickController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = $request->input('token');
        $path = PageViewToken::path(is_string($token) ? $token : null);
        $button = $request->input('button');

        if ($path === null || ! is_string($button) || ! array_key_exists($button, CtaClick::BUTTONS)) {
            return response()->noContent(422);
        }

        if (AutomatedTraffic::is($request->userAgent())) {
            return response()->noContent();
        }

        // Counting is never worth an error in the visitor's browser.
        rescue(fn () => CtaClick::create(['button' => $button, 'path' => Str::limit($path, 255, '')]));

        return response()->noContent();
    }
}
