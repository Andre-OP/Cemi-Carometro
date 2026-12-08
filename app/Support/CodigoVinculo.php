<?php

namespace App\Support;

use RuntimeException;

/**
 * Código que a secretaria entrega à família para vincular o responsável ao aluno.
 * 8 caracteres sem 0/O e 1/I (que se confundem ao digitar). Ex.: "K7QM-4XNB".
 * Com 32 símbolos há ~1,1 trilhão de combinações, e as tentativas são limitadas por minuto.
 */
final class CodigoVinculo
{
    public const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    public const TAMANHO = 8;

    /**
     * @param  (callable(int): int)|null  $aleatorio  recebe o maior índice permitido; injetável para testes
     */
    public static function gerar(?callable $aleatorio = null): string
    {
        $aleatorio ??= fn (int $maximo): int => random_int(0, $maximo);

        $maximo = strlen(self::ALFABETO) - 1;
        $codigo = '';
        for ($i = 0; $i < self::TAMANHO; $i++) {
            $codigo .= self::ALFABETO[$aleatorio($maximo)];
        }

        return $codigo;
    }

    /**
     * Gera um código que ainda não exista.
     *
     * @param  callable(string): bool  $jaExiste
     */
    public static function gerarUnico(callable $jaExiste, int $tentativas = 25): string
    {
        for ($i = 0; $i < $tentativas; $i++) {
            $codigo = self::gerar();
            if (! $jaExiste($codigo)) {
                return $codigo;
            }
        }

        throw new RuntimeException('Não foi possível gerar um código de vínculo único.');
    }

    /** Aceita "k7qm-4xnb", "K7QM 4XNB" ou "K7QM4XNB": tudo vira "K7QM4XNB". */
    public static function normalizar(?string $entrada): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $entrada));
    }

    /** "K7QM4XNB" -> "K7QM-4XNB" (para exibir). */
    public static function formatar(?string $codigo): string
    {
        $codigo = (string) $codigo;

        return strlen($codigo) === self::TAMANHO
            ? substr($codigo, 0, 4).'-'.substr($codigo, 4)
            : $codigo;
    }
}
