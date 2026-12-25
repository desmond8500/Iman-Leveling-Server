<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Extra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Sauvegarde du reste de la progression, par sections. Le serveur ne connaît pas leur contenu (c'est
 * l'application qui le vérifie et le fusionne) : il contrôle seulement la forme générale et la taille.
 */
class ExtrasController extends Controller
{
    private const MAX_BYTES = 1_000_000;

    private const MAX_SECTIONS = 20;

    /** Un compte sans donnée répond `null`, et non 404 : un 404 signifie un serveur trop ancien. */
    public function show(Request $request): JsonResponse
    {
        $extra = $request->user()->extra;

        return response()->json([
            'data' => $extra?->data,
            'updated_at' => $extra?->updated_at?->toIso8601String(),
        ]);
    }

    /** Remplace les sections envoyées ; les autres sont gardées (version plus ancienne de l'application). */
    public function update(Request $request): JsonResponse
    {
        $sections = $this->sections($request);

        $extra = DB::transaction(function () use ($request, $sections) {
            $current = $request->user()->extra()->lockForUpdate()->first();
            $data = (object) array_merge((array) $current?->data, (array) $sections);
            if (count((array) $data) > self::MAX_SECTIONS) {
                $this->fail('Trop de sections.');
            }

            return $request->user()->extra()->updateOrCreate([], ['data' => $data]);
        });

        return response()->json(['updated_at' => $extra->updated_at->toIso8601String()]);
    }

    /** Lit le corps sans convertir les objets en tableaux : PHP confondrait `{}` et `[]`. */
    private function sections(Request $request): stdClass
    {
        $body = $request->getContent();
        if (strlen($body) > self::MAX_BYTES) {
            $this->fail('Les données sont trop volumineuses.');
        }

        $data = json_decode($body, false, 32)?->data ?? null;
        if (! $data instanceof stdClass) {
            $this->fail('Les données ont un format invalide.');
        }

        foreach ((array) $data as $name => $section) {
            if (! preg_match('/^[a-z]{2,20}$/', (string) $name) || ! $section instanceof stdClass) {
                $this->fail('Une section a un format invalide.');
            }
        }

        return $data;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['data' => $message]);
    }
}
