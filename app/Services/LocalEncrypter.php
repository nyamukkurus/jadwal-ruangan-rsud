<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter as EncrypterContract;

class LocalEncrypter implements EncrypterContract
{
    private string $key;

    public function __construct(string $key)
    {
        $this->key = substr(base64_decode(str_replace('base64:', '', $key)), 0, 32);
    }

    public function encrypt($value, $serialize = true)
    {
        $payload = $serialize ? serialize($value) : $value;

        return $this->protect((string) $payload);
    }

    public function decrypt($payload, $unserialize = true)
    {
        $value = $this->unprotect($payload);

        return $unserialize ? unserialize($value) : $value;
    }

    public function encryptString($value)
    {
        return $this->encrypt((string) $value, false);
    }

    public function decryptString($payload)
    {
        return $this->decrypt($payload, false);
    }

    public function getKey()
    {
        return $this->key;
    }

    public function getAllKeys()
    {
        return [$this->key];
    }

    public function getPreviousKeys()
    {
        return [];
    }

    private function protect(string $value): string
    {
        $body = base64_encode($value);
        $mac = hash_hmac('sha256', $body, $this->key);

        return base64_encode(json_encode(['iv' => 'local', 'value' => $body, 'mac' => $mac], JSON_UNESCAPED_SLASHES));
    }

    private function unprotect(string $payload): string
    {
        $json = json_decode(base64_decode($payload), true);
        if (! is_array($json) || ! isset($json['value'],$json['mac'])) {
            throw new DecryptException('Invalid encrypted payload');
        }
        if (! hash_equals(hash_hmac('sha256', $json['value'], $this->key), $json['mac'])) {
            throw new DecryptException('Invalid encrypted payload');
        }

        return base64_decode($json['value']);
    }
}
