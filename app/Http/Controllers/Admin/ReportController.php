<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesReports;
use App\Http\Controllers\Controller;

class ReportController extends Controller
{
    use HandlesReports;

    protected string $prefix = 'admin';

    public function index(\Illuminate\Http\Request $r)  { return $this->reportIndex($r); }
    public function print(\Illuminate\Http\Request $r)  { return $this->reportPrint($r); }
    public function pdf(\Illuminate\Http\Request $r)    { return $this->reportPdf($r); }
    public function excel(\Illuminate\Http\Request $r)  { return $this->reportExcel($r); }
}
