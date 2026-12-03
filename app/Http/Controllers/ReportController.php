<?php

namespace App\Http\Controllers;

use App\Http\Requests\OperationalReportRequest;
use App\Services\OperationalReports;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function orders(OperationalReportRequest $request, OperationalReports $reports): View
    {
        $filters = $request->filters();

        return view('reports.orders', $reports->orders($request->user(), $filters) + ['filters' => $filters]);
    }

    public function stock(OperationalReportRequest $request, OperationalReports $reports): View
    {
        $filters = $request->filters();

        return view('reports.stock', $reports->stock($request->user(), $filters) + ['filters' => $filters]);
    }

    public function production(OperationalReportRequest $request, OperationalReports $reports): View
    {
        $filters = $request->filters();

        return view('reports.production', $reports->production($request->user(), $filters) + ['filters' => $filters]);
    }
}
