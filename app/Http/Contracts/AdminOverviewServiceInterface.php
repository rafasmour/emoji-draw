<?php

namespace App\Http\Contracts;

use App\DataObjects\AdminOverview;

interface AdminOverviewServiceInterface
{
    /**
     * Read-only snapshot of live rooms, players, users, lifetime stats and terms.
     */
    public function overview(): AdminOverview;
}
