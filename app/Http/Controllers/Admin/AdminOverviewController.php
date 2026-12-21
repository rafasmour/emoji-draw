<?php

namespace App\Http\Controllers\Admin;

use App\Http\Contracts\AdminOverviewServiceInterface;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class AdminOverviewController extends Controller
{
    public function __construct(
        private AdminOverviewServiceInterface $adminOverviewService,
    ) {}

    public function __invoke(): Response
    {
        return Inertia::render('admin/overview', [
            'overview' => fn () => $this->adminOverviewService->overview(),
        ]);
    }
}
