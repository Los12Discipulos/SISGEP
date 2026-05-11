<?php
/**
 * SISGEP - Clase de Seguridad (AES-256-GCM + SHA-256)
 * Ubicación: /home2/resuelve/sisgepcore/sisgep_encriptado.php
 */

class SisgepSecurity {
    
    private const METODO = 'aes-256-gcm';
    private const MASTER_PHRASE = '$Esther#1207$Francisco#1004$Andrea#1901$Luciana#2208$Alejandro#1010$Amanda#2010$';

    // Método para la llave de cifrado AES (Uso interno)
    private static function getSecureKey() {
        return hash('sha256', self::MASTER_PHRASE, true);
    }

    /**
     * NUEVO MÉTODO: Hash Determinista para el nombre de Usuario
     * Esto permite que el usuario sea UNIQUE en la BD pero ilegible.
     */
    public static function hashUsuario($usuario) {
        // Genera una cadena alfanumérica fija basada en el usuario + frase maestra
        return hash('sha256', $usuario . self::MASTER_PHRASE);
    }

    // Método para encriptar datos (Nombres, Cédula, Email, Rutas)
    public static function encryptData($plainText) {
        if ($plainText === "" || $plainText === null) return "";

        $clave = self::getSecureKey();
        $iv_len = openssl_cipher_iv_length(self::METODO);
        $iv = openssl_random_pseudo_bytes($iv_len);
        
        $cipherText = openssl_encrypt(
            $plainText, 
            self::METODO, 
            $clave, 
            OPENSSL_RAW_DATA, 
            $iv, 
            $tag
        );

        return base64_encode($iv . $tag . $cipherText);
    }

    // Método para desencriptar datos
    public static function decryptData($securedText) {
        if ($securedText === "" || $securedText === null) return "";

        $clave = self::getSecureKey();
        $datosBinarios = base64_decode($securedText);
        
        if ($datosBinarios === false) return "";

        $iv_len = openssl_cipher_iv_length(self::METODO);
        $tag_len = 16;

        $iv = substr($datosBinarios, 0, $iv_len);
        $tag = substr($datosBinarios, $iv_len, $tag_len);
        $cipherText = substr($datosBinarios, $iv_len + $tag_len);

        $plainText = openssl_decrypt(
            $cipherText, 
            self::METODO, 
            $clave, 
            OPENSSL_RAW_DATA, 
            $iv, 
            $tag
        );

        return ($plainText === false) ? "ERROR_INTEGRIDAD" : $plainText;
    }
}