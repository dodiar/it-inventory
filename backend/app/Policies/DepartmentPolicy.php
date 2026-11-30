<?php

namespace App\Policies;

class DepartmentPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = false;
}
