<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        // Evita que una publicación creada aquí reciba por casualidad el id reservado a "Nosotros"
        config(['site.about_post_id' => 0]);
    }

    /**
     * @dataProvider pages
     */
    public function test_page_is_rendered_with_its_own_seo(string $path, string $view): void
    {
        $html = $this->get($path)->assertOk()->getContent();
        $page = $this->getJson('/sitio/datos'.rtrim($path, '/'))->assertOk()->assertJsonPath('name', $view)->json();

        $this->assertStringContainsString('<title>'.e($page['seo']['title']).'</title>', $html);
        $this->assertStringContainsString('name="description" content="'.e($page['seo']['description']).'"', $html);
        $this->assertStringContainsString('rel="canonical" href="'.url($path).'"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertContains('MedicalClinic', array_column($this->schema($html)['@graph'], '@type'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function pages(): array
    {
        return [
            'inicio' => ['/', 'home'],
            'servicios' => ['/posts', 'posts'],
            'nosotros' => ['/nosotros', 'about'],
            'contacto' => ['/contacto', 'contact'],
        ];
    }

    public function test_service_page_exposes_clean_metadata_and_server_side_content(): void
    {
        $post = $this->makePost([
            'titulo' => 'Prueba sintética | Frase para buscadores',
            'meta_content' => "🔍 Mide la función pulmonar.\n📅 Agenda hoy.",
            'contenido' => '<p>Contenido visible sin JavaScript</p>',
        ]);

        $html = $this->get("/post/{$post->url}")->assertOk()
            ->assertSee('<title>Prueba sintética en Tarapoto | ', false)
            ->assertSee('content="Mide la función pulmonar. Agenda hoy."', false)
            ->assertSee('<p>Contenido visible sin JavaScript</p>', false)
            ->getContent();

        $types = array_column($this->schema($html)['@graph'], '@type');
        $this->assertContains('MedicalWebPage', $types);
        $this->assertContains('BreadcrumbList', $types);
    }

    public function test_schema_cannot_break_out_of_its_script_tag(): void
    {
        $post = $this->makePost(['titulo' => 'Título </script><script>alert(1)</script>']);

        $this->get("/post/{$post->url}")->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_tag_page_filters_posts_and_is_not_indexed(): void
    {
        $match = $this->makePost(['titulo' => 'Con etiqueta', 'etiquetas' => 'Salud, EtiquetaUnica']);
        $this->makePost(['titulo' => 'Sin etiqueta', 'etiquetas' => 'Salud']);

        $this->getJson('/sitio/datos/posts/EtiquetaUnica')->assertOk()
            ->assertJsonCount(1, 'data.services')
            ->assertJsonPath('data.services.0.href', "/post/{$match->url}")
            ->assertJsonPath('seo.robots', 'noindex, follow')
            ->assertJsonPath('seo.canonical', route('posts'));
    }

    public function test_deleted_or_unknown_post_returns_404(): void
    {
        $post = $this->makePost(['titulo' => 'Retirada']);
        $post->delete();

        $this->get("/post/{$post->url}")->assertNotFound();
        $this->getJson("/sitio/datos/post/{$post->url}")->assertNotFound();
        $this->get('/post/no-existe')->assertNotFound();
    }

    public function test_sitemap_lists_published_pages_only(): void
    {
        $published = $this->makePost(['titulo' => 'Publicada']);
        $deleted = $this->makePost(['titulo' => 'Eliminada']);
        $deleted->delete();

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
        $locations = array_map('strval', simplexml_load_string($response->getContent())->xpath('//*[local-name()="loc"]'));

        $this->assertContains(url('/'), $locations);
        $this->assertContains(route('post.show', $published->url), $locations);
        $this->assertNotContains(route('post.show', $deleted->url), $locations);
    }

    /**
     * @return array<string, mixed>
     */
    private function schema(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $match));

        return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makePost(array $attributes): Post
    {
        return Post::create($attributes + [
            'type_id' => 2,
            'titulo' => 'Servicio de prueba',
            'img' => 'homepage/test.jpg',
            'descrip_img' => 'Equipo de prueba',
            'alt_img' => 'equipo-de-prueba',
            'resumen' => 'Resumen de prueba',
            'contenido' => '<p>Contenido</p>',
            'categories' => 'Salud',
            'meta_content' => 'Descripción de prueba',
            'key_words' => 'prueba',
            'etiquetas' => 'Salud',
            'autor_post' => User::factory()->create()->id,
        ]);
    }
}
