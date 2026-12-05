<?php

namespace App\Contracts;

interface SmsChannelInterface
{
    public function send(string $phoneNumber, string $message): bool;
}
