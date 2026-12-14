<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Shop_Inspector_Donation {
    private const CRYPTO_WALLETS = array(
        array(
            'asset'   => 'Bitcoin (BTC)',
            'network' => 'Bitcoin Mainnet',
            'address' => 'bc1qua8ywq9khk7tt33pd76k3c84r2nz420fctetnn',
        ),
        array(
            'asset'   => 'Ethereum (ETH)',
            'network' => 'ERC-20',
            'address' => '0xD4947cc6f2c5AD504d237EF66740f865EdF301B4',
        ),
        array(
            'asset'   => 'Tether (USDT)',
            'network' => 'TRC-20 (TRON)',
            'address' => 'TQ2R4oSGmdHH6s2RcUHjYMRBYvp4khbhb3',
        ),
    );
    // Optional HTTPS link for local payments.
    private const IRAN_PAYMENT_URL = '';

    public static function get_methods() {
        return array(
            'wallets'     => self::CRYPTO_WALLETS,
            'payment_url' => self::IRAN_PAYMENT_URL,
        );
    }
}
