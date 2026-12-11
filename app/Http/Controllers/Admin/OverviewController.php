<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildAdminOverview;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class OverviewController extends Controller
{
    /**
     * The administration home: today's figures and what needs attention.
     */
    public function __invoke(BuildAdminOverview $buildAdminOverview): Response
    {
        return Inertia::render('admin/overview', $buildAdminOverview->handle());
    }
}
