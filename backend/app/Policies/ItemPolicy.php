<?php

namespace App\Policies;

class ItemPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = true;
}
