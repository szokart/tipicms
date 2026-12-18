<?php

declare(strict_types=1);

namespace Tipi\Cache;

use RuntimeException;

final class FastCgiClient
{
    /** @param array<string, string> $parameters */
    public function request(string $address, array $parameters): string
    {
        $socket = @stream_socket_client($address, $errorCode, $errorMessage, 10);
        if ($socket === false) {
            throw new RuntimeException('Brak połączenia z PHP-FPM: ' . $errorMessage);
        }
        stream_set_timeout($socket, 10);
        try {
            $params = '';
            foreach ($parameters as $name => $value) {
                $params .= $this->length(strlen($name)) . $this->length(strlen($value)) . $name . $value;
            }
            $request = $this->record(1, pack('nCxxxxx', 1, 0));
            foreach (str_split($params, 65535) as $chunk) {
                $request .= $this->record(4, $chunk);
            }
            $request .= $this->record(4, '') . $this->record(5, '');
            while ($request !== '') {
                $written = fwrite($socket, $request);
                if ($written === false || $written === 0) {
                    throw new RuntimeException('Nie można wysłać żądania do PHP-FPM.');
                }
                $request = substr($request, $written);
            }

            return $this->readResponse($socket);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket */
    public function readResponse($socket): string
    {
        $output = '';
        $errors = '';
        while (true) {
            /** @var array{version: int, type: int, id: int, length: int, padding: int, reserved: int}|false $header */
            $header = unpack('Cversion/Ctype/nid/nlength/Cpadding/Creserved', $this->read($socket, 8));
            if ($header === false || $header['version'] !== 1 || $header['id'] !== 1) {
                throw new RuntimeException('Nieprawidłowa odpowiedź FastCGI.');
            }
            $content = $this->read($socket, $header['length']);
            $this->read($socket, $header['padding']);
            if ($header['type'] === 6) {
                $output .= $content;
            } elseif ($header['type'] === 7) {
                $errors .= $content;
            } elseif ($header['type'] === 3) {
                /** @var array{app: int, protocol: int}|false $status */
                $status = strlen($content) === 8 ? unpack('Napp/Cprotocol', $content) : false;
                if ($status === false || $status['app'] !== 0 || $status['protocol'] !== 0) {
                    throw new RuntimeException('PHP-FPM zakończył żądanie błędem: ' . $errors);
                }

                return $output;
            }
            if (strlen($output) + strlen($errors) > 1048576) {
                throw new RuntimeException('Odpowiedź PHP-FPM przekracza limit 1 MB.');
            }
        }
    }

    /** @param resource $socket */
    private function read($socket, int $length): string
    {
        $result = '';
        while (strlen($result) < $length) {
            $part = fread($socket, max(1, $length - strlen($result)));
            if ($part === false || $part === '') {
                throw new RuntimeException('Niepełna odpowiedź lub timeout PHP-FPM.');
            }
            $result .= $part;
        }

        return $result;
    }

    private function record(int $type, string $content): string
    {
        return pack('CCnnCC', 1, $type, 1, strlen($content), 0, 0) . $content;
    }

    private function length(int $length): string
    {
        return $length < 128 ? chr($length) : pack('N', $length | 0x80000000);
    }
}
