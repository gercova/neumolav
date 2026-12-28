<?php

namespace App\Services;

use App\Models\Enterprise;
use App\Models\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Contenido y SEO de las vistas públicas. Lo consumen por igual la primera carga
 * (Blade) y la navegación de la SPA (JSON), para que buscadores y visitantes vean lo mismo.
 *
 * @phpstan-type SitePage array{name: string, seo: array<string, mixed>, data: array<string, mixed>}
 */
class PublicSiteService
{
    private ?Enterprise $enterprise = null;

    public function enterprise(): Enterprise
    {
        return $this->enterprise ??= Enterprise::findOrFail(1);
    }

    /**
     * Datos comunes a todas las vistas.
     *
     * @return array<string, mixed>
     */
    public function shell(): array
    {
        $enterprise = $this->enterprise();
        $whatsApp = PreRegistrationService::contactNumber($enterprise);

        return [
            'name' => $enterprise->nombre_comercial,
            'phone' => trim($enterprise->codigo_pais.' '.$enterprise->telefono),
            'phoneHref' => 'tel:'.preg_replace('/[^\d+]/', '', $enterprise->codigo_pais.$enterprise->telefono),
            'whatsAppUrl' => $whatsApp ? "https://wa.me/{$whatsApp}" : null,
            'email' => $enterprise->email,
            'address' => $enterprise->direccion,
            'city' => config('site.city'),
            'region' => config('site.region'),
            'mapUrl' => $this->mapUrl(),
            'hours' => array_map(fn (array $day) => ['days' => $day['days'], 'label' => $day['label']], config('site.hours')),
            'facebook' => config('site.social.facebook'),
            'doctor' => $enterprise->representante_legal,
            'images' => [
                'logo' => asset('img/site/neumotar.webp'),
                'office' => asset('img/site/consultorio.webp'),
            ],
            'bookingMaxDays' => config('site.booking_max_days'),
            'year' => now()->year,
        ];
    }

    /**
     * @return SitePage
     */
    public function home(): array
    {
        $city = config('site.city');
        $name = $this->enterprise()->nombre_comercial;

        return $this->page('home', [
            'title' => "Neumólogo en {$city} | {$name}",
            'description' => "Consulta con un neumólogo en {$city}. Espirometría, FeNO, DLCO y ecografía pulmonar para asma, EPOC, tos crónica y falta de aire. Solicite su cita por WhatsApp.",
            'url' => url('/'),
        ], [
            'services' => $this->cards($this->publications()->where('type_id', config('site.service_type_id'))),
            'articles' => $this->cards($this->publications()->where('type_id', '<>', config('site.service_type_id'))->latest('id')->limit(3)),
        ]);
    }

    /**
     * @return SitePage
     */
    public function posts(?string $tag = null): array
    {
        $city = config('site.city');
        $name = $this->enterprise()->nombre_comercial;
        $posts = $this->publications()->when($tag, function (Builder $query) use ($tag): void {
            $like = '%'.addcslashes($tag, '%_\\').'%';
            $query->where(fn (Builder $q) => $q->where('etiquetas', 'like', $like)->orWhere('categories', 'like', $like));
        });

        return $this->page('posts', [
            'title' => ($tag ? "{$tag}: servicios y artículos" : "Servicios de neumología en {$city}")." | {$name}",
            'description' => "Espirometría, prueba FeNO, DLCO, ecografía y procedimientos pulmonares en {$city}. Conozca en qué consiste cada examen y cuándo se indica.",
            'url' => route('posts'),
            // Las páginas de etiquetas repiten contenido: se enlazan, pero no se indexan
            'robots' => $tag ? 'noindex, follow' : null,
            'breadcrumb' => ['Servicios' => route('posts')],
        ], [
            'tag' => $tag,
            'services' => $this->cards((clone $posts)->where('type_id', config('site.service_type_id'))),
            'articles' => $this->cards((clone $posts)->where('type_id', '<>', config('site.service_type_id'))->latest('id')),
        ]);
    }

