<?php

namespace App;

interface HasAttributeKeyLabels
{
    /**
     * @return array<string, string>
     */
    public function getAttributeKeyLabels(): array;
}
