<?php

declare(strict_types=1);

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use PDO;

class GoogleOAuthService
{
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;
    private Client $httpClient;

    public function __construct(private PDO $db)
    {
        $this->httpClient = new Client();
        $this->loadConfig();
    }

    private function loadConfig(): void
    {
        $stmt = $this->db->query("SELECT chave, valor FROM configuracoes WHERE chave LIKE 'google_oauth_%'");
        $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $this->clientId = $configs['google_oauth_client_id'] ?? '';
        $this->clientSecret = $configs['google_oauth_client_secret'] ?? '';
        $this->redirectUri = $configs['google_oauth_redirect_uri'] ?? 'http://localhost:8090/auth/google/callback';
    }

    public function generateState(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validateState(string $provided, string $stored): bool
    {
        return hash_equals($stored, $provided);
    }

    public function buildAuthorizationUrl(string $state): string
    {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account'
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    public function exchangeCodeForToken(string $code): ?array
    {
        try {
            $response = $this->httpClient->post('https://oauth2.googleapis.com/token', [
                'form_params' => [
                    'code' => $code,
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'redirect_uri' => $this->redirectUri,
                    'grant_type' => 'authorization_code'
                ]
            ]);

            $data = json_decode((string) $response->getBody(), true);
            return $data;
        } catch (GuzzleException $e) {
            error_log('Error exchanging code for token: ' . $e->getMessage());
            return null;
        }
    }

    public function getUserInfo(string $accessToken): ?array
    {
        try {
            $response = $this->httpClient->get('https://www.googleapis.com/oauth2/v2/userinfo', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken
                ]
            ]);

            $data = json_decode((string) $response->getBody(), true);
            return $data;
        } catch (GuzzleException $e) {
            error_log('Error getting user info: ' . $e->getMessage());
            return null;
        }
    }
}
