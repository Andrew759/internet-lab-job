<?php

namespace App\Service;

use JetBrains\PhpStorm\NoReturn;

class SelfCheckService
{
    #[NoReturn]
    function do()
    {
        dd('service is health');
    }
}