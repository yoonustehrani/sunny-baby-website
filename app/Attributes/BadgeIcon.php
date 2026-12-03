<?php

namespace App\Attributes;

#[\Attribute]
class BadgeIcon {
    public function __construct(public string $value) { }
} 