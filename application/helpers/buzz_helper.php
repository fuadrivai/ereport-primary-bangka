<?php if (!defined('BASEPATH')) exit('No direct script access allowed');

if (!function_exists('get_buzz_token')) {
    function get_buzz_token()
    {
        $cacheFile = APPPATH . "cache/buzz_token_runtime.json";
        $lockFile = $cacheFile . '.lock';
        $readCachedToken = function () use ($cacheFile) {
            if (!is_file($cacheFile)) {
                return null;
            }

            $contents = @file_get_contents($cacheFile);
            if ($contents === false) {
                if (function_exists('log_message')) {
                    log_message('error', 'Buzz token cache could not be read.');
                }
                return null;
            }

            $data = json_decode($contents, true);
            if (is_array($data)
                && isset($data['token'], $data['expires'])
                && is_string($data['token'])
                && (int) $data['expires'] > time()
            ) {
                return $data['token'];
            }

            return null;
        };

        $token = $readCachedToken();
        if ($token !== null) {
            return $token;
        }

        $lockHandle = @fopen($lockFile, 'c');
        $hasLock = $lockHandle !== false && @flock($lockHandle, LOCK_EX);
        if ($hasLock) {
            $token = $readCachedToken();
            if ($token !== null) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
                return $token;
            }
        } else {
            if ($lockHandle !== false) {
                fclose($lockHandle);
            }
            if (function_exists('log_message')) {
                log_message('error', 'Buzz token cache lock could not be acquired; token will not be cached.');
            }
        }

        $loginData = [
            "request" => [
                "cmd" => "login2",
                "username" => "mhisplus/A001",
                "password" => "JavaJava1414"
            ]
        ];

        $ch = curl_init("http://103.247.217.153:8000");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($loginData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        $loginResponse = curl_exec($ch);
        curl_close($ch);
        $xml = $loginResponse ? @simplexml_load_string($loginResponse) : false;
        $tokenNodes = $xml ? $xml->xpath('//user') : false;
        if (!$tokenNodes || !isset($tokenNodes[0]['token'])) {
            if ($hasLock) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
            if (function_exists('log_message')) {
                log_message('error', 'Buzz login response did not contain a token.');
            }
            return null;
        }

        $token = (string) $tokenNodes[0]['token'];

        // Cache the token for 10 minutes.
        $data = [
            'token'   => $token,
            'expires' => time() + 600
        ];
        if ($hasLock) {
            $encodedData = json_encode($data);
            $bytesWritten = $encodedData === false
                ? false
                : @file_put_contents($cacheFile, $encodedData, LOCK_EX);
            if ($bytesWritten === false) {
                if (function_exists('log_message')) {
                    log_message('error', 'Buzz token cache could not be written; token will be used for this request only.');
                }
            } else {
                @chmod($cacheFile, 0600);
            }
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }

        return $token;
    }
}
