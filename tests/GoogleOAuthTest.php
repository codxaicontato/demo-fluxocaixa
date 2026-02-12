<?php

/**
 * Testes Unitários Sugeridos para GoogleOAuthService
 * 
 * Estes testes podem ser implementados usando PHPUnit
 * Para instalar: composer require --dev phpunit/phpunit
 */

namespace Tests\Services;

use PHPUnit\Framework\TestCase;
use App\Services\GoogleOAuthService;
use PDO;

class GoogleOAuthServiceTest extends TestCase
{
    private GoogleOAuthService $service;
    private PDO $pdo;
    
    protected function setUp(): void
    {
        // Mock do PDO ou usar banco em memória
        $this->pdo = new PDO('sqlite::memory:');
        $this->setupDatabase();
        $this->service = new GoogleOAuthService($this->pdo);
    }
    
    private function setupDatabase(): void
    {
        $this->pdo->exec("
            CREATE TABLE configuracoes (
                chave VARCHAR(100) PRIMARY KEY,
                valor TEXT
            )
        ");
        
        $this->pdo->exec("
            INSERT INTO configuracoes VALUES 
            ('google_oauth_client_id', 'test_client_id'),
            ('google_oauth_client_secret', 'test_client_secret'),
            ('google_oauth_redirect_uri', 'http://localhost:8090/auth/google/callback')
        ");
    }
    
    public function testGenerateStateReturnsUniqueString(): void
    {
        $state1 = $this->service->generateState();
        $state2 = $this->service->generateState();
        
        $this->assertNotEmpty($state1);
        $this->assertNotEmpty($state2);
        $this->assertNotEquals($state1, $state2);
        $this->assertEquals(64, strlen($state1));
    }
    
    public function testValidateStateReturnsTrueForMatchingStates(): void
    {
        $state = 'test_state_123';
        $this->assertTrue($this->service->validateState($state, $state));
    }
    
    public function testValidateStateReturnsFalseForDifferentStates(): void
    {
        $this->assertFalse($this->service->validateState('state1', 'state2'));
    }
    
    public function testBuildAuthorizationUrlContainsRequiredParameters(): void
    {
        $state = 'test_state';
        $url = $this->service->buildAuthorizationUrl($state);
        
        $this->assertStringContainsString('https://accounts.google.com/o/oauth2/v2/auth', $url);
        $this->assertStringContainsString('client_id=test_client_id', $url);
        $this->assertStringContainsString('redirect_uri=', $url);
        $this->assertStringContainsString('response_type=code', $url);
        $this->assertStringContainsString('scope=openid+email+profile', $url);
        $this->assertStringContainsString('state=' . $state, $url);
    }
}
