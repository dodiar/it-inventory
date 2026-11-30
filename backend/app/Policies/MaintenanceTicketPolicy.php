<?php

namespace App\Policies;

class MaintenanceTicketPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = true;
}
