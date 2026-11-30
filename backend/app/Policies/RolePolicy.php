<?php

namespace App\Policies;

class RolePolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = false;
}
