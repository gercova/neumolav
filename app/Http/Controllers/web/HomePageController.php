<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Http\Requests\PreRegistrationValidate;
use App\Services\PreRegistrationService;
use App\Services\PublicSiteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Sitio público. Cada vista responde HTML en su URL y JSON en la misma URL con el
 * prefijo "sitio/datos", que es lo que pide la SPA al navegar.
 */
class HomePageController extends Controller
{
    public function __construct(private PublicSiteService $site) {}

    public function index(Request $request): View|JsonResponse
    {
        return $this->respond($request, $this->site->home());
    }

    public function posts(Request $request, ?string $tags = null): View|JsonResponse
    {
        return $this->respond($request, $this->site->posts($tags));
    }

    public function show(Request $request, string $url): View|JsonResponse
    {
        return $this->respond($request, $this->site->post($url));
    }

    public function aboutus(Request $request): View|JsonResponse
    {
        return $this->respond($request, $this->site->about());
    }

    public function contact(Request $request): View|JsonResponse
    {
        return $this->respond($request, $this->site->contact());
    }

    /**
     * Guarda la solicitud y devuelve el enlace de WhatsApp. La respuesta es la misma
     * exista o no el paciente, para no revelar quién se atiende en el consultorio.
     */
    public function preRegister(PreRegistrationValidate $request, PreRegistrationService $preRegistration): JsonResponse
    {
        $data = $request->safe()->except(['consentimiento', 'referencia_web']);
        $preRegistration->register($data);

        return response()->json([
            'status' => true,
            'whatsapp_url' => $preRegistration->whatsAppUrl($data),
        ], 201);
    }

    public function sitemap(): Response
    {
        return response()
            ->view('homepage.sitemap', ['urls' => $this->site->sitemap()])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * @param  array{name: string, seo: array<string, mixed>, data: array<string, mixed>}  $page
     */
    private function respond(Request $request, array $page): View|JsonResponse
    {
        if ($request->is('sitio/datos*')) {
            return response()->json($page)->header('X-Robots-Tag', 'noindex');
        }

        return view('homepage.app', ['page' => $page, 'shell' => $this->site->shell()]);
    }
}
