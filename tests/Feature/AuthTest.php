<?php

namespace Tests\Feature;

use App\Models\Seller;
use Database\Factories\SellerFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Authentification des vendeurs, testée avec de vrais jetons : connexion,
 * utilisation du jeton, déconnexion, expiration et révocation.
 */
class AuthTest extends TestCase
{
    use RefreshDatabase;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = Seller::factory()->create(['email' => 'awa@demo.test']);
    }

    #[Test]
    public function un_vendeur_se_connecte_et_utilise_son_jeton(): void
    {
        $response = $this->login('awa@demo.test', SellerFactory::PASSWORD)
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.seller.id', $this->seller->id)
            ->assertJsonMissingPath('data.seller.password');

        $this->withToken($response->json('data.token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'awa@demo.test');
    }

    #[Test]
    public function un_mauvais_mot_de_passe_et_un_e_mail_inconnu_donnent_la_meme_reponse(): void
    {
        $wrongPassword = $this->login('awa@demo.test', 'mauvais1')->assertUnauthorized();
        $unknownEmail = $this->login('inconnu@demo.test', SellerFactory::PASSWORD)->assertUnauthorized();

        // Même code et même message : la réponse ne révèle pas quels comptes existent.
        $this->assertSame('INVALID_CREDENTIALS', $wrongPassword->json('error.code'));
        $this->assertSame($wrongPassword->json('error'), $unknownEmail->json('error'));
    }

    #[Test]
    public function un_vendeur_sans_mot_de_passe_ne_peut_pas_se_connecter(): void
    {
        Seller::factory()->create(['email' => 'sans-mdp@demo.test', 'password' => null]);

        $this->login('sans-mdp@demo.test', '')
            ->assertStatus(422);

        $this->login('sans-mdp@demo.test', 'nimportequoi1')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
    }

    #[Test]
    public function un_vendeur_desactive_ne_peut_pas_se_connecter(): void
    {
        $this->seller->update(['is_active' => false]);

        $this->login('awa@demo.test', SellerFactory::PASSWORD)
            ->assertForbidden()
            ->assertJsonPath('error.code', 'SELLER_INACTIVE');
    }

    #[Test]
    public function la_deconnexion_revoque_le_jeton(): void
    {
        $token = $this->login('awa@demo.test', SellerFactory::PASSWORD)->json('data.token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();
        $this->assertSame(0, $this->seller->tokens()->count());

        $this->forgetAuthenticatedUser();
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    #[Test]
    public function desactiver_un_vendeur_revoque_ses_jetons(): void
    {
        $this->login('awa@demo.test', SellerFactory::PASSWORD);
        $this->assertSame(1, $this->seller->tokens()->count());

        $this->actingAsSeller(); // un autre vendeur désactive Awa
        $this->patchJson("/api/sellers/{$this->seller->id}", ['is_active' => false])->assertOk();

        $this->assertSame(0, $this->seller->tokens()->count());
    }

    #[Test]
    public function un_jeton_expire_apres_huit_heures(): void
    {
        $token = $this->login('awa@demo.test', SellerFactory::PASSWORD)->json('data.token');

        $this->travel(8 * 60 + 1)->minutes();

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function un_jeton_invente_est_refuse(): void
    {
        $this->withToken('1|jeton-invente')
            ->getJson('/api/stores')
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');
    }

    #[Test]
    public function les_tentatives_de_connexion_sont_limitees(): void
    {
        foreach (range(1, 6) as $attempt) {
            $this->login('awa@demo.test', 'mauvais1')->assertUnauthorized();
        }

        $this->login('awa@demo.test', SellerFactory::PASSWORD)
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }

    private function login(string $email, string $password): TestResponse
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => $password]);
    }

    /**
     * Dans un test, l'application est partagée entre les requêtes : on oublie le vendeur
     * déjà résolu pour que la requête suivante revérifie réellement son jeton.
     */
    private function forgetAuthenticatedUser(): void
    {
        $this->app['auth']->forgetGuards();
    }
}
