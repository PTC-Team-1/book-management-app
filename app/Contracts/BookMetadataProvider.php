<?php

namespace App\Contracts;

interface BookMetadataProvider
{
    /**
     * @return array{title: string, author: string, publisher: string, published_date: string, description: string, thumbnail: string}|null
     */
    public function lookup(string $isbn): ?array;
}