    /**
     * @return SitePage
     */
    public function post(string $url): array
    {
        $post = $this->publications()->with(['user', 'postType'])->where('url', $url)->firstOrFail();
        $isService = $post->type_id === config('site.service_type_id');
        $name = $this->enterprise()->nombre_comercial;
        $title = $this->displayTitle($post);
        $link = route('post.show', $post->url);

        return $this->page('post', [
            'title' => $isService ? "{$title} en ".config('site.city')." | {$name}" : "{$title} | {$name}",
            'description' => $this->plain($post->meta_content ?: $post->resumen, 160),
            'url' => $link,
            'image' => $this->image($post->img),
            'type' => 'article',
            'published' => $post->created_at?->toIso8601String(),
            'modified' => $post->updated_at?->toIso8601String(),
            'breadcrumb' => ['Servicios' => route('posts'), $title => $link],
            'schema' => [array_filter([
                '@type' => $isService ? 'MedicalWebPage' : 'BlogPosting',
                'headline' => Str::limit($title, 107),
                'description' => $this->plain($post->meta_content ?: $post->resumen, 160),
                'url' => $link,
                'mainEntityOfPage' => $link,
                'image' => $this->image($post->img),
                'inLanguage' => 'es-PE',
                'datePublished' => $post->created_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'author' => $post->user ? ['@type' => 'Person', 'name' => $post->user->name] : null,
                'publisher' => ['@id' => url('/').'#clinica'],
            ])],
        ], [
            'title' => $title,
            'isService' => $isService,
            'summary' => $this->plain($post->resumen),
            'content' => $post->contenido,
            'image' => $this->image($post->img),
            'imageAlt' => $this->imageAlt($post),
            'tags' => collect(explode(',', (string) $post->etiquetas))->map(fn ($tag) => trim($tag))
                ->reject(fn ($tag) => in_array($tag, ['', '--'], true))->unique()->values()->all(),
            'author' => $post->user ? [
                'name' => $post->user->name,
                'specialty' => $post->user->specialty_name,
                'bio' => $post->user->biografia,
            ] : null,
            'related' => $this->cards($this->publications()->where('id', '<>', $post->id)->where('type_id', $post->type_id)->limit(3)),
        ]);
    }

    /**
     * @return SitePage
     */
    public function about(): array
    {
        $enterprise = $this->enterprise();
        $post = Post::find(config('site.about_post_id'));

        return $this->page('about', [
            'title' => 'Quiénes somos | '.$enterprise->nombre_comercial.', neumología en '.config('site.city'),
            'description' => $this->plain($post?->meta_content ?: $enterprise->descripcion, 160),
            'url' => route('nosotros'),
            'breadcrumb' => ['Nosotros' => route('nosotros')],
        ], [
            'title' => $post?->titulo ?? 'Quiénes somos',
            'content' => $post?->contenido ?? '<p>'.e($enterprise->descripcion).'</p>',
        ]);
    }

    /**
     * @return SitePage
     */
    public function contact(): array
    {
        $enterprise = $this->enterprise();

        return $this->page('contact', [
            'title' => 'Contacto y horario | '.$enterprise->nombre_comercial.', neumólogo en '.config('site.city'),
            'description' => "Consultorio de neumología en {$enterprise->direccion}, ".config('site.city').'. Horario, teléfono, WhatsApp y mapa para llegar.',
            'url' => route('contact'),
            'breadcrumb' => ['Contacto' => route('contact')],
        ], []);
    }

    /**
     * @return Collection<int, array{loc: string, lastmod: ?string}>
     */
    public function sitemap(): Collection
    {
        $posts = $this->publications()->get(['id', 'url', 'updated_at']);

        return collect([url('/'), route('posts'), route('nosotros'), route('contact')])
            ->map(fn (string $loc) => ['loc' => $loc, 'lastmod' => null])
            ->concat($posts->map(fn (Post $post) => [
                'loc' => route('post.show', $post->url),
                'lastmod' => $post->updated_at?->toDateString(),
            ]));
    }

    private function publications(): Builder
    {
        return Post::query()->where('id', '<>', config('site.about_post_id'))->oldest('type_id');
    }

    /**
     * @return array<int, array{title: string, summary: string, href: string, image: ?string, alt: string}>
     */
    private function cards(Builder $query): array
    {
        return $query->get(['id', 'titulo', 'titulo_corto', 'url', 'img', 'descrip_img', 'resumen'])
            ->map(fn (Post $post) => [
                'title' => $this->displayTitle($post),
                'summary' => $this->plain($post->resumen, 230),
                'href' => route('post.show', $post->url, false),
                'image' => $this->image($post->img),
                'alt' => $this->imageAlt($post),
            ])->all();
    }

