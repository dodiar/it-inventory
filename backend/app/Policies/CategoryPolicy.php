<?php

namespace App\Policies;

class CategoryPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = true;
}
