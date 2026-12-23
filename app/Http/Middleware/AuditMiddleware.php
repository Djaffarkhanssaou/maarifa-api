<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Journalise chaque modification réussie de l'administration, sans rien à prévoir dans les contrôleurs. */
class AuditMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET')) {
            return $next($request);
        }
        $model = collect($request->route()->parameters())->first(fn ($p) => $p instanceof Model);
        $before = $model?->getAttributes() ?? [];
        $response = $next($request);

        if ($response->isSuccessful() && ! $request->attributes->get('audit.skip')) {
            $changes = $request->attributes->get('audit.changes')
                ?? collect($model?->getChanges())->except(['updated_at', 'password', 'email', 'name'])
                    ->map(fn ($after, $field) => [$before[$field] ?? null, $after])->all();
            AuditLog::create([
                'user_id' => $request->user()->id, 'username' => $request->user()->username,
                'action' => $request->route()->getName(), 'changes' => $changes ?: null,
                'target' => mb_substr($request->attributes->get('audit.target') ?? $this->label($model, $before) ?? $request->string('title', $request->input('name', $request->input('text', '')))->value(), 0, 200) ?: null,
            ]);
        }

        return $response;
    }

    private function label(?Model $model, array $before): ?string
    {
        return $model ? ($before['username'] ?? $before['title'] ?? $before['name'] ?? $before['text'] ?? "#$model->id") : null;
    }
}
