<?php

namespace Vietiso\Core\Route;

use Vietiso\Core\Http\Exception\MethodNotAllowedHttpException;
use Vietiso\Core\Database\Attributes\WithoutGlobalScopes;
use Vietiso\Core\Http\Exception\NotFoundHttpException;
use Vietiso\Core\Middleware\MiddlewareCollection;
use Vietiso\Core\Middleware\StackMiddleware;
use Vietiso\Core\Database\Attributes\FindBy;
use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use FastRoute\Dispatcher\GroupCountBased;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Http\Request;
use Vietiso\Core\App;
use ReflectionMethod;
use Vietiso\Core\Support\Responsable;

class RouteDispatcher extends GroupCountBased
{
    public function __construct(
        RouteCollection $routeCollection,
        protected StackMiddleware $stackMiddleware,
        protected MiddlewareCollection $middlewareCollection
    )
    {
        parent::__construct($routeCollection->getData());
    }

    public function handle(Request $request): Response
    {
        $routeInfo = $this->dispatch($request->method(), $request->uri());
        switch ($routeInfo[0]) {
            case \FastRoute\Dispatcher::NOT_FOUND:
                $callback = fn () => throw new NotFoundHttpException();
                $middlewares = $this->middlewareCollection->all();
                break;
            case \FastRoute\Dispatcher::METHOD_NOT_ALLOWED:
                $allowedMethods = $routeInfo[1];
                $callback = fn () => throw new MethodNotAllowedHttpException($allowedMethods);
                $middlewares = $this->middlewareCollection->all();
                break;
            default:
                $route = $routeInfo[1];
                $routeParams = $routeInfo[2];
                $middlewares = $route->getMiddlewares();
                $callback = function ($request) use ($route, $routeParams) {
                    $action = $route->getAction();
                    $controller = App::make($action[0]);
                    $method = $action[1];
                    $request->setRoute($route);
                    return $controller->{$method}(...$this->getParamMethod(
                        $controller,
                        $method,
                        $request,
                        $routeParams
                    ));
                };
                break;
        }

        $response = $this->stackMiddleware
            ->send($request)
            ->through([...$this->middlewareCollection->all(), ...$middlewares])
            ->then($callback);

        if ($response instanceof Responsable) {
            $response = $response->toResponse();
        }

        if ($response instanceof Response) {
            return $response;
        }
        throw new \UnexpectedValueException('Controller must return a valid Response or Responsable instance.');
    }

    protected function getParamMethod(object $controller, string $method, Request $request, array $routeParams): array
    {
        $reflection = new ReflectionMethod($controller, $method);
        $params = $reflection->getParameters();
        $res = [];
        foreach ($params as $param) {
            $typeParam = (string) $param->getType();
            $nameParam = $param->getName();

            if (is_a($typeParam, Request::class, true)) {
                $res[] = $request;
                continue;
            }

            $attributeFindBy = $param->getAttributes(FindBy::class);
            if (!empty($attributeFindBy)) {
                $findBy = $attributeFindBy[0]->newInstance();
                if (
                    !empty($field = (string) $findBy)
                    && isset($routeParams[$field])
                    && is_a($typeParam, Model::class, true)
                ) {
                    $withoutGlobalScopes = $param->getAttributes(WithoutGlobalScopes::class);
                    $query = $typeParam::query();
                    if (!empty($withoutGlobalScopes)) {
                        $withoutGlobalScopes = $withoutGlobalScopes[0]->newInstance();
                        $query = $query->withoutGlobalScopes($withoutGlobalScopes->globalScopes);
                    }

                    $record = $query->where($field, $routeParams[$field])->first();
                    if (empty($record)) {
                        throw new NotFoundHttpException;
                    }
                    $res[] = $record;
                    continue;
                }
            }

            if (isset($routeParams[$nameParam])) {
                if (is_a($typeParam, Model::class, true)) {
                    $query = $typeParam::query();
                    $withoutGlobalScopes = $param->getAttributes(WithoutGlobalScopes::class);
                    if (!empty($withoutGlobalScopes)) {
                        $withoutGlobalScopes = $withoutGlobalScopes[0]->newInstance();
                        $query = $query->withoutGlobalScopes($withoutGlobalScopes->globalScopes);
                    }

                    $res[] = $query->findOrFail($routeParams[$param->getName()]);
                    continue;
                }

                if (enum_exists($typeParam)) {
                    try {
                        $val = $typeParam::tryFrom($routeParams[$nameParam]);
                    } catch (\Throwable $th) {
                        $val = null;
                    }
                    if (is_null($val)) {
                        throw new NotFoundHttpException;
                    }

                    $res[] = $val;
                    continue;
                }

                $res[] = $routeParams[$nameParam];
                continue;
            }

            if (is_a($typeParam, ValidatedDTO::class, true)) {
                if (!App::service('validator')->has($typeParam)) {
                    App::service('validator')->compile($typeParam);
                }

                $res[] = App::service('validator')->validate($typeParam, [
                    ...$request->all(),
                    ...$routeParams
                ]);
            }
        }

        return $res;
    }
}