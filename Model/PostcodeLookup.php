<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Model;

use Exception;
use Magento\Framework\HTTP\Client\Curl;
use Magento\Framework\Serialize\Serializer\Json;
use WebSupportDesk\PostCodeApi\Api\Data\AddressResultInterface;
use WebSupportDesk\PostCodeApi\Api\Data\LookupResultInterface;
use WebSupportDesk\PostCodeApi\Api\PostcodeLookupInterface;
use WebSupportDesk\PostCodeApi\Model\Data\AddressResult;
use WebSupportDesk\PostCodeApi\Model\Data\LookupResult;

class PostcodeLookup implements PostcodeLookupInterface
{
    private const PDOK_SEARCH_URL = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free';

    public function __construct(
        private readonly Curl $curl,
        private readonly Json $jsonSerializer,
        private readonly Config $moduleConfig
    ) {
    }

    /**
     * @inheritdoc
     */
    public function lookup(
        string $postcode,
        string $houseNumber,
        string $houseNumberAddition = ''
    ): LookupResultInterface {
        if (!$this->moduleConfig->isModuleEnabled()) {
            return $this->buildConfigBlockedResult(
                $postcode,
                $houseNumber,
                $houseNumberAddition,
                'Postcode lookup is disabled in configuration.'
            );
        }
        if (!$this->moduleConfig->isApiModeOnline()) {
            return $this->buildConfigBlockedResult(
                $postcode,
                $houseNumber,
                $houseNumberAddition,
                'Postcode lookup API is set to offline in configuration.'
            );
        }

        $normalizedPostcode = strtoupper(str_replace(' ', '', $postcode));
        $houseNumberInt = (int)preg_replace('/^(\d+).*/', '$1', trim($houseNumber));
        if ($houseNumberInt < 1) {
            $houseNumberInt = (int)preg_replace('/\D+/', '', $houseNumber);
        }
        $additionNormalized = strtoupper(trim(str_replace(' ', '', $houseNumberAddition)));

        $requestUrl = $this->buildPdokRequestUrl($normalizedPostcode, $houseNumberInt);

        $responseCode = null;
        $responseBody = null;
        $success = 0;
        $responseData = [];
        $numFound = null;
        $address = [
            'street' => null,
            'city' => null,
            'municipality' => null,
            'province' => null,
            'display_address' => null,
        ];

        try {
            $this->curl->get($requestUrl);
            $responseCode = $this->curl->getStatus();
            $responseBody = $this->curl->getBody();

            if ($responseCode >= 200 && $responseCode < 300 && !empty($responseBody)) {
                $responseData = $this->jsonSerializer->unserialize($responseBody);
                if (isset($responseData['response']['numFound'])) {
                    $numFound = (int)$responseData['response']['numFound'];
                }
                $docs = $responseData['response']['docs'] ?? [];
                $match = $this->pickBestAddressDoc($docs, $additionNormalized, $houseNumberInt);

                if ($match !== null) {
                    $success = 1;
                    $street = $this->resolveStreetFromPdokDoc($match);
                    $address = [
                        'street' => $street !== '' ? $street : null,
                        'city' => $match['woonplaatsnaam'] ?? null,
                        'municipality' => $match['gemeentenaam'] ?? null,
                        'province' => $match['provincienaam'] ?? null,
                        'display_address' => $match['weergavenaam'] ?? null,
                    ];
                }
            }
        } catch (Exception $exception) {
            $responseBody = $exception->getMessage();
        }

        $addressResult = $this->buildAddressResult($address);

        return new LookupResult(
            (bool)$success,
            $normalizedPostcode,
            $houseNumber,
            $houseNumberAddition,
            $responseCode,
            $requestUrl,
            $numFound,
            $addressResult,
            $this->jsonSerializer->serialize($responseData ?: []),
            $responseBody
        );
    }

    /**
     * @param array<string, mixed> $address
     */
    private function buildAddressResult(array $address): ?AddressResultInterface
    {
        $street = $address['street'] ?? null;
        $city = $address['city'] ?? null;
        $municipality = $address['municipality'] ?? null;
        $province = $address['province'] ?? null;
        $displayAddress = $address['display_address'] ?? null;

        if (
            $street === null
            && $city === null
            && $municipality === null
            && $province === null
            && $displayAddress === null
        ) {
            return null;
        }

        return new AddressResult(
            $street,
            $city,
            $municipality,
            $province,
            $displayAddress
        );
    }

