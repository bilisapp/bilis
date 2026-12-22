<?php

namespace App\Http\Controllers;

use App\Services\Plans\PlanLimits;
use Illuminate\View\View;

/**
 * The public features page. Retention and the request ceiling it quotes come
 * from `PlanLimits`, like the pricing page.
 */
class FeaturesController extends Controller
{
    public function __invoke(PlanLimits $limits): View
    {
        return view('marketing.features', ['free' => $limits->free()]);
    }
}
