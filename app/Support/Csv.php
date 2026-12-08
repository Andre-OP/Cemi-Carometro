<?php

namespace App\Support;

/**
 * Auxiliar para exportar CSV que será aberto no Excel/Planilhas.
 */
final class Csv
{
    /**
     * Neutraliza "injeção de fórmula": células que começam com = + - @ (ou tab/CR) seriam
     * executadas como fórmula pelo Excel. Um apóstrofo na frente as torna texto comum.
     */
    public static function celula(mixed $valor): string
    {
        $texto = (string) ($valor ?? '');

        if ($texto !== '' && in_array($texto[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$texto;
        }

        return $texto;
    }

    /**
     * @param  array<int, mixed>  $valores
     * @return array<int, string>
     */
    public static function linha(array $valores): array
    {
        return array_map(fn ($valor) => self::celula($valor), $valores);
    }
}
