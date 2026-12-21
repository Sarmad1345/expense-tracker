<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): Response
    {
        return Inertia::render(
            'reports/Index',
            $this->reports->getReportData($request->query('month'), $request->user()),
        );
    }

    public function pdf(Request $request): HttpResponse
    {
        return $this->reports->buildPdf($request->query('month'), $request->user());
    }
}
