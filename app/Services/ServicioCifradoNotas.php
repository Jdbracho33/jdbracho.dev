<?php

namespace App\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Servicio de cifrado autenticado (AES-256-CBC + HMAC-SHA256) para el Bloc de Notas Privado.
 * Deriva una clave criptográfica única por usuario mediante HKDF-SHA256 sobre APP_KEY,
 * de modo que incluso los payloads cifrados de un usuario no puedan descifrarse con la clave de otro.
 */
class ServicioCifradoNotas
{
    /** @var array<int, Encrypter> */
    private array $encrypters = [];

    public function cifrarTexto(int $usuarioId, string $textoPlano): string
    {
        return $this->encrypterParaUsuario($usuarioId)->encryptString($textoPlano);
    }

    public function descifrarTexto(int $usuarioId, ?string $cifrado): ?string
    {
        if ($cifrado === null || $cifrado === '') {
            return null;
        }

        try {
            return $this->encrypterParaUsuario($usuarioId)->decryptString($cifrado);
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * @param  array<int, string>  $items
     */
    public function cifrarLista(int $usuarioId, array $items): ?string
    {
        $limpios = array_values(array_unique(array_filter(
            array_map(static fn ($v): string => trim((string) $v), $items),
            static fn (string $v): bool => $v !== ''
        )));

        if ($limpios === []) {
            return null;
        }

        $json = json_encode($limpios, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->cifrarTexto($usuarioId, $json);
    }

    /**
     * @return list<string>
     */
    public function descifrarLista(int $usuarioId, ?string $cifrado): array
    {
        $json = $this->descifrarTexto($usuarioId, $cifrado);
        if ($json === null || $json === '') {
            return [];
        }

        $datos = json_decode($json, true);
        if (! is_array($datos)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn ($v): string => is_scalar($v) ? trim((string) $v) : '', $datos),
            static fn (string $v): bool => $v !== ''
        ));
    }

    private function encrypterParaUsuario(int $usuarioId): Encrypter
    {
        if ($usuarioId <= 0) {
            throw new RuntimeException('Identificador de usuario inválido para derivar clave de cifrado.');
        }

        if (! isset($this->encrypters[$usuarioId])) {
            $claveMaestra = $this->obtenerClaveMaestraBinaria();
            $claveDerivada = hash_hkdf(
                'sha256',
                $claveMaestra,
                32,
                "bloc-notas-privado:v1:usuario:{$usuarioId}"
            );

            $this->encrypters[$usuarioId] = new Encrypter($claveDerivada, 'AES-256-CBC');
        }

        return $this->encrypters[$usuarioId];
    }

    private function obtenerClaveMaestraBinaria(): string
    {
        $appKey = (string) config('app.key', '');
        if ($appKey === '') {
            throw new RuntimeException('APP_KEY no está configurada; no es posible cifrar las notas privadas.');
        }

        if (str_starts_with($appKey, 'base64:')) {
            $decodificada = base64_decode(substr($appKey, 7), true);
            if ($decodificada === false || strlen($decodificada) < 16) {
                throw new RuntimeException('APP_KEY en formato base64 es inválida.');
            }

            return $decodificada;
        }

        return $appKey;
    }
}
