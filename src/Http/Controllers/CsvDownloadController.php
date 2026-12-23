<?php

namespace Internetguru\ModelBrowser\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Internetguru\ModelBrowser\Components\BaseModelBrowser;
use Livewire\Drawer\Utils;
use Livewire\Mechanisms\HandleComponents\CorruptComponentPayloadException;
use Livewire\Mechanisms\HandleComponents\HandleComponents;
use Livewire\Mechanisms\PersistentMiddleware\PersistentMiddleware;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function Livewire\trigger;

class CsvDownloadController
{
    /**
     * Stream a CSV export directly to the browser.
     *
     * Livewire's file-download mechanism buffers the whole response and
     * base64-encodes it into the component JSON payload, so large exports are
     * slow and memory-hungry. This endpoint rebuilds the component from its
     * checksum-verified snapshot (posted by the CSV button) and returns the
     * StreamedResponse directly, so rows reach the browser as they are read
     * from the database.
     *
     * A snapshot never expires and is not bound to a session, so the endpoint
     * authorizes like Livewire's own requests: the middleware of the page runs
     * again, then the component's lifecycle hooks, such as `boot()`.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $snapshot = json_decode((string) $request->input('snapshot'), true);
        abort_unless(is_array($snapshot), 400);

        try {
            [$component, $context] = app(HandleComponents::class)->fromSnapshot($snapshot);
        } catch (CorruptComponentPayloadException) {
            abort(403);
        }

        if (! $component instanceof BaseModelBrowser) {
            abort(403);
        }

        $memo = $snapshot['memo'];
        // A lazy placeholder skips the hooks, and has nothing to export yet
        abort_if(($memo['lazyLoaded'] ?? true) === false, 403);
        $this->applyPageMiddleware($request, $memo);
        trigger('hydrate', $component, $memo, $context);

        // Echo the client-generated token back as a cookie so the CSV button
        // can tell the download has started and hide its spinner.
        $token = (string) $request->input('token');
        if ($token !== '' && preg_match('/^[a-z0-9]{1,64}$/i', $token)) {
            cookie()->queue(cookie(
                name: 'mb_csv_download',
                value: $token,
                minutes: 1,
                httpOnly: false,
            ));
        }

        return $component->downloadCsv($request->boolean('truncate'));
    }

    /**
     * Run the middleware Livewire keeps for its requests, such as `auth` and `can`, of the page the list is on.
     *
     * @param  array<string, mixed>  $memo
     */
    private function applyPageMiddleware(Request $request, array $memo): void
    {
        abort_if(isset($memo['origin']) && $memo['origin'] !== $request->getSchemeAndHttpHost(), 404);

        $server = $request->server->all();
        $server['REQUEST_METHOD'] = $memo['method'] ?? 'GET';
        $server['REQUEST_URI'] = Str::replaceLast(
            '/' . ltrim($request->path(), '/'),
            '/' . ltrim($memo['path'] ?? '', '/'),
            Str::before($request->getRequestUri(), '?'),
        );
        $pageRequest = $request->duplicate(server: $server);
        $route = $this->pageRoute($pageRequest);

        $page = $route === null ? null : ['uri' => $route->uri(), 'domain' => $route->getDomain()];
        abort_if(array_key_exists('route', $memo) && $memo['route'] !== $page, 404);
        if ($route === null) {
            return;
        }

        $persistent = app(PersistentMiddleware::class)->getPersistentMiddleware();
        $middleware = array_filter(
            Router::gatherRouteMiddleware($route),
            fn (mixed $name) => is_string($name) && in_array(Str::before($name, ':'), $persistent, true),
        );
        Utils::applyMiddleware($pageRequest, array_values($middleware));
    }

    private function pageRoute(Request $pageRequest): ?Route
    {
        try {
            $route = Router::getRoutes()->match($pageRequest);
        } catch (NotFoundHttpException|MethodNotAllowedHttpException) {
            return null;
        }
        $route->setContainer(app());
        $pageRequest->setRouteResolver(fn () => $route);

        return $route;
    }
}
