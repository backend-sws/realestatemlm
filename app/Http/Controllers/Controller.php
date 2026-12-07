<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Traits\RespondsWithServiceResult;

abstract class Controller
{
    use RespondsWithServiceResult;
}
