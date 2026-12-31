<?php

namespace App\Services\Auth;

use App\Models\OrganizationSsoConnection;
use App\Services\Oidc\IssuerResolver;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;

class SamlService
{
    public function buildAuthnRequestRedirect(OrganizationSsoConnection $connection, string $acsUrl): string
    {
        $ssoUrl = (string) $connection->saml_sso_url;
        if ($ssoUrl === '') {
            throw ValidationException::withMessages(['saml_sso_url' => ['SAML SSO URL is not configured.']]);
        }

        $id = '_'.Str::random(32);
        request()->session()->put('authzio_saml_request_id', $id);

        $issuer = e($this->spEntityId($connection));
        $destination = e($ssoUrl);
        $acs = e($acsUrl);

        $xml = '<samlp:AuthnRequest xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol"'
            .' xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion"'
            .' ID="'.e($id).'" Version="2.0" IssueInstant="'.now()->toIso8601String().'"'
            .' ProtocolBinding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST"'
            .' Destination="'.$destination.'" AssertionConsumerServiceURL="'.$acs.'">'
            .'<saml:Issuer>'.$issuer.'</saml:Issuer>'
            .'</samlp:AuthnRequest>';

        $deflated = gzdeflate($xml);
        $encoded = base64_encode((string) $deflated);
        $separator = str_contains($ssoUrl, '?') ? '&' : '?';

        return $ssoUrl.$separator.'SAMLRequest='.urlencode($encoded).'&RelayState='.urlencode((string) request()->session()->getId());
    }

    public function spEntityId(OrganizationSsoConnection $connection): string
    {
        $issuer = app(IssuerResolver::class)->issuerUrl($connection->organization);

        return rtrim($issuer, '/').'/oauth/sso/'.$connection->id.'/metadata';
    }

    public function acsUrl(OrganizationSsoConnection $connection): string
    {
        $issuer = app(IssuerResolver::class)->issuerUrl($connection->organization);

        return rtrim($issuer, '/').'/oauth/sso/'.$connection->id.'/callback';
    }

