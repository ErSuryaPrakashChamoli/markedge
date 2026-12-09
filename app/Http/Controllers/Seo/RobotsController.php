<?php

namespace App\Http\Controllers\Seo;

use App\Http\Controllers\Controller;
use App\Seo\RobotsBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /**
     * The file is edited in the admin, so browsers and CDNs must check back on every request instead of
     * keeping a copy; the ETag turns an unchanged check into an empty 304.
     */
    public function __invoke(Request $request, RobotsBuilder $robots): Response
    {
        $response = response($robots->build(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);

        $response->setCache(['public' => true, 'no_cache' => true, 'etag' => hash('xxh128', $response->getContent())]);
        $response->isNotModified($request);

        return $response;
    }
}
