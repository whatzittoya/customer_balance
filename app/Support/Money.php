<?php

namespace App\Support;

/**
 * Formats and parses amounts using config('pointmember.money'):
 * symbol, decimals and separators ("Rp 250.000").
 */
class Money
{
    /** @param array<string,mixed>|null $config */
    public function __construct(private ?array $config = null)
    {
        $this->config ??= (array) config('pointmember.money');
    }

    public function format(float $amount, bool $withSymbol = true): string
    {
        $number = $this->number(abs($amount));
        $sign = $amount < 0 ? '-' : '';

        return $withSymbol ? $sign . $this->config['symbol'] . ' ' . $number : $sign . $number;
    }

    /** "+Rp 250.000" / "-Rp 50.000" — for ledger rows, where direction matters. */
    public function signed(float $amount): string
    {
        return ($amount > 0 ? '+' : '') . $this->format($amount);
    }

    /** Just the number with the configured separators. */
    public function number(float $amount, ?int $decimals = null): string
    {
        return number_format(
            $amount,
            $decimals ?? (int) $this->config['decimals'],
            (string) $this->config['dec_point'],
            (string) $this->config['thousands']
        );
    }

    /**
     * Read an amount typed by a human: "250.000", "250,000", "Rp 250000" and
     * "250000.50" all work. Null when nothing numeric is left.
     */
    public function parse(string $input): ?float
    {
        $raw = preg_replace('/[^0-9,.\-]/', '', $input) ?? '';
        if ($raw === '' || $raw === '-') {
            return null;
        }
        $raw = str_replace((string) $this->config['thousands'], '', $raw);
        $raw = str_replace((string) $this->config['dec_point'], '.', $raw);
        if (substr_count($raw, '.') > 1) {
            $raw = str_replace('.', '', $raw);
        }

        return is_numeric($raw) ? (float) $raw : null;
    }
}
