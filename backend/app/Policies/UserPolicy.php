<?php

namespace App\Policies;

class UserPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = false;
}
