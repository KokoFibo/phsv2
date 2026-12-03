<?php

namespace App\Http\Controllers;

use App\Support\Birthdays;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON feed for the dashboard birthday card: one day, one page, so the card can update on its own. */
class BirthdayController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $today = CarbonImmutable::today();
        $date = Birthdays::clampDate($request->query('date'), $today);

        return response()->json(Birthdays::forDate($date, $today, (int) $request->query('page', 1)));
    }
}
