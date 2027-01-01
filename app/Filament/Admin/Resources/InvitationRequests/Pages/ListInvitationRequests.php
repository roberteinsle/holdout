<?php

namespace App\Filament\Admin\Resources\InvitationRequests\Pages;

use App\Filament\Admin\Resources\InvitationRequests\InvitationRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListInvitationRequests extends ListRecords
{
    protected static string $resource = InvitationRequestResource::class;
}
