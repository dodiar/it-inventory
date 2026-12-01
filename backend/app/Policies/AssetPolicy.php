<?php

namespace App\Policies;

class AssetPolicy extends BaseInventoryPolicy
{
    protected bool $staffCanWrite = true;
}
