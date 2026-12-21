<?php

namespace App\Http\Controllers;

use App\Services\CalendarService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function __construct(private readonly CalendarService $calendar) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'calendar/Index',
            $this->calendar->getListings($request->query('month'), $request->user()),
        );
    }
}
