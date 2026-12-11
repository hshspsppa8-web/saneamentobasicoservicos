
<?php

declare(strict_types=1);

final class CloakupClient
{
    private const BASE_URL = 'https://daemon.cloakup-checker.com';
    private const ENDPOINT = '/v1/filter';

    private string $token;
    private string $slug;

    public function __construct()
    {
        $this->token = (string) getenv('CLOAKUP_TOKEN');
        $this->slug = (string) getenv('CLOAKUP_SLUG');

        if ($this->token === '' || $this->slug === '') {
            throw new RuntimeException(
                'Configure CLOAKUP_TOKEN e CLOAKUP_SLUG no Railway.'
            );
        }
    }

    public function execute(): array
    {
        if (!extension_loaded('curl')) {
            throw new RuntimeException('Extensão PHP cURL não instalada.');
        }

        $payload = [
            'token' => $this->token,
            'slug' => $this->slug,
        ];

        $ch = curl_init(self::BASE_URL . self::ENDPOINT);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($payload),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/x-www-form-urlencoded',
            ],
        ]);

        $response = curl_exec($ch);

        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);

            throw new RuntimeException(
                'Erro de comunicação: ' . $error
            );
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status < 200 || $status >= 300) {
            throw new RuntimeException(
                'Servidor retornou HTTP ' . $status
            );
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException(
                'Resposta JSON inválida do servidor.'
            );
        }

        return $data;
    }
}

try {
    $client = new CloakupClient();
    $result = $client->execute();

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => true,
        'response' => $result,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('[Cloakup] ' . $e->getMessage());

    http_response_code(500);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'success' => false,
        'message' => 'Falha na integração. Consulte os logs do Railway.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
