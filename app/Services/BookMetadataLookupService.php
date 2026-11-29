<?php

namespace App\Services;

use App\Contracts\BookMetadataProvider;
use App\Exceptions\BookMetadataProviderConfigurationException;

class BookMetadataLookupService
{
    /**
     * @return array{title: string, author: string, publisher: string, published_date: string, description: string, thumbnail: string}|null
     */
    public function lookup(string $isbn): ?array
    {
        return $this->provider()->lookup($isbn);
    }

    private function provider(): BookMetadataProvider
    {
        $provider = config('services.book_metadata.provider');
        $providerClass = is_string($provider)
            ? config("services.book_metadata.providers.{$provider}")
            : null;

        if (! is_string($providerClass) || ! class_exists($providerClass)) {
            throw new BookMetadataProviderConfigurationException('書誌情報APIの設定が不正です。');
        }

        $provider = app($providerClass);
        if (! $provider instanceof BookMetadataProvider) {
            throw new BookMetadataProviderConfigurationException('書誌情報APIの実装が不正です。');
        }

        return $provider;
    }
}