    /**
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $data
     * @return SitePage
     */
    private function page(string $name, array $seo, array $data): array
    {
        $graph = [$this->clinicSchema(), [
            '@type' => 'WebSite',
            '@id' => url('/').'#sitio',
            'url' => url('/'),
            'name' => $this->enterprise()->nombre_comercial,
            'inLanguage' => 'es-PE',
            'publisher' => ['@id' => url('/').'#clinica'],
        ]];

        if (! empty($seo['breadcrumb'])) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => collect(['Inicio' => url('/')] + $seo['breadcrumb'])
                    ->map(fn (string $url, string $label) => ['name' => $label, 'item' => $url])->values()
                    ->map(fn (array $item, int $i) => ['@type' => 'ListItem', 'position' => $i + 1] + $item)->all(),
            ];
        }

        return [
            'name' => $name,
            'seo' => [
                'title' => $seo['title'],
                'description' => $seo['description'],
                'canonical' => $seo['url'],
                'robots' => $seo['robots'] ?? 'index, follow, max-image-preview:large, max-snippet:-1',
                'image' => $seo['image'] ?? asset('img/site/compartir.jpg'),
                'type' => $seo['type'] ?? 'website',
                'published' => $seo['published'] ?? null,
                'modified' => $seo['modified'] ?? null,
                'schema' => ['@context' => 'https://schema.org', '@graph' => [...$graph, ...($seo['schema'] ?? [])]],
            ],
            'data' => $data,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function clinicSchema(): array
    {
        $shell = $this->shell();

        return array_filter([
            '@type' => 'MedicalClinic',
            '@id' => url('/').'#clinica',
            'name' => $shell['name'],
            'description' => $this->enterprise()->descripcion,
            'url' => url('/'),
            'image' => $shell['images']['office'],
            'logo' => $shell['images']['logo'],
            'telephone' => $shell['phone'],
            'email' => $shell['email'],
            'medicalSpecialty' => 'https://schema.org/Pulmonary',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $shell['address'],
                'addressLocality' => $shell['city'],
                'addressRegion' => $shell['region'],
                'addressCountry' => config('site.country'),
            ],
            'areaServed' => $shell['city'].', '.$shell['region'],
            'openingHoursSpecification' => collect(config('site.hours'))->filter(fn (array $day) => $day['opens'])
                ->map(fn (array $day) => [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => $day['schema'],
                    'opens' => $day['opens'],
                    'closes' => $day['closes'],
                ])->values()->all(),
            'sameAs' => array_values(config('site.social')),
        ]);
    }

    /**
     * Quita la segunda parte de "Tema | Frase para buscadores" y las mayúsculas sostenidas.
     */
    private function displayTitle(Post $post): string
    {
        $title = trim(Str::before($post->titulo_corto && $post->type_id === config('site.service_type_id') ? $post->titulo_corto : $post->titulo, '|'));

        return mb_strtoupper($title) === $title && str_contains($title, ' ') ? Str::ucfirst(mb_strtolower($title)) : $title;
    }

    private function imageAlt(Post $post): string
    {
        return $this->plain($post->descrip_img, 125) ?: $this->displayTitle($post);
    }

    private function image(?string $path): ?string
    {
        return $path ? asset("storage/{$path}") : null;
    }

    /**
     * Texto sin HTML ni emojis, apto para etiquetas meta y resúmenes.
     */
    private function plain(?string $html, int $max = 0): string
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5);
        $text = Str::squish(preg_replace('/[\p{So}\x{FE0F}\x{200D}]/u', '', $text) ?? $text);

        return $max && mb_strlen($text) > $max ? rtrim(Str::beforeLast(mb_substr($text, 0, $max - 1), ' '), ' ,.;:').'…' : $text;
    }

    /**
     * URL del mapa guardado como iframe en Empresa. Solo se acepta Google Maps.
     */
    private function mapUrl(): ?string
    {
        preg_match('/src="([^"]+)"/', (string) $this->enterprise()->iframe_location, $match);
        $url = html_entity_decode($match[1] ?? '');

        return preg_match('#^https://(maps|www)\.google\.com/#', $url) ? $url : null;
    }
}