    /**
     * PDOK does not always populate straatnaam; fall back to other fields or parse weergavenaam.
     *
     * @param array<string, mixed> $doc
     */
    private function resolveStreetFromPdokDoc(array $doc): string
    {
        foreach (['straatnaam', 'openbareruimte_naam', 'straatnaam_verkort'] as $key) {
            if (!empty($doc[$key]) && is_string($doc[$key])) {
                $value = trim($doc[$key]);
                if ($value !== '') {
                    return $value;
                }
            }
        }

        $display = isset($doc['weergavenaam']) ? trim((string)$doc['weergavenaam']) : '';
        if ($display === '') {
            return '';
        }

        $parts = explode(',', $display, 2);
        $first = trim($parts[0]);
        if ($first === '') {
            return '';
        }

        // First segment is often "Hoofdstraat 15" or "Hoofdstraat 15 A" — keep street name only for line 1.
        $streetOnly = preg_replace('/\s+\d+[a-zA-Z]?(?:-\d+)?(?:\s+[a-zA-Z])?$/u', '', $first);
        $streetOnly = trim((string)$streetOnly);

        return $streetOnly !== '' ? $streetOnly : $first;
    }

    private function buildPdokRequestUrl(string $postcode, int $houseNumber): string
    {
        $queryParts = [
            'q' => '*:*',
            'fq' => [
                'type:adres',
                'postcode:' . $postcode,
                'huisnummer:' . $houseNumber,
            ],
            'rows' => 50,
        ];

        $parts = [];
        foreach ($queryParts as $key => $value) {
            if ($key === 'fq' && is_array($value)) {
                foreach ($value as $fq) {
                    $parts[] = 'fq=' . rawurlencode($fq);
                }
            } else {
                $parts[] = $key . '=' . rawurlencode((string)$value);
            }
        }

        return self::PDOK_SEARCH_URL . '?' . implode('&', $parts);
    }

    /**
     * @param array<int, array<string, mixed>> $docs
     * @return array<string, mixed>|null
     */
    private function pickBestAddressDoc(array $docs, string $additionNormalized, int $houseNumber): ?array
    {
        if ($docs === []) {
            return null;
        }

        $filtered = $docs;
        if ($additionNormalized !== '') {
            $filtered = array_values(array_filter(
                $docs,
                fn (array $doc): bool => $this->docMatchesAddition($doc, $additionNormalized)
            ));
        }

        if ($filtered === []) {
            // If a specific addition does not match, gracefully fall back
            // to the best address for postcode + house number.
            $filtered = $docs;
        }

        if (count($filtered) === 1) {
            return $filtered[0];
        }

        if ($additionNormalized === '') {
            foreach ($filtered as $doc) {
                $hn = (string)($doc['huis_nlt'] ?? '');
                if ($hn !== '' && (int)preg_replace('/\D.*/', '', $hn) === $houseNumber) {
                    $letter = (string)($doc['huisletter'] ?? '');
                    $toevoeg = (string)($doc['huisnummertoevoeging'] ?? '');
                    if ($letter === '' && $toevoeg === '') {
                        return $doc;
                    }
                }
            }
        }

        return $filtered[0];
    }

    /**
     * @param array<string, mixed> $doc
     */
    private function docMatchesAddition(array $doc, string $additionNormalized): bool
    {
        if ($additionNormalized === '') {
            return true;
        }

        $letter = strtoupper((string)($doc['huisletter'] ?? ''));
        $toevoeg = strtoupper((string)($doc['huisnummertoevoeging'] ?? ''));
        $nlt = strtoupper((string)($doc['huis_nlt'] ?? ''));

        if (strlen($additionNormalized) === 1 && ctype_alpha($additionNormalized)) {
            return $letter === $additionNormalized;
        }

        if ($toevoeg !== '' && str_contains($toevoeg, $additionNormalized)) {
            return true;
        }

        return str_contains($nlt, $additionNormalized);
    }

    private function buildConfigBlockedResult(
        string $postcode,
        string $houseNumber,
        string $houseNumberAddition,
        string $message
    ): LookupResultInterface {
        $normalizedPostcode = strtoupper(str_replace(' ', '', $postcode));

        return new LookupResult(
            false,
            $normalizedPostcode,
            $houseNumber,
            $houseNumberAddition,
            null,
            '',
            null,
            null,
            '{}',
            $message
        );
    }

}
