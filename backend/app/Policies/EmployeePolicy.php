<?php

namespace App\Policies;

class EmployeePolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = true;
}