    public function resolveAssertion(OrganizationSsoConnection $connection, string $samlResponse): SocialiteUser
    {
        $xml = base64_decode($samlResponse, true);
        if (! is_string($xml) || trim($xml) === '') {
            throw ValidationException::withMessages(['SAMLResponse' => ['Invalid SAMLResponse.']]);
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAMLResponse is not valid XML.']]);
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('samlp', 'urn:oasis:names:tc:SAML:2.0:protocol');
        $xpath->registerNamespace('saml', 'urn:oasis:names:tc:SAML:2.0:assertion');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        $assertion = $xpath->query('//saml:Assertion')->item(0);
        if (! $assertion instanceof DOMElement) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAMLResponse has no assertion.']]);
        }

        $this->verifySignature($document, $xpath, $connection);
        $this->validateConditions($xpath, $connection, $assertion);

        $assertionId = $assertion->getAttribute('ID');
        if ($assertionId !== '' && ! Cache::add('saml:assertion:'.$assertionId, true, 600)) {
            throw ValidationException::withMessages(['SAMLResponse' => ['This SAML assertion was already used.']]);
        }

        $nameIdNode = $xpath->query('.//saml:Subject/saml:NameID', $assertion)->item(0);
        $nameId = trim((string) ($nameIdNode !== null ? $nameIdNode->textContent : ''));
        if ($nameId === '') {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML assertion has no NameID.']]);
        }

        $attributes = [];
        foreach ($xpath->query('.//saml:Attribute', $assertion) as $attributeNode) {
            if (! $attributeNode instanceof DOMElement) {
                continue;
            }
            $name = $attributeNode->getAttribute('Name') ?: $attributeNode->getAttribute('FriendlyName');
            $values = [];
            foreach ($xpath->query('.//saml:AttributeValue', $attributeNode) as $valueNode) {
                $values[] = trim((string) $valueNode->textContent);
            }
            if ($name !== '') {
                $attributes[$name] = count($values) === 1 ? $values[0] : $values;
            }
        }

        $rawMap = $connection->getAttribute('attribute_mappings');
        $map = is_array($rawMap) ? $rawMap : [];
        $email = $this->attributeValue($attributes, $map['email'] ?? null)
            ?? $this->attributeValue($attributes, ['email', 'mail', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress', 'urn:oid:0.9.2342.19200300.100.1.3'])
            ?? (str_contains($nameId, '@') ? $nameId : null);
        if ($email === null || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML assertion did not include an email address.']]);
        }

        $firstName = $this->attributeValue($attributes, $map['first_name'] ?? null)
            ?? $this->attributeValue($attributes, ['firstName', 'givenName', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname']);
        $lastName = $this->attributeValue($attributes, $map['last_name'] ?? null)
            ?? $this->attributeValue($attributes, ['lastName', 'surname', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname']);
        $name = $this->attributeValue($attributes, $map['name'] ?? null)
            ?? $this->attributeValue($attributes, ['displayName', 'name', 'cn', 'http://schemas.xmlsoap.org/ws/2005/05/identity/claims/name']);
        if ($name === null) {
            $name = trim(((string) $firstName).' '.((string) $lastName));
        }
        if ($name === '') {
            $name = Str::before($email, '@');
        }

        $profile = [
            'sub' => $nameId,
            'email' => strtolower($email),
            'email_verified' => true,
            'name' => $name,
            'preferred_username' => Str::before($email, '@'),
            'groups' => $this->attributeValue($attributes, $map['groups'] ?? null) ?? $this->attributeValue($attributes, ['groups', 'roles', 'memberOf']),
            'raw_attributes' => $attributes,
        ];

        return (new SocialiteUser)->setRaw($profile)->map([
            'id' => $nameId,
            'nickname' => Str::before($email, '@'),
            'name' => $name,
            'email' => strtolower($email),
            'avatar' => $this->attributeValue($attributes, $map['avatar'] ?? null) ?? $this->attributeValue($attributes, ['avatar', 'picture']),
        ]);
    }

    /**
     * @return array{entity_id: string|null, sso_url: string|null, slo_url: string|null, certificate: string|null}
     */
    public function discoverMetadata(string $url): array
    {
        $response = Http::timeout(10)->accept('application/samlmetadata+xml, application/xml, text/xml')->get($url);
        if (! $response->successful()) {
            throw ValidationException::withMessages(['metadata_url' => ['Could not fetch SAML metadata.']]);
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($response->body(), LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            throw ValidationException::withMessages(['metadata_url' => ['SAML metadata is not valid XML.']]);
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('md', 'urn:oasis:names:tc:SAML:2.0:metadata');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        $entityDescriptor = $xpath->query('//md:EntityDescriptor')->item(0);
        $certificate = $xpath->query('//md:KeyDescriptor[contains(@use, "signing") or not(@use)]//ds:X509Certificate')->item(0)
            ?? $xpath->query('//md:KeyDescriptor//ds:X509Certificate')->item(0);

        return [
            'entity_id' => $entityDescriptor instanceof DOMElement ? $entityDescriptor->getAttribute('entityID') : null,
            'sso_url' => $this->metadataEndpoint($xpath, 'HTTP-Redirect'),
            'slo_url' => $this->metadataEndpoint($xpath, 'HTTP-Redirect', 'SingleLogoutService'),
            'certificate' => $certificate !== null ? $this->formatCertificate(trim($certificate->textContent)) : null,
        ];
    }

    private function metadataEndpoint(DOMXPath $xpath, string $binding, string $service = 'SingleSignOnService'): ?string
    {
        $nodes = $xpath->query('//md:'.$service.'[@Binding="urn:oasis:names:tc:SAML:2.0:bindings:'.$binding.'"]');
        if ($nodes === false) {
            return null;
        }
        $node = $nodes->item(0);

        return $node instanceof DOMElement ? $node->getAttribute('Location') : null;
    }

    private function formatCertificate(string $raw): string
    {
        $raw = preg_replace('/\s+/', '', $raw) ?? $raw;

        return "-----BEGIN CERTIFICATE-----\n".chunk_split($raw, 64, "\n")."-----END CERTIFICATE-----\n";
    }

    private function verifySignature(DOMDocument $document, DOMXPath $xpath, OrganizationSsoConnection $connection): void
    {
        $certificate = trim((string) $connection->saml_x509_cert);
        if ($certificate === '') {
            throw ValidationException::withMessages(['saml_x509_cert' => ['SAML IdP certificate is not configured.']]);
        }

        if (! str_contains($certificate, 'BEGIN CERTIFICATE')) {
            $certificate = $this->formatCertificate($certificate);
        }

        $publicKey = openssl_pkey_get_public($certificate);
        if ($publicKey === false) {
            throw ValidationException::withMessages(['saml_x509_cert' => ['SAML IdP certificate is invalid.']]);
        }

        $signatureNode = $xpath->query('//ds:Signature')->item(0);
        if (! $signatureNode instanceof DOMElement) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML response is not signed.']]);
        }

        $signedInfo = $xpath->query('.//ds:SignedInfo', $signatureNode)->item(0);
        $signatureValue = $xpath->query('.//ds:SignatureValue', $signatureNode)->item(0);
        if (! $signedInfo instanceof DOMElement || $signatureValue === null) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML signature is incomplete.']]);
        }

        $reference = $xpath->query('.//ds:Reference', $signedInfo)->item(0);
        if (! $reference instanceof DOMElement) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML signature has no reference.']]);
        }

        $uri = ltrim($reference->getAttribute('URI'), '#');
        $target = $xpath->query('//*[@ID="'.$uri.'"] | //*[@Id="'.$uri.'"]')->item(0);
        if (! $target instanceof DOMElement) {
            throw ValidationException::withMessages(['SAMLResponse' => ['Signed SAML element was not found.']]);
        }

        $targetCopy = $target->cloneNode(true);
        $copyDoc = new DOMDocument;
        $copyDoc->appendChild($copyDoc->importNode($targetCopy, true));
        $copyXpath = new DOMXPath($copyDoc);
        $copyXpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');
        $embedded = $copyXpath->query('//ds:Signature')->item(0);
        if ($embedded !== null) {
            $embedded->parentNode?->removeChild($embedded);
        }

        $digestNode = $xpath->query('.//ds:DigestValue', $reference)->item(0);
        $canonicalTarget = $copyDoc->documentElement?->C14N(true) ?? '';
        $computedDigest = base64_encode(hash('sha256', $canonicalTarget, true));
        if ($digestNode === null || ! hash_equals(trim($digestNode->textContent), $computedDigest)) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML assertion digest does not match.']]);
        }

        $canonicalSignedInfo = $signedInfo->C14N(true);
        $signatureBytes = base64_decode(preg_replace('/\s+/', '', $signatureValue->textContent) ?? '', true);
        if ($signatureBytes === false || openssl_verify((string) $canonicalSignedInfo, $signatureBytes, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML signature verification failed.']]);
        }
    }

    private function validateConditions(DOMXPath $xpath, OrganizationSsoConnection $connection, DOMElement $assertion): void
    {
        $now = time();
        $conditions = $xpath->query('.//saml:Conditions', $assertion)->item(0);
        if ($conditions instanceof DOMElement) {
            $notBefore = $conditions->getAttribute('NotBefore');
            $notOnOrAfter = $conditions->getAttribute('NotOnOrAfter');
            if ($notBefore !== '' && strtotime($notBefore) > $now + 60) {
                throw ValidationException::withMessages(['SAMLResponse' => ['SAML assertion is not yet valid.']]);
            }
            if ($notOnOrAfter !== '' && strtotime($notOnOrAfter) < $now - 60) {
                throw ValidationException::withMessages(['SAMLResponse' => ['SAML assertion has expired.']]);
            }
        }

        $issuer = $xpath->query('.//saml:Issuer', $assertion)->item(0);
        $expectedIssuer = trim((string) ($connection->saml_entity_id ?: $connection->issuer));
        if ($issuer !== null && $expectedIssuer !== '' && trim($issuer->textContent) !== $expectedIssuer) {
            throw ValidationException::withMessages(['SAMLResponse' => ['SAML issuer does not match the configured IdP.']]);
        }

        $audience = $xpath->query('.//saml:Audience', $assertion)->item(0);
        if ($audience !== null) {
            $expectedAudience = $this->spEntityId($connection);
            $audienceValue = trim($audience->textContent);
            if ($audienceValue !== '' && $audienceValue !== $expectedAudience && $audienceValue !== $connection->client_id) {
                throw ValidationException::withMessages(['SAMLResponse' => ['SAML audience does not include this service provider.']]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>|string|null  $keys
     */
    private function attributeValue(array $attributes, array|string|null $keys): ?string
    {
        foreach ((array) $keys as $key) {
            if ($key === '' || ! array_key_exists($key, $attributes)) {
                continue;
            }

            $value = $attributes[$key];
            if (is_array($value)) {
                $value = $value[0] ?? null;
            }

            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }
}
