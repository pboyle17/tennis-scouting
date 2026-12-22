<?php

namespace App\Exceptions;

use Exception;

class UstaSessionExpiredException extends Exception
{
    public function __construct(string $message = 'TennisLink session expired or missing. Log in to TennisLink in a browser, copy the Cookie header and save it on the Configurations page.')
    {
        parent::__construct($message);
    }
}
